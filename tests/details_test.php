<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

defined('MOODLE_INTERNAL') || die();

/** Tests for optional public details sections. */
final class details_test extends \advanced_testcase {
    /** The course outline is displayed by default and can be disabled globally. */
    public function test_syllabus_visibility_configuration(): void {
        $this->resetAfterTest(true);

        $this->assertTrue(details::show_syllabus());

        set_config('showsyllabus', 0, 'local_catalogo_publico');
        $this->assertFalse(details::show_syllabus());

        set_config('showsyllabus', 1, 'local_catalogo_publico');
        $this->assertTrue(details::show_syllabus());
    }
}
