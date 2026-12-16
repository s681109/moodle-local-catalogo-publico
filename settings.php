<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_catalogo_publico', get_string('pluginname', 'local_catalogo_publico'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext(
            'local_catalogo_publico/catalogtitle',
            get_string('catalogtitlesetting', 'local_catalogo_publico'),
            get_string('catalogtitlesettingdesc', 'local_catalogo_publico'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_catalogo_publico/searchlabel',
            get_string('searchlabelsetting', 'local_catalogo_publico'),
            get_string('searchlabelsettingdesc', 'local_catalogo_publico'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_heading(
            'local_catalogo_publico/detailbuttonsheading',
            get_string('detailbuttonsheading', 'local_catalogo_publico'),
            get_string('detailbuttonsheadingdesc', 'local_catalogo_publico')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_catalogo_publico/showsyllabus',
            get_string('showsyllabussetting', 'local_catalogo_publico'),
            get_string('showsyllabussettingdesc', 'local_catalogo_publico'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_catalogo_publico/accessbuttontext',
            get_string('accessbuttontextsetting', 'local_catalogo_publico'),
            get_string('accessbuttontextsettingdesc', 'local_catalogo_publico'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_catalogo_publico/backbuttontext',
            get_string('backbuttontextsetting', 'local_catalogo_publico'),
            get_string('backbuttontextsettingdesc', 'local_catalogo_publico'),
            '',
            PARAM_TEXT
        ));
        foreach (['duration', 'level', 'audience', 'certificate', 'tutor'] as $key) {
            $settings->add(new admin_setting_configtext(
                'local_catalogo_publico/metadata' . $key,
                get_string('metadata' . $key, 'local_catalogo_publico'),
                get_string($key === 'level' ? 'levelmappinghelp' : 'mappinghelp', 'local_catalogo_publico'),
                '',
                PARAM_ALPHANUMEXT
            ));
        }
    }
    $ADMIN->add('localplugins', $settings);
}
