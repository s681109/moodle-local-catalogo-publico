<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

/** Controls optional sections of the public course details page. */
final class details {
    /** Return whether the public course outline should be rendered. */
    public static function show_syllabus(): bool {
        $value = get_config('local_catalogo_publico', 'showsyllabus');

        // Existing sites that upgrade before the default setting is persisted retain current behaviour.
        return $value === false || (bool)$value;
    }
}
