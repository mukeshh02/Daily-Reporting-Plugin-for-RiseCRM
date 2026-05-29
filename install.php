<?php

$db = \Config\Database::connect();
$db_prefix = $db->getPrefix();

// -------------------------------------------------------
// 1. dr_departments – department registry
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_departments` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `color`      VARCHAR(7)   NOT NULL DEFAULT '#6366f1',
  `sort`       INT(11)      NOT NULL DEFAULT 0,
  `deleted`    TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// Default departments
$dep_count = $db->query("SELECT count(*) as cnt FROM {$db_prefix}dr_departments WHERE deleted=0")->getRow()->cnt;
if ($dep_count == 0) {
    $deps = [
        ['Sales', '#6366f1'], ['Operations', '#10b981'], ['HR', '#f59e0b'],
        ['Finance', '#ef4444'], ['Marketing', '#3b82f6'], ['Tech', '#8b5cf6']
    ];
    foreach ($deps as $i => $d) {
        $db->query("INSERT INTO `{$db_prefix}dr_departments` (`name`,`color`,`sort`) VALUES ('{$d[0]}','{$d[1]}'," . ($i+1) . ")");
    }
}

// -------------------------------------------------------
// 2. dr_form_fields – dynamic form field definitions
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_form_fields` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `department_id` INT(11)      NOT NULL DEFAULT 0,
  `label`         VARCHAR(255) NOT NULL,
  `field_key`     VARCHAR(100) NOT NULL,
  `field_type`    VARCHAR(50)  NOT NULL DEFAULT 'text',
  `options`       TEXT         DEFAULT NULL,
  `placeholder`   VARCHAR(255) DEFAULT NULL,
  `default_value` TEXT         DEFAULT NULL,
  `column_width`  VARCHAR(20)  DEFAULT 'full',
  `help_text`     TEXT         DEFAULT NULL,
  `required`      TINYINT(1)  NOT NULL DEFAULT 0,
  `sort`          INT(11)     NOT NULL DEFAULT 0,
  `condition_field_id` INT(11) DEFAULT 0,
  `condition_value`    VARCHAR(255) DEFAULT NULL,
  `created_at`    DATETIME    DEFAULT NULL,
  `updated_at`    DATETIME    DEFAULT NULL,
  `deleted`       TINYINT(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `department_id` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// -------------------------------------------------------
// 3. dr_reports – daily submissions
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_reports` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`       INT(11)      NOT NULL,
  `department_id` INT(11)      NOT NULL,
  `report_date`   DATE         NOT NULL,
  `status`        ENUM('not_started','in_progress','review','completed') NOT NULL DEFAULT 'not_started',
  `summary`       TEXT         DEFAULT NULL,
  `created_at`    DATETIME     DEFAULT NULL,
  `updated_at`    DATETIME     DEFAULT NULL,
  `deleted`       TINYINT(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `department_id` (`department_id`),
  KEY `report_date` (`report_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// -------------------------------------------------------
// 4. dr_report_values – field values per submission
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_report_values` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `report_id`   INT(11) NOT NULL,
  `field_id`    INT(11) NOT NULL,
  `field_value` TEXT    DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `report_id` (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// -------------------------------------------------------
// 5. dr_members – authorized members for daily reporting
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_members` (
  `id`       INT(11) NOT NULL AUTO_INCREMENT,
  `user_id`  INT(11) NOT NULL,
  `deleted`  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// -------------------------------------------------------
// 6. dr_daily_tasks – Morning Briefing task assignments
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_daily_tasks` (
  `id`                INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`           INT(11)      NOT NULL,
  `department_id`     INT(11)      NOT NULL DEFAULT 0,
  `task_date`         DATE         NOT NULL,
  `task_description`  TEXT         NOT NULL,
  `priority`          ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  `status`            ENUM('assigned','in_progress','completed','carry_forward','skipped') NOT NULL DEFAULT 'assigned',
  `assigned_by`       INT(11)      NOT NULL,
  `linked_report_id`  INT(11)      DEFAULT 0,
  `completion_note`   TEXT         DEFAULT NULL,
  `created_at`        DATETIME     DEFAULT NULL,
  `updated_at`        DATETIME     DEFAULT NULL,
  `deleted`           TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `task_date` (`task_date`),
  KEY `department_id` (`department_id`),
  KEY `assigned_by` (`assigned_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

// -------------------------------------------------------
// 7. dr_plugin_meta
// -------------------------------------------------------
$db->query("CREATE TABLE IF NOT EXISTS `{$db_prefix}dr_plugin_meta` (
  `id`             INT(11)     NOT NULL AUTO_INCREMENT,
  `plugin_version` VARCHAR(10) NOT NULL,
  `created_at`     DATETIME    NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

$meta_exists = $db->query("SELECT id FROM `{$db_prefix}dr_plugin_meta` WHERE id=1")->getRow();
if (!$meta_exists) {
    $db->query("INSERT INTO `{$db_prefix}dr_plugin_meta` (`plugin_version`,`created_at`) VALUES ('0.4','" . date('Y-m-d H:i:s') . "')");
} else {
    $db->query("UPDATE `{$db_prefix}dr_plugin_meta` SET `plugin_version` = '0.4' WHERE id=1");
}

// -------------------------------------------------------
// 7. Grant Admin role access
// -------------------------------------------------------
$admin_role = $db->query("SELECT id, permissions FROM {$db_prefix}roles WHERE title='Admin' AND deleted=0 LIMIT 1")->getRow();
if ($admin_role && $admin_role->permissions) {
    $permissions = unserialize($admin_role->permissions);
    if (is_array($permissions) && !isset($permissions["daily_reporting_access"])) {
        $permissions["daily_reporting_access"] = "1";
        $db->query("UPDATE {$db_prefix}roles SET permissions=" . $db->escape(serialize($permissions)) . " WHERE id=" . $admin_role->id);
    }
}
