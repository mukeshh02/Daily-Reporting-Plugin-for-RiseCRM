<?php

namespace DailyReporting\Config;

class Migration {

    // Prevent running more than once per request
    private static bool $ran = false;

    public static function run() {
        if (self::$ran) return;
        self::$ran = true;

        try {
            $db       = \Config\Database::connect();
            $dbprefix = $db->getPrefix();

            // --- dr_members ---
            $db->query("CREATE TABLE IF NOT EXISTS `{$dbprefix}dr_members` (
                `id`      INT(11) NOT NULL AUTO_INCREMENT,
                `user_id` INT(11) NOT NULL,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

            // --- dr_form_fields timestamp columns ---
            $df_table = $dbprefix . "dr_form_fields";
            // Only attempt if the base table exists
            $t1 = $db->query("SHOW TABLES LIKE '$df_table'");
            if ($t1 && $t1->getRow()) {
                $q1 = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'updated_at'");
                if ($q1 && !$q1->getRow()) {
                    $db->query("ALTER TABLE `$df_table`
                        ADD COLUMN `created_at` DATETIME DEFAULT NULL,
                        ADD COLUMN `updated_at` DATETIME DEFAULT NULL");
                }
                // column_width: 'full'|'half'|'third'|'quarter'
                $qw = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'column_width'");
                if ($qw && !$qw->getRow()) {
                    $db->query("ALTER TABLE `$df_table`
                        ADD COLUMN `column_width` VARCHAR(10) NOT NULL DEFAULT 'full'");
                }
            }

            // --- dr_departments.created_at ---
            $dd_table = $dbprefix . "dr_departments";
            $t2 = $db->query("SHOW TABLES LIKE '$dd_table'");
            if ($t2 && $t2->getRow()) {
                $q2 = $db->query("SHOW COLUMNS FROM `$dd_table` LIKE 'created_at'");
                if ($q2 && !$q2->getRow()) {
                    $db->query("ALTER TABLE `$dd_table`
                        ADD COLUMN `created_at` DATETIME DEFAULT NULL");
                    $db->query("UPDATE `$dd_table` SET `created_at` = NOW() WHERE `created_at` IS NULL");
                }
            }

            // --- v2.0: Help Text & Column Width ---
            $df_table = $dbprefix . "dr_form_fields";
            $qw = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'column_width'");
            if ($qw && !$qw->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `column_width` VARCHAR(20) DEFAULT 'full'");
            }
            $qh = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'help_text'");
            if ($qh && !$qh->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `help_text` TEXT DEFAULT NULL");
            }
            $qc = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'created_at'");
            if ($qc && !$qc->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `created_at` DATETIME DEFAULT NULL");
            }
            $qu = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'updated_at'");
            if ($qu && !$qu->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `updated_at` DATETIME DEFAULT NULL");
            }
            $qcf = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'condition_field_id'");
            if ($qcf && !$qcf->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `condition_field_id` INT(11) DEFAULT 0");
            }
            $qcv = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'condition_value'");
            if ($qcv && !$qcv->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `condition_value` VARCHAR(255) DEFAULT NULL");
            }
            $qp = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'placeholder'");
            if ($qp && !$qp->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `placeholder` VARCHAR(255) DEFAULT NULL");
            }
            $qdv = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'default_value'");
            if ($qdv && !$qdv->getRow()) {
                $db->query("ALTER TABLE `$df_table` ADD COLUMN `default_value` TEXT DEFAULT NULL");
            }
            // Ensure field_type is VARCHAR instead of ENUM — only if not already VARCHAR
            // (guards against unconditional ALTER on production with large tables)
            $ft_col = $db->query("SHOW COLUMNS FROM `$df_table` LIKE 'field_type'");
            if ($ft_col && ($row = $ft_col->getRow()) && stripos($row->Type, 'varchar') === false) {
                $db->query("ALTER TABLE `$df_table` MODIFY COLUMN `field_type` VARCHAR(50) NOT NULL DEFAULT 'text'");
            }

            // ====================================================
            // v0.3: Morning Briefing — dr_daily_tasks
            // ====================================================
            $db->query("CREATE TABLE IF NOT EXISTS `{$dbprefix}dr_daily_tasks` (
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

            // Update version in meta
            $db->query("UPDATE `{$dbprefix}dr_plugin_meta` SET `plugin_version` = '0.4' WHERE id=1");

        } catch (\Exception $e) {
            log_message('error', '[DailyReporting Migration] ' . $e->getMessage());
        }
    }
}
