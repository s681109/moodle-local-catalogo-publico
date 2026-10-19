<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico\output;

use core_course\external\course_summary_exporter;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/** Reusable filtered catalogue surface for a page or a front-page block. */
class showcase implements renderable, templatable {
    private const COURSES_PER_PAGE = 12;

    public function __construct(private bool $embedded = false) {
    }

    public function export_for_template(renderer_base $output): array {
        global $DB, $PAGE, $SITE;

        $query = optional_param('q', '', PARAM_TEXT);
        $categoryid = optional_param('category', 0, PARAM_INT);
        $page = max(0, optional_param('page', 0, PARAM_INT));
        $where = ['c.id <> :siteid', 'c.visible = :coursevisible', 'cc.visible = :categoryvisible'];
        $params = ['siteid' => $SITE->id, 'coursevisible' => 1, 'categoryvisible' => 1];
        if ($query !== '') {
            $where[] = '(' . $DB->sql_like('c.fullname', ':queryname', false, false) . ' OR ' .
                $DB->sql_like('c.summary', ':querysummary', false, false) . ')';
            $params['queryname'] = '%' . $DB->sql_like_escape($query) . '%';
            $params['querysummary'] = '%' . $DB->sql_like_escape($query) . '%';
        }
        if ($categoryid > 0 && ($category = $DB->get_record('course_categories', ['id' => $categoryid, 'visible' => 1], 'id,path'))) {
            $where[] = $DB->sql_like('cc.path', ':categorypath', false, false);
            $params['categorypath'] = $DB->sql_like_escape($category->path) . '/%';
        } else {
            $categoryid = 0;
        }
        $from = '{course} c JOIN {course_categories} cc ON cc.id = c.category';
        $sqlwhere = implode(' AND ', $where);
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $sqlwhere", $params);
        $courses = $DB->get_records_sql("SELECT c.id, c.fullname, c.summary, c.summaryformat FROM $from WHERE $sqlwhere ORDER BY c.fullname ASC, c.id ASC", $params, $page * self::COURSES_PER_PAGE, self::COURSES_PER_PAGE);
        $cards = array_map(fn(stdClass $course): array => $this->card($course, $output), array_values($courses));

        return [
            'title' => get_string('catalogtitle', 'local_catalogo_publico'),
            'embedded' => $this->embedded,
            'actionurl' => $PAGE->url->out(false),
            'query' => $query,
            'categories' => $this->categories($categoryid),
            'courses' => $cards,
            'hascourses' => !empty($cards),
            'hasfilters' => $query !== '' || $categoryid > 0,
            'clearurl' => (new moodle_url($PAGE->url))->out(false),
            'emptytitle' => get_string('emptytitle', 'local_catalogo_publico'),
            'emptytext' => get_string('emptytext', 'local_catalogo_publico'),
            'pagination' => $output->paging_bar($total, $page, self::COURSES_PER_PAGE, new moodle_url($PAGE->url, ['q' => $query, 'category' => $categoryid])),
        ];
    }

    private function categories(int $selectedid): array {
        global $DB, $SITE;
        $sql = "SELECT DISTINCT cc.id, cc.name, cc.path FROM {course_categories} cc JOIN {course} c ON c.category = cc.id WHERE c.id <> :siteid AND c.visible = :visible AND cc.visible = :categoryvisible ORDER BY cc.path";
        $result = [];
        foreach ($DB->get_records_sql($sql, ['siteid' => $SITE->id, 'visible' => 1, 'categoryvisible' => 1]) as $category) {
            $result[] = ['id' => $category->id, 'name' => str_repeat('— ', max(0, substr_count($category->path, '/') - 1)) . format_string($category->name), 'selected' => $category->id === $selectedid];
        }
        return $result;
    }

    private function card(stdClass $course, renderer_base $output): array {
        $context = \context_course::instance($course->id);
        $imageurl = course_summary_exporter::get_course_image($course);
        return ['title' => format_string($course->fullname, true, ['context' => $context]), 'summary' => format_text($course->summary, $course->summaryformat, ['context' => $context, 'para' => false]), 'hassummary' => !empty($course->summary), 'imageurl' => $imageurl ?: $output->image_url('course-placeholder', 'local_catalogo_publico')->out(false)];
    }
}
