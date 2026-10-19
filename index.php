<?php
// This file is part of Moodle - http://moodle.org/

require(__DIR__ . '/../../config.php');

$page = max(0, optional_param('page', 0, PARAM_INT));
$PAGE->set_url(new moodle_url('/local/catalogo_publico/index.php', ['page' => $page]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('catalogtitle', 'local_catalogo_publico'));
$PAGE->set_heading(get_string('catalogtitle', 'local_catalogo_publico'));

echo $OUTPUT->header();
echo $OUTPUT->render(new \local_catalogo_publico\output\catalog($page));
echo $OUTPUT->footer();
