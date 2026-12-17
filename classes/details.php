<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

/** Controls optional sections of the public course details page. */
final class details {
    /** Use the global site setting for the course. */
    public const SYLLABUS_INHERIT = 0;

    /** Always show the course outline. */
    public const SYLLABUS_SHOW = 1;

    /** Never show the course outline. */
    public const SYLLABUS_HIDE = 2;

    /** Return whether the public course outline should be rendered. */
    public static function show_syllabus(int $courseid = 0): bool {
        global $DB;

        if ($courseid > 0) {
            $visibility = $DB->get_field('local_catalogo_publico_course', 'showsyllabus', ['courseid' => $courseid]);
            if ((int)$visibility === self::SYLLABUS_SHOW) {
                return true;
            }
            if ((int)$visibility === self::SYLLABUS_HIDE) {
                return false;
            }
        }

        $value = get_config('local_catalogo_publico', 'showsyllabus');

        // Existing sites that upgrade before the default setting is persisted retain current behaviour.
        return $value === false || (bool)$value;
    }

    /** Return the explicit course setting, or the inherited state. */
    public static function get_course_syllabus_visibility(int $courseid): int {
        global $DB;

        $visibility = $DB->get_field('local_catalogo_publico_course', 'showsyllabus', ['courseid' => $courseid]);
        return $visibility === false ? self::SYLLABUS_INHERIT : (int)$visibility;
    }

    /** Save the explicit course setting, or remove it when the site default is inherited. */
    public static function set_course_syllabus_visibility(int $courseid, int $visibility): void {
        global $DB;

        if (!in_array($visibility, [self::SYLLABUS_INHERIT, self::SYLLABUS_SHOW, self::SYLLABUS_HIDE], true)) {
            throw new \coding_exception('Invalid catalogue course syllabus visibility.');
        }

        if ($visibility === self::SYLLABUS_INHERIT) {
            $DB->delete_records('local_catalogo_publico_course', ['courseid' => $courseid]);
            return;
        }

        $record = (object)[
            'courseid' => $courseid,
            'showsyllabus' => $visibility,
            'timemodified' => time(),
        ];
        $existing = $DB->get_record('local_catalogo_publico_course', ['courseid' => $courseid]);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_catalogo_publico_course', $record);
        } else {
            $DB->insert_record('local_catalogo_publico_course', $record);
        }
    }
}
