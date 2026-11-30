<?php
// This file is part of Moodle - http://moodle.org/
namespace local_catalogo_publico\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/** Privacy integration for catalogue course favourites. */
class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        return $collection->add_subsystem_link('core_favourites', [], 'privacy:favorites');
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contexts = new contextlist();
        \core_favourites\privacy\provider::add_contexts_for_userid($contexts, $userid, 'local_catalogo_publico', 'courses');
        return $contexts;
    }

    public static function get_users_in_context(userlist $userlist) {
        \core_favourites\privacy\provider::add_userids_for_context($userlist, 'courses');
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $data = \core_favourites\privacy\provider::get_favourites_info_for_user($contextlist->get_user()->id,
                $context, 'local_catalogo_publico', 'courses', $context->instanceid);
            if ($data) {
                writer::with_context($context)->export_data([get_string('favorites', 'local_catalogo_publico')], (object)$data);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        \core_favourites\privacy\provider::delete_favourites_for_all_users($context, 'local_catalogo_publico', 'courses');
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        \core_favourites\privacy\provider::delete_favourites_for_user($contextlist, 'local_catalogo_publico', 'courses');
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        \core_favourites\privacy\provider::delete_favourites_for_userlist($userlist, 'courses');
    }
}
