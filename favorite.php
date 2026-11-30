<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');
require_login();
if (isguestuser()) {
    redirect(new moodle_url('/login/index.php'));
}
if (!data_submitted()) {
    throw new moodle_exception('invalidrequest');
}
require_sesskey();
$id = required_param('id', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
if (!in_array($action, ['add', 'remove'], true)) {
    throw new moodle_exception('invalidrequest');
}
$sql = 'SELECT c.id FROM {course} c JOIN {course_categories} cc ON cc.id = c.category
         WHERE c.id = :id AND c.id <> :siteid AND c.visible = :coursevisible AND cc.visible = :categoryvisible';
if (!$DB->record_exists_sql($sql, ['id' => $id, 'siteid' => $SITE->id, 'coursevisible' => 1, 'categoryvisible' => 1])) {
    throw new moodle_exception('coursenotfound', 'local_catalogo_publico');
}
$context = context_course::instance($id);
$service = \core_favourites\service_factory::get_service_for_user_context(context_user::instance($USER->id));
$exists = $service->favourite_exists('local_catalogo_publico', 'courses', $id, $context);
if ($action === 'add' && !$exists) {
    $service->create_favourite('local_catalogo_publico', 'courses', $id, $context);
} else if ($action === 'remove' && $exists) {
    $service->delete_favourite('local_catalogo_publico', 'courses', $id, $context);
}
redirect($returnurl ?: new moodle_url('/local/catalogo_publico/index.php'));
