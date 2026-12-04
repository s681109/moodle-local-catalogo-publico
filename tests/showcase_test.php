<?php
// This file is part of Moodle - http://moodle.org/

namespace local_catalogo_publico;

defined('MOODLE_INTERNAL') || die();

/** Regression tests for the public catalogue showcase. */
final class showcase_test extends \advanced_testcase {
    /** Test configured public labels fall back to their language strings. */
    public function test_configured_labels(): void {
        $this->resetAfterTest(true);

        $this->assertSame(get_string('catalogtitle', 'local_catalogo_publico'),
            \local_catalogo_publico\output\showcase::catalog_title());
        $this->assertSame(get_string('searchcourses', 'local_catalogo_publico'),
            \local_catalogo_publico\output\showcase::search_label());

        set_config('catalogtitle', 'Automated catalogue title', 'local_catalogo_publico');
        set_config('searchlabel', 'Find a training course', 'local_catalogo_publico');

        $this->assertSame('Automated catalogue title', \local_catalogo_publico\output\showcase::catalog_title());
        $this->assertSame('Find a training course', \local_catalogo_publico\output\showcase::search_label());
    }

    /** Test long summaries are bounded in cards while retaining the details route. */
    public function test_cards_limit_long_summaries(): void {
        global $PAGE;

        $this->resetAfterTest(true);
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Automated catalogue regression course',
            'summary' => str_repeat('a', 260),
            'summaryformat' => FORMAT_HTML,
        ]);
        $PAGE->set_url('/local/catalogo_publico/index.php');

        $data = (new \local_catalogo_publico\output\showcase())->export_for_template($PAGE->get_renderer('core'));
        $card = null;
        foreach ($data['courses'] as $candidate) {
            if ($candidate['title'] === 'Automated catalogue regression course') {
                $card = $candidate;
                break;
            }
        }

        $this->assertNotNull($card);
        $this->assertTrue($card['hasmore']);
        $this->assertSame(250, \core_text::strlen($card['summary']));
        $this->assertStringEndsWith('…', $card['summary']);
        $this->assertStringContainsString('details.php?id=' . $course->id, $card['detailsurl']);
    }
}
