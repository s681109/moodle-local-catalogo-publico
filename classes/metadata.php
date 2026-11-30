<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

use core_course\customfield\course_handler;

/** Publicly visible, explicitly mapped native course custom fields. */
class metadata {
    private const KEYS = ['duration', 'level', 'audience', 'certificate', 'tutor'];

    /** Return configured fields only if they are public to every visitor. */
    private static function fields(): array {
        $mapped = [];
        $handler = course_handler::create();
        foreach ($handler->get_fields() as $field) {
            $visibility = $field->get_configdata_property('visibility') ?? course_handler::VISIBLETOALL;
            if ((int)$visibility !== course_handler::VISIBLETOALL || $field->get_configdata_property('ispassword')) {
                continue;
            }
            foreach (self::KEYS as $key) {
                $shortname = get_config('local_catalogo_publico', 'metadata' . $key);
                if ($shortname !== false && $shortname !== '' && $field->get('shortname') === $shortname) {
                    $mapped[$key] = $field;
                }
            }
        }
        return $mapped;
    }

    /** Export only saved, populated values, without manufacturing defaults. */
    public static function for_course(int $courseid, array $keys = self::KEYS): array {
        $fields = self::fields();
        if (!$fields) {
            return [];
        }
        $handler = course_handler::create();
        $byid = [];
        foreach ($fields as $field) {
            $byid[$field->get('id')] = $field;
        }
        $data = \core_customfield\api::get_instance_fields_data($byid, $courseid, false);
        $result = [];
        foreach (self::KEYS as $key) {
            if (!in_array($key, $keys, true) || !isset($fields[$key])) {
                continue;
            }
            $id = $fields[$key]->get('id');
            if (!isset($data[$id])) {
                continue;
            }
            $value = $data[$id]->export_value();
            if ($value === null || trim(strip_tags((string)$value)) === '') {
                continue;
            }
            $result[] = [
                'key' => $key,
                'label' => get_string('metadata' . $key, 'local_catalogo_publico'),
                'value' => format_text((string)$value, FORMAT_HTML, ['context' => \context_course::instance($courseid)]),
            ];
        }
        return $result;
    }

    /** Card metadata: only explicit affirmative certificate values imply a certificate. */
    public static function for_card(int $courseid): array {
        $result = [];
        foreach (self::for_course($courseid, ['duration', 'level', 'certificate']) as $item) {
            if ($item['key'] === 'certificate') {
                $value = \core_text::strtolower(trim(html_entity_decode(strip_tags($item['value']), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $yes = \core_text::strtolower(get_string('yes'));
                if (!in_array($value, [$yes, 'sim', 'yes'], true)) {
                    continue;
                }
                $item['iscertificate'] = true;
            } else {
                $item['isduration'] = $item['key'] === 'duration';
                $item['islevel'] = $item['key'] === 'level';
            }
            $result[] = $item;
        }
        return $result;
    }

    /** Available level values from eligible courses; only native text and select fields are filterable. */
    public static function levels(): array {
        global $DB, $SITE;
        $fields = self::fields();
        $field = $fields['level'] ?? null;
        if (!$field || !in_array($field->get('type'), ['select', 'text'], true)) {
            return [];
        }
        $type = $field->get('type');
        $column = $type === 'select' ? 'intvalue' : 'charvalue';
        $sql = "SELECT DISTINCT d.$column
                  FROM {customfield_data} d
                  JOIN {course} c ON c.id = d.instanceid
                  JOIN {course_categories} cc ON cc.id = c.category
                 WHERE d.fieldid = :fieldid AND c.id <> :siteid
                   AND c.visible = :coursevisible AND cc.visible = :categoryvisible";
        $rawvalues = $DB->get_fieldset_sql($sql, [
            'fieldid' => $field->get('id'),
            'siteid' => $SITE->id,
            'coursevisible' => 1,
            'categoryvisible' => 1,
        ]);
        $labels = $type === 'select' ? $field->get_options() : [];
        $result = [];
        foreach ($rawvalues as $raw) {
            $value = (string)$raw;
            $label = $type === 'select' ? ($labels[(int)$value] ?? '') : trim($value);
            if ($value === '' || ($type === 'select' && (int)$value === 0) || trim($label) === '') {
                continue;
            }
            $result[$value] = $label;
        }
        asort($result, SORT_NATURAL | SORT_FLAG_CASE);
        return $result;
    }

    /** Add a bounded EXISTS predicate for a selected level value. */
    public static function level_filter(string $level): array {
        $fields = self::fields();
        $field = $fields['level'];
        $column = $field->get('type') === 'select' ? 'intvalue' : 'charvalue';
        return [
            "EXISTS (SELECT 1 FROM {customfield_data} ld WHERE ld.instanceid = c.id AND ld.fieldid = :levelfield AND ld.$column = :levelvalue)",
            ['levelfield' => $field->get('id'), 'levelvalue' => $field->get('type') === 'select' ? (int)$level : $level],
        ];
    }
}
