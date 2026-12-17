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

    /** A course can inherit, show, or hide the course outline independently. */
    public function test_course_syllabus_visibility_overrides_site_setting(): void {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();

        set_config('showsyllabus', 0, 'local_catalogo_publico');
        $this->assertSame(details::SYLLABUS_INHERIT, details::get_course_syllabus_visibility((int)$course->id));
        $this->assertFalse(details::show_syllabus((int)$course->id));

        details::set_course_syllabus_visibility((int)$course->id, details::SYLLABUS_SHOW);
        $this->assertSame(details::SYLLABUS_SHOW, details::get_course_syllabus_visibility((int)$course->id));
        $this->assertTrue(details::show_syllabus((int)$course->id));

        details::set_course_syllabus_visibility((int)$course->id, details::SYLLABUS_HIDE);
        $this->assertSame(details::SYLLABUS_HIDE, details::get_course_syllabus_visibility((int)$course->id));
        $this->assertFalse(details::show_syllabus((int)$course->id));

        details::set_course_syllabus_visibility((int)$course->id, details::SYLLABUS_INHERIT);
        $this->assertSame(details::SYLLABUS_INHERIT, details::get_course_syllabus_visibility((int)$course->id));
        $this->assertFalse(details::show_syllabus((int)$course->id));
    }

    /** The course preference form loads Moodle's form API before extending it. */
    public function test_course_syllabus_form_is_available(): void {
        $classname = '\\local_catalogo_publico\\form\\course_syllabus';

        $this->assertTrue(class_exists($classname));
        $this->assertTrue(is_subclass_of($classname, '\\moodleform'));
    }
}
