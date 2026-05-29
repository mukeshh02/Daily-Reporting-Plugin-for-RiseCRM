<?php

$db = \Config\Database::connect();
$db_prefix = $db->getPrefix();

$tables = ['dr_report_values', 'dr_reports', 'dr_form_fields', 'dr_departments', 'dr_members', 'dr_plugin_meta'];

foreach ($tables as $table) {
    $full  = $db_prefix . $table;
    $back  = $db_prefix . 'bk_' . $table;
    if ($db->tableExists($full)) {
        $db->query("DROP TABLE IF EXISTS `$back`;");
        $db->query("CREATE TABLE `$back` SELECT * FROM `$full`;");
        $db->query("DROP TABLE IF EXISTS `$full`;");
    }
}

// Remove permission from all roles
$roles = $db->query("SELECT id, permissions FROM {$db_prefix}roles")->getResult();
foreach ($roles as $role) {
    if ($role->permissions) {
        $permissions = unserialize($role->permissions);
        if (is_array($permissions) && isset($permissions["daily_reporting_access"])) {
            unset($permissions["daily_reporting_access"]);
            $db->query("UPDATE {$db_prefix}roles SET permissions=" . $db->escape(serialize($permissions)) . " WHERE id=" . $role->id);
        }
    }
}
