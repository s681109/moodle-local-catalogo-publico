<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico\output;

use core_course\external\course_summary_exporter;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/** Public, paginated list of courses suitable for the catalogue. */
class catalog implements renderable, templatable {
    /** Courses shown on one catalogue page. */
    private const COURSES_PER_PAGE = 12;

    /** @var int Current zero-based page number. */
    private int $page;

    /** @param int $page Current zero-based page. */
    public function __construct(int $page) {
        $this->page = $page;
    }

    /** Export public catalogue data for a Mustache template. */
    public function export_for_template(renderer_base $output): array {
        global $DB, $SITE;

        $where = 'c.id <> :siteid AND c.visible = :coursevisible AND cc.visible = :categoryvisible';
        $params = ['siteid' => $SITE->id, 'coursevisible' => 1, 'categoryvisible' => 1];
        $from = '{course} c JOIN {course_categories} cc ON cc.id = c.category';
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $where", $params);
        $courses = $DB->get_records_sql(
            "SELECT c.id, c.fullname, c.summary, c.summaryformat FROM $from WHERE $where ORDER BY c.fullname ASC, c.id ASC",
            $params,
            $this->page * self::COURSES_PER_PAGE,
            self::COURSES_PER_PAGE
        );

        $cards = array_map(fn(stdClass $course): array => $this->course_card($course, $output), array_values($courses));
        return [
            'title' => get_string('catalogtitle', 'local_catalogo_publico'),
            'courses' => $cards,
            'hascourses' => !empty($cards),
            'emptytitle' => get_string('emptytitle', 'local_catalogo_publico'),
            'emptytext' => get_string('emptytext', 'local_catalogo_publico'),
            'pagination' => $output->paging_bar(
                $total,
                $this->page,
                self::COURSES_PER_PAGE,
                new moodle_url('/local/catalogo_publico/index.php')
            ),
        ];
    }

    /** Convert a native course record into a public course card. */
    private function course_card(stdClass $course, renderer_base $output): array {
        $context = \context_course::instance($course->id);
        $imageurl = course_summary_exporter::get_course_image($course);

        return [
            'title' => format_string($course->fullname, true, ['context' => $context]),
            'summary' => format_text($course->summary, $course->summaryformat, ['context' => $context, 'para' => false]),
            'hassummary' => !empty($course->summary),
            'imageurl' => $imageurl ?: $output->image_url('course-placeholder', 'local_catalogo_publico')->out(false),
        ];
    }
}
