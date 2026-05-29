<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyTasks_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_daily_tasks';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $tasks_table = $this->db->prefixTable('dr_daily_tasks');
        $users_table = $this->db->prefixTable('users');
        $depts_table = $this->db->prefixTable('dr_departments');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) $where .= " AND $tasks_table.id=" . intval($id);

        $user_id = $this->_get_clean_value($options, "user_id");
        if ($user_id) $where .= " AND $tasks_table.user_id=" . intval($user_id);

        $task_date = $this->_get_clean_value($options, "task_date");
        if ($task_date) $where .= " AND $tasks_table.task_date=" . $this->db->escape($task_date);

        $department_id = $this->_get_clean_value($options, "department_id");
        if ($department_id) $where .= " AND $tasks_table.department_id=" . intval($department_id);

        $status = $this->_get_clean_value($options, "status");
        if ($status) $where .= " AND $tasks_table.status=" . $this->db->escape($status);

        $date_from = $this->_get_clean_value($options, "date_from");
        if ($date_from) $where .= " AND $tasks_table.task_date >= " . $this->db->escape($date_from);

        $date_to = $this->_get_clean_value($options, "date_to");
        if ($date_to) $where .= " AND $tasks_table.task_date <= " . $this->db->escape($date_to);

        $sql = "SELECT $tasks_table.*,
                    CONCAT($users_table.first_name,' ',$users_table.last_name) AS user_name,
                    $users_table.image AS user_avatar,
                    $depts_table.name AS department_name,
                    $depts_table.color AS department_color
                FROM $tasks_table
                LEFT JOIN $users_table ON $users_table.id = $tasks_table.user_id
                LEFT JOIN $depts_table ON $depts_table.id = $tasks_table.department_id
                WHERE $tasks_table.deleted=0 $where
                ORDER BY $tasks_table.task_date DESC, $tasks_table.id DESC";

        return $this->db->query($sql);
    }

    /**
     * Get a single task for a user on a specific date.
     */
    function get_for_user_date($user_id, $task_date) {
        $tasks_table = $this->db->prefixTable('dr_daily_tasks');
        $sql = "SELECT * FROM $tasks_table
                WHERE user_id=" . intval($user_id) . "
                AND task_date=" . $this->db->escape($task_date) . "
                AND deleted=0
                ORDER BY id DESC
                LIMIT 1";
        return $this->db->query($sql)->getRow();
    }

    /**
     * Get pending tasks (assigned/in_progress/carry_forward) for a user that need attention.
     */
    function get_pending_for_user($user_id) {
        $tasks_table = $this->db->prefixTable('dr_daily_tasks');
        $sql = "SELECT * FROM $tasks_table
                WHERE user_id=" . intval($user_id) . "
                AND status IN ('assigned','in_progress','carry_forward')
                AND deleted=0
                ORDER BY task_date DESC";
        return $this->db->query($sql)->getResult();
    }

    /**
     * Get a user's most recent unfinished task before a given date — used for carry-forward suggestion.
     */
    function get_unfinished_before($user_id, $before_date) {
        $tasks_table = $this->db->prefixTable('dr_daily_tasks');
        $sql = "SELECT * FROM $tasks_table
                WHERE user_id=" . intval($user_id) . "
                AND task_date < " . $this->db->escape($before_date) . "
                AND status IN ('assigned','in_progress','carry_forward')
                AND deleted=0
                ORDER BY task_date DESC
                LIMIT 1";
        return $this->db->query($sql)->getRow();
    }
}
