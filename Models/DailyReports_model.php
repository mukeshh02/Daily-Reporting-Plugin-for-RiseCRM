<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyReports_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_reports';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $reports_table = $this->db->prefixTable('dr_reports');
        $users_table   = $this->db->prefixTable('users');
        $depts_table   = $this->db->prefixTable('dr_departments');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) $where .= " AND $reports_table.id=$id";

        $user_id = $this->_get_clean_value($options, "user_id");
        if ($user_id) $where .= " AND $reports_table.user_id=$user_id";

        $department_id = $this->_get_clean_value($options, "department_id");
        if ($department_id) $where .= " AND $reports_table.department_id=$department_id";

        $status = $this->_get_clean_value($options, "status");
        if ($status) $where .= " AND $reports_table.status=" . $this->db->escape($status);

        $date_from = $this->_get_clean_value($options, "date_from");
        if ($date_from) $where .= " AND $reports_table.report_date >= " . $this->db->escape($date_from);

        $date_to = $this->_get_clean_value($options, "date_to");
        if ($date_to) $where .= " AND $reports_table.report_date <= " . $this->db->escape($date_to);

        $report_date = $this->_get_clean_value($options, "report_date");
        if ($report_date) $where .= " AND $reports_table.report_date = " . $this->db->escape($report_date);

        // Filter by authorized staff if not specifically requested for a user
        if (!$user_id) {
            $staff_ids = $this->get_authorized_staff_ids();
            if (!empty($staff_ids)) {
                $staff_ids_str = implode(',', $staff_ids);
                $where .= " AND $reports_table.user_id IN ($staff_ids_str)";
            } else {
                $where .= " AND 1=0"; // No authorized staff, show nothing
            }
        }

        $sql = "SELECT $reports_table.*,
                    CONCAT($users_table.first_name,' ',$users_table.last_name) AS user_name,
                    $users_table.image AS user_avatar,
                    $depts_table.name AS department_name,
                    $depts_table.color AS department_color
                FROM $reports_table
                LEFT JOIN $users_table ON $users_table.id = $reports_table.user_id
                LEFT JOIN $depts_table ON $depts_table.id = $reports_table.department_id
                WHERE $reports_table.deleted=0 $where
                ORDER BY $reports_table.report_date DESC, $reports_table.id DESC";

        return $this->db->query($sql);
    }

    function get_dashboard_stats() {
        $users_table = $this->db->prefixTable('users');
        $attendance_table = $this->db->prefixTable('attendance');
        $reports_table = $this->db->prefixTable('dr_reports');
        $today = date('Y-m-d');
        $staff_ids = $this->get_authorized_staff_ids();
        $total_staff_count = count($staff_ids);

        if ($total_staff_count == 0) {
            return (object)[
                'total_members' => 0,
                'clocked_in' => 0,
                'missing_reports' => 0,
                'total_reports' => 0
            ];
        }

        $staff_ids_str = implode(',', $staff_ids);

        // 2. Currently clocked in (RISE uses status='incomplete' for active sessions)
        $clocked_in_sql = "SELECT COUNT(DISTINCT user_id) AS total 
                           FROM $attendance_table 
                           WHERE status='incomplete' AND deleted=0 AND user_id IN ($staff_ids_str)";
        $clocked_in_count = $this->db->query($clocked_in_sql)->getRow()->total;

        // 3. Submitted today
        $submitted_today_sql = "SELECT COUNT(DISTINCT user_id) AS total 
                                FROM $reports_table 
                                WHERE report_date = '$today' AND deleted=0 AND user_id IN ($staff_ids_str)";
        $submitted_today_count = $this->db->query($submitted_today_sql)->getRow()->total;

        // 4. Total reports (overall)
        $total_reports_sql = "SELECT COUNT(*) AS total FROM $reports_table WHERE deleted=0";
        $total_reports = $this->db->query($total_reports_sql)->getRow()->total;

        $missing_reports_count = $total_staff_count - $submitted_today_count;
        if ($missing_reports_count < 0) $missing_reports_count = 0;

        return (object)[
            'total_members' => $total_staff_count,
            'clocked_in' => $clocked_in_count,
            'missing_reports' => $missing_reports_count,
            'total_reports' => $total_reports
        ];
    }

    function get_pending_report_members($options = []) {
        $users_table   = $this->db->prefixTable('users');
        $reports_table = $this->db->prefixTable('dr_reports');
        
        $user_id       = $this->_get_clean_value($options, "user_id");
        $department_id = $this->_get_clean_value($options, "department_id");
        
        $date_from = $this->_get_clean_value($options, "date_from") ?: $this->_get_clean_value($options, "start_date");
        $date_to   = $this->_get_clean_value($options, "date_to")   ?: $this->_get_clean_value($options, "end_date");
        $specific_date = $this->_get_clean_value($options, "report_date");

        if ($specific_date) {
            $date_from = $specific_date;
            $date_to   = $specific_date;
        }

        if (!$date_from) $date_from = date('Y-m-d');
        if (!$date_to)   $date_to   = $date_from;

        // Limit range to 31 days just in case
        $start = new \DateTime($date_from);
        $end   = new \DateTime($date_to);
        $end->modify('+1 day'); // inclusive

        $interval = new \DateInterval('P1D');
        $period   = new \DatePeriod($start, $interval, $end);

        $staff_ids = $this->get_authorized_staff_ids();
        if ($user_id && !in_array($user_id, $staff_ids)) return []; // user not authorized
        if ($user_id) $staff_ids = [$user_id];

        if (empty($staff_ids)) return [];

        $staff_ids_str = implode(',', $staff_ids);

        // Get only authorized staff details
        $staff_sql = "SELECT id, first_name, last_name, image, job_title 
                      FROM $users_table 
                      WHERE id IN ($staff_ids_str) AND deleted=0 AND status='active'";
        $all_staff = $this->db->query($staff_sql)->getResult();

        $pending = [];
        $count = 0;
        foreach ($period as $date) {
            $current_date = $date->format('Y-m-d');
            
            // Skip future dates
            if ($current_date > date('Y-m-d')) continue;

            // Get IDs of those who submitted for this day
            $submitted_sql = "SELECT DISTINCT user_id FROM $reports_table WHERE report_date = '$current_date' AND deleted=0 AND user_id IN ($staff_ids_str)";
            $submitted_res = $this->db->query($submitted_sql)->getResultArray();
            $submitted_ids = array_column($submitted_res, 'user_id');

            foreach ($all_staff as $staff) {
                if (!in_array($staff->id, $submitted_ids)) {
                    $item = clone $staff;
                    $item->report_date = $current_date;
                    $pending[] = $item;
                    $count++;
                }
            }
            if ($count > 5000) break; // sanity limit
        }

        return $pending;
    }

    function get_authorized_staff_ids() {
        $users_table = $this->db->prefixTable('users');
        $team_table = $this->db->prefixTable('team');

        $reporting_teams = get_setting("daily_reporting_reporting_teams"); // CSV
        $reporting_members = get_setting("daily_reporting_reporting_members"); // CSV
        
        $staff_ids = [];

        // 1. Add individual members
        if ($reporting_members) {
            $staff_ids = array_merge($staff_ids, explode(',', $reporting_members));
        }

        // 2. Add members from teams
        if ($reporting_teams) {
            $team_ids = explode(',', $reporting_teams);
            $valid_team_ids = array_map('intval', $team_ids);
            $team_ids_str = implode(',', $valid_team_ids);
            
            $teams = $this->db->query("SELECT members FROM $team_table WHERE id IN ($team_ids_str) AND deleted=0")->getResult();
            foreach ($teams as $team) {
                if ($team->members) {
                    $staff_ids = array_merge($staff_ids, explode(',', $team->members));
                }
            }
        }

        if (empty($staff_ids)) return [];

        // 3. Unique and Validate active staff
        $staff_ids = array_unique($staff_ids);
        $ids_str = implode(',', array_map('intval', $staff_ids));
        
        $valid_sql = "SELECT id FROM $users_table WHERE id IN ($ids_str) AND user_type='staff' AND deleted=0 AND status='active'";
        $valid_res = $this->db->query($valid_sql)->getResultArray();
        
        return array_column($valid_res, 'id');
    }
}
