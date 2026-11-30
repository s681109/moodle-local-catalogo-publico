<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

/** Builds a public outline from sections accessible to the Moodle guest user. */
class syllabus {
    /**
     * Return visible and available sections of supported formats, independent of current user.
     *
     * @param \stdClass $course An already verified publicly eligible course.
     * @return array
     */
    public static function for_course(\stdClass $course): array {
        global $CFG;
        if (!in_array($course->format, ['topics', 'multitopic', 'onetopic'], true) || empty($CFG->siteguest)) {
            return [];
        }
        require_once($CFG->dirroot . '/course/format/lib.php');
        $format = course_get_format($course);
        $context = \context_course::instance($course->id);
        $modinfo = get_fast_modinfo($course, (int)$CFG->siteguest);
        $result = [];
        $parents = [];
        $entries = [];
        $sections = $modinfo->get_section_info_all();
        $byid = [];
        foreach ($sections as $section) {
            $byid[$section->id] = $section;
        }
        foreach ($sections as $section) {
            $parentid = null;
            if (in_array($course->format, ['multitopic', 'onetopic'], true)) {
                if ($section->component === 'mod_subsection') {
                    $delegate = $section->get_component_instance();
                    if (!$delegate || !$delegate->is_enabled()) {
                        continue;
                    }
                    $cm = $delegate->get_cm();
                    if (!$cm->visible || !$cm->available || !$cm->uservisible || !$cm->is_visible_on_course_page()) {
                        continue;
                    }
                    $parentid = $delegate->get_parent_section()?->id;
                } else if (!$section->component && $course->format === 'multitopic') {
                    $parentid = $format->fmt_get_section_extra($section)?->parentid;
                } else if (!$section->component && $course->format === 'onetopic') {
                    $parentid = $format->fot_get_sections_extra()[$section->section]?->id ?? null;
                }
                // The general section is a structural root for format-defined top-level topics.
                if (!$section->component && isset($byid[$parentid]) && (int)$byid[$parentid]->sectionnum === 0) {
                    $parentid = null;
                }
            }
            $parents[$section->id] = $parentid;
            if (!$section->visible || !$section->available || !$section->uservisible ||
                    ($course->format === 'multitopic' && !$format->is_section_visible($section))) {
                continue;
            }
            $summary = format_text($section->summary ?? '', $section->summaryformat, [
                'context' => $context,
                'filter' => false,
            ]);
            $entries[$section->id] = [
                'name' => $format->get_section_name($section),
                'isgeneral' => (int)$section->sectionnum === 0,
                'counts' => self::counts($modinfo, (int)$section->sectionnum),
                'summary' => self::text_formatting_only($summary),
            ];
        }
        // Collect children under their first-level topic while retaining the source order.
        foreach ($entries as $id => $entry) {
            $parentid = $parents[$id] ?? null;
            if ($parentid === null) {
                $entry['children'] = [];
                $result[$id] = $entry;
            }
        }
        foreach ($entries as $id => $entry) {
            $parentid = $parents[$id] ?? null;
            if ($parentid === null) {
                continue;
            }
            $seen = [$id => true];
            $depth = 0;
            while ($parentid !== null) {
                if (isset($seen[$parentid]) || !isset($entries[$parentid])) {
                    continue 2;
                }
                $seen[$parentid] = true;
                $depth++;
                $rootid = $parentid;
                $parentid = $parents[$parentid] ?? null;
            }
            if (isset($result[$rootid])) {
                $entry['nested'] = $depth > 1;
                $result[$rootid]['children'][] = $entry;
            }
        }
        return array_values($result);
    }

    /** Count only course-page items available to the guest, without exposing their names. */
    private static function counts(\course_modinfo $modinfo, int $sectionnum): array {
        $counts = ['activity' => 0, 'resource' => 0, 'file' => 0];
        foreach ($modinfo->get_sections()[$sectionnum] ?? [] as $id) {
            $cm = $modinfo->get_cm($id);
            if ($cm->modname === 'subsection' || !$cm->visible || !$cm->available || !$cm->uservisible ||
                    !$cm->is_visible_on_course_page() || (method_exists($cm, 'is_of_type_that_can_display') && !$cm->is_of_type_that_can_display())) {
                continue;
            }
            if ($cm->modname === 'resource') {
                $counts['file']++;
            } else if (plugin_supports('mod', $cm->modname, FEATURE_MOD_ARCHETYPE, MOD_ARCHETYPE_OTHER) === MOD_ARCHETYPE_RESOURCE) {
                $counts['resource']++;
            } else {
                $counts['activity']++;
            }
        }
        $result = [];
        foreach ($counts as $type => $count) {
            if ($count > 0) {
                $result[] = ['text' => get_string('count' . $type . ($count === 1 ? 'one' : 'many'),
                    'local_catalogo_publico', $count)];
            }
        }
        return $result;
    }

    /**
     * Preserve simple text markup without links, embedded files, or executable markup.
     *
     * @param string $html Moodle-formatted section summary.
     * @return string HTML composed only of fixed, attribute-free formatting tags.
     */
    private static function text_formatting_only(string $html): string {
        if (trim($html) === '') {
            return '';
        }
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $doc->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $root = $doc->getElementsByTagName('div')->item(0);
            return $root ? self::safe_nodes($root) : '';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /** Recursively allow basic text structure; discard linked and embedded resources. */
    private static function safe_nodes(\DOMNode $parent): string {
        $result = '';
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'blockquote'];
        $discard = ['a', 'img', 'video', 'audio', 'source', 'iframe', 'object', 'embed', 'script', 'style', 'svg', 'math'];
        foreach ($parent->childNodes as $node) {
            if ($node instanceof \DOMText) {
                $result .= s($node->nodeValue);
            } else if ($node instanceof \DOMElement) {
                $tag = strtolower($node->tagName);
                if (in_array($tag, $discard, true)) {
                    continue;
                }
                $content = self::safe_nodes($node);
                if (in_array($tag, $allowed, true)) {
                    $result .= $tag === 'br' ? '<br>' : '<' . $tag . '>' . $content . '</' . $tag . '>';
                } else {
                    $result .= $content;
                }
            }
        }
        return $result;
    }
}
