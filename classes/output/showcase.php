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
    /** Maximum number of characters displayed in a course-card summary. */
    private const CARD_SUMMARY_LIMIT = 250;

    public function __construct(private bool $embedded = false, private bool $favoritesonly = false) {
    }

    /** Return the configured catalogue title, or its translated default. */
    public static function catalog_title(): string {
        $title = trim((string)get_config('local_catalogo_publico', 'catalogtitle'));
        return $title === '' ? get_string('catalogtitle', 'local_catalogo_publico') : $title;
    }

    /** Return the configured search field label, or its translated default. */
    public static function search_label(): string {
        $label = trim((string)get_config('local_catalogo_publico', 'searchlabel'));
        return $label === '' ? get_string('searchcourses', 'local_catalogo_publico') : $label;
    }

    public function export_for_template(renderer_base $output): array {
        global $DB, $PAGE, $SITE, $USER;

        $loggedin = isloggedin() && !isguestuser();
        $favoriteids = [];
        if ($loggedin) {
            $service = \core_favourites\service_factory::get_service_for_user_context(\context_user::instance($USER->id));
            foreach ($service->find_favourites_by_type('local_catalogo_publico', 'courses') as $favorite) {
                $favoriteids[(int)$favorite->itemid] = true;
            }
        }

        $query = optional_param('q', '', PARAM_TEXT);
        $categoryid = optional_param('category', 0, PARAM_INT);
        $level = optional_param('level', '', PARAM_TEXT);
        $levels = \local_catalogo_publico\metadata::levels();
        if ($level === '' || !array_key_exists($level, $levels)) {
            $level = '';
        }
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
            $where[] = '(cc.path = :categoryexact OR ' . $DB->sql_like('cc.path', ':categorypath', false, false) . ')';
            $params['categoryexact'] = $category->path;
            $params['categorypath'] = $DB->sql_like_escape($category->path) . '/%';
        } else {
            $categoryid = 0;
        }
        if ($level !== '') {
            [$levelwhere, $levelparams] = \local_catalogo_publico\metadata::level_filter($level);
            $where[] = $levelwhere;
            $params = array_merge($params, $levelparams);
        }
        $from = '{course} c JOIN {course_categories} cc ON cc.id = c.category';
        if ($this->favoritesonly) {
            [$join, $favoriteparams] = $service->get_join_sql_by_type('local_catalogo_publico', 'courses', 'fav', 'c.id');
            $from .= $join;
            $params = array_merge($params, $favoriteparams);
            $where[] = 'fav.id IS NOT NULL';
        }
        $sqlwhere = implode(' AND ', $where);
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $sqlwhere", $params);
        $courses = $DB->get_records_sql("SELECT c.id, c.fullname, c.summary, c.summaryformat, cc.name AS categoryname FROM $from WHERE $sqlwhere ORDER BY c.fullname ASC, c.id ASC", $params, $page * self::COURSES_PER_PAGE, self::COURSES_PER_PAGE);
        // The site front page redirects authenticated users to the dashboard unless
        // redirect=0 is retained. The embedded showcase must preserve it whenever
        // its filter form, pagination, or favourite return URL is generated.
        $baseurl = $this->embedded
            ? new moodle_url('/', ['redirect' => 0])
            : new moodle_url($PAGE->url);
        $baseurl->remove_params('q', 'category', 'level', 'page');
        $returnurl = new moodle_url($baseurl, [
            'q' => $query,
            'category' => $categoryid,
            'level' => $level,
            'page' => $page,
        ]);
        $cards = array_map(fn(stdClass $course): array => $this->card($course, $output, $loggedin,
            isset($favoriteids[(int)$course->id]), $returnurl), array_values($courses));

        return [
            'title' => $this->favoritesonly ? get_string('favorites', 'local_catalogo_publico') : self::catalog_title(),
            'showfavoriteslink' => $loggedin && !$this->favoritesonly,
            'favoritesurl' => (new moodle_url('/local/catalogo_publico/favorites.php'))->out(false),
            'embedded' => $this->embedded,
            // GET submissions replace an action URL query string. Keep redirect=0 as
            // a hidden field so authenticated front-page filters do not go to /my/.
            'preserveredirect' => $this->embedded,
            'actionurl' => $baseurl->out(false),
            'searchlabel' => self::search_label(),
            'query' => $query,
            'categorygroups' => $this->categories($categoryid),
            'haslevels' => !empty($levels),
            'levels' => array_map(static fn($value, $label) => ['value' => (string)$value, 'label' => $label, 'selected' => (string)$value === $level], array_keys($levels), array_values($levels)),
            'courses' => $cards,
            'hascourses' => !empty($cards),
            'hasfilters' => $query !== '' || $categoryid > 0 || $level !== '',
            'clearurl' => $baseurl->out(false),
            'emptytitle' => get_string($this->favoritesonly ? 'favoritesemptytitle' : 'emptytitle', 'local_catalogo_publico'),
            'emptytext' => get_string($this->favoritesonly ? 'favoritesemptytext' : 'emptytext', 'local_catalogo_publico'),
            'pagination' => $output->paging_bar($total, $page, self::COURSES_PER_PAGE, new moodle_url($baseurl, ['q' => $query, 'category' => $categoryid, 'level' => $level])),
        ];
    }

    /**
     * Return the eligible category hierarchy as native select groups.
     *
     * A category can be selected to include its descendants. Native HTML
     * optgroup labels are not selectable, so each group starts with an
     * explicit option representing all courses in its parent category.
     *
     * @param int $selectedid Currently selected category id.
     * @return array<int, array{label: string, options: array<int, array{id: int, label: string, selected: bool}>}>
     */
    private function categories(int $selectedid): array {
        global $DB, $SITE;
        $sql = "SELECT DISTINCT cc.id, cc.name, cc.path FROM {course_categories} cc JOIN {course} c ON c.category = cc.id WHERE c.id <> :siteid AND c.visible = :visible AND cc.visible = :categoryvisible ORDER BY cc.path";
        $eligibleids = [];
        foreach ($DB->get_records_sql($sql, ['siteid' => $SITE->id, 'visible' => 1, 'categoryvisible' => 1]) as $category) {
            foreach (explode('/', trim($category->path, '/')) as $ancestorid) {
                $eligibleids[(int)$ancestorid] = (int)$ancestorid;
            }
        }
        if (!$eligibleids) {
            return [];
        }
        $categories = $DB->get_records_list('course_categories', 'id', array_values($eligibleids), 'path ASC', 'id,name,path,visible');
        $groups = [];
        foreach ($categories as $category) {
            if (!$category->visible) {
                continue;
            }
            $ancestorids = [];
            foreach (explode('/', trim($category->path, '/')) as $ancestorid) {
                $ancestorid = (int)$ancestorid;
                if (isset($categories[$ancestorid]) && $categories[$ancestorid]->visible) {
                    $ancestorids[] = $ancestorid;
                }
            }
            if (!$ancestorids) {
                continue;
            }

            $rootid = $ancestorids[0];
            $rootname = format_string($categories[$rootid]->name);
            if (!isset($groups[$rootid])) {
                $groups[$rootid] = ['label' => $rootname, 'options' => []];
            }

            $depth = count($ancestorids) - 1;
            $label = $depth === 0
                ? get_string('categorygroupall', 'local_catalogo_publico', $rootname)
                : str_repeat("\u{2014} ", $depth) . format_string($category->name);
            $groups[$rootid]['options'][] = [
                'id' => (int)$category->id,
                'label' => $label,
                'selected' => (int)$category->id === $selectedid,
            ];
        }
        return array_values($groups);
    }

    private function card(stdClass $course, renderer_base $output, bool $loggedin, bool $favorited, moodle_url $returnurl): array {
        $context = \context_course::instance($course->id);
        $imageurl = course_summary_exporter::get_course_image($course);
        $metadata = \local_catalogo_publico\metadata::for_card($course->id);
        $summary = trim(html_to_text(format_text($course->summary, $course->summaryformat, [
            'context' => $context,
            'para' => false,
        ]), 0, false));
        $hasmore = \core_text::strlen($summary) > self::CARD_SUMMARY_LIMIT;
        if ($hasmore) {
            $summary = \core_text::substr($summary, 0, self::CARD_SUMMARY_LIMIT - 1) . '…';
        }
        return [
            'title' => format_string($course->fullname, true, ['context' => $context]),
            'category' => format_string($course->categoryname),
            'detailsurl' => (new moodle_url('/local/catalogo_publico/details.php', ['id' => $course->id]))->out(false),
            'imagelabel' => get_string('viewcoursedetails', 'local_catalogo_publico', format_string($course->fullname, true, ['context' => $context])),
            'summary' => $summary,
            'hassummary' => $summary !== '',
            'hasmore' => $hasmore,
            'morelabel' => get_string('learnmore', 'local_catalogo_publico'),
            'imageurl' => $imageurl,
            'metadata' => $metadata,
            'hasmetadata' => !empty($metadata),
            'loggedin' => $loggedin,
            'favorited' => $favorited,
            'favoriteaction' => (new moodle_url('/local/catalogo_publico/favorite.php'))->out(false),
            'loginurl' => (new moodle_url('/login/index.php'))->out(false),
            'returnurl' => $returnurl->out(false),
            'courseid' => $course->id,
            'sesskey' => $loggedin ? sesskey() : '',
            'favoritelabel' => get_string(!$loggedin ? 'loginfavorite' : ($favorited ? 'removefavorite' : 'addfavorite'), 'local_catalogo_publico',
                format_string($course->fullname, true, ['context' => $context])),
        ];
    }
}
