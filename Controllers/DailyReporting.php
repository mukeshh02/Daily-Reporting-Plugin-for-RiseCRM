<?php

namespace DailyReporting\Controllers;

use App\Controllers\Security_Controller;
use DailyReporting\Models\DailyReports_model;
use DailyReporting\Models\DailyFormFields_model;
use DailyReporting\Models\DailyDepartments_model;
use DailyReporting\Models\DailyReportValues_model;
use DailyReporting\Models\DailyReportingMembers_model;
use DailyReporting\Models\DailyTasks_model;

class DailyReporting extends Security_Controller {

    protected $DailyReports_model;
    protected $DailyFormFields_model;
    protected $DailyDepartments_model;
    protected $DailyReportValues_model;
    protected $DailyReportingMembers_model;
    protected $DailyTasks_model;

    // Statuses removed as requested
    private $pipeline_statuses = [];
    private $status_badge_class = [];
    private $status_lang_key = [];

    function __construct() {
        parent::__construct();

        $this->DailyReports_model      = new DailyReports_model();
        $this->DailyFormFields_model   = new DailyFormFields_model();
        $this->DailyDepartments_model  = new DailyDepartments_model();
        $this->DailyReportValues_model = new DailyReportValues_model();
        $this->DailyReportingMembers_model = new DailyReportingMembers_model();
        $this->DailyTasks_model       = new DailyTasks_model();
        $this->Users_model            = model("App\Models\Users_model");

        if (!$this->_can_access()) {
            app_redirect("forbidden");
        }
    }

    // ----------------------------------------------------------------
    // Access Control
    // ----------------------------------------------------------------

    private function _can_access() {
        if ($this->login_user->is_admin) return true;
        if ($this->_can_view_full_dashboard()) return true;
        if ($this->_is_reporting_member()) return true;
        if ($this->_can_manage_forms_and_depts()) return true;
        return false;
    }

    private function _is_reporting_member() {
        $authorized_staff = $this->DailyReports_model->get_authorized_staff_ids();
        return in_array($this->login_user->id, $authorized_staff);
    }

    private function _can_view_full_dashboard() {
        if ($this->login_user->is_admin) return true;
        
        $dashboard_access = get_setting("daily_reporting_dashboard_access");
        if ($dashboard_access) {
            $allowed_users = explode(',', $dashboard_access);
            if (in_array($this->login_user->id, $allowed_users)) return true;
        }
        return false;
    }

    private function _can_manage_forms_and_depts() {
        if ($this->login_user->is_admin) return true;
        
        $admin_access = get_setting("daily_reporting_admin_access");
        if ($admin_access) {
            $allowed_users = explode(',', $admin_access);
            if (in_array($this->login_user->id, $allowed_users)) return true;
        }
        return false;
    }

    private function _base_view_data() {
        return [
            'login_user'           => $this->login_user,
            'is_admin'             => $this->login_user->is_admin,
            'can_view_dashboard'   => $this->_can_view_full_dashboard(),
            'can_manage_forms'     => $this->_can_manage_forms_and_depts(),
            'is_reporting_member'  => $this->_is_reporting_member(),
            'departments'          => $this->DailyDepartments_model->get_details()->getResult(),
            'pipeline_statuses'    => $this->pipeline_statuses,
        ];
    }

    private function _get_team_members() {
        return $this->Users_model->get_all_where(
            ["user_type" => "staff", "deleted" => 0, "status" => "active"]
        )->getResult();
    }

    function index() {
        app_redirect("daily_reporting/dashboard");
    }

    // ----------------------------------------------------------------
    // DASHBOARD — Tab Shell
    // ----------------------------------------------------------------

    function dashboard() {
        $view_data = $this->_base_view_data();
        $view_data['tab'] = 'dashboard';

        if ($this->request->isAJAX()) {
            if ($this->request->getVar("ajax_tab")) {
                $section = $this->request->getVar("section");
                if ($section === "pending") {
                    return $this->template->view('DailyReporting\Views/pending_reports', $this->_build_list_view_data());
                }
                if ($section === "members") {
                    return $this->template->view('DailyReporting\Views/members', $this->_build_list_view_data());
                }
                return $this->template->view('DailyReporting\Views/reports_list', $this->_build_list_view_data());
            }
            return $this->template->view('DailyReporting\Views/dashboard', $view_data);
        }
        return $this->template->render('DailyReporting\Views/dashboard', $view_data);
    }

    private function _build_list_view_data() {
        $view_data = $this->_base_view_data();
        $view_data['stats'] = $this->DailyReports_model->get_dashboard_stats();
        if ($this->_can_view_full_dashboard()) {
            $view_data['team_members'] = $this->_get_team_members();
        }
        return $view_data;
    }

    function pending_reports() {
        if (!$this->_can_view_full_dashboard()) {
            app_redirect("daily_reporting/dashboard");
        }
        return $this->template->render('DailyReporting\Views/dashboard', array_merge($this->_base_view_data(), ['tab' => 'pending']));
    }

    private function _make_pending_row($m) {
        $user_html = "<span class='avatar avatar-xs mr10'><img src='" . get_avatar($m->image) . "'></span> " . htmlspecialchars($m->first_name . ' ' . $m->last_name);

        return [
            $m->id,
            format_to_date($m->report_date, false),
            $user_html,
            htmlspecialchars($m->job_title ?: "-"),
            "<span class='badge bg-danger p5'>" . app_lang("pending") . "</span>"
        ];
    }

    // ----------------------------------------------------------------
    // LIST DATA — JSON feed for appTable()
    // ----------------------------------------------------------------

    function list_data() {
        $is_pending = $this->request->getPost("pending");
        $filter_dept  = $this->request->getPost("department_id");
        $filter_user  = $this->request->getPost("user_id");
        $filter_status = $this->request->getPost("status");

        // Handle date range filter
        $date_from = $this->request->getPost("start_date") ?: $this->request->getPost("date_from");
        $date_to   = $this->request->getPost("end_date")   ?: $this->request->getPost("date_to");
        $report_date = $this->request->getPost("report_date");

        if (!$this->_can_view_full_dashboard()) {
            $filter_user = $this->login_user->id;
        }

        $options = [];
        if ($filter_dept)   $options['department_id'] = $filter_dept;
        if ($filter_user)   $options['user_id']       = $filter_user;
        if ($filter_status) $options['status']        = $filter_status;
        if ($date_from)     $options['date_from']     = $date_from;
        if ($date_to)       $options['date_to']       = $date_to;
        if ($report_date)   $options['report_date']   = $report_date;

        if ($is_pending) {
            $list_data = $this->DailyReports_model->get_pending_report_members($options);
            $result = [];
            foreach ($list_data as $data) {
                $result[] = $this->_make_pending_row($data);
            }
        } else {
            $reports = $this->DailyReports_model->get_details($options)->getResult();
            $result  = [];
            foreach ($reports as $r) {
                $result[] = $this->_make_row($r);
            }
        }
        echo json_encode(["data" => $result]);
    }

    private function _make_row($r) {
        $dept_badge = "<span class='badge bg-secondary'>" . htmlspecialchars($r->department_name) . "</span>";
        $user_html  = "<span class='avatar avatar-xs mr10'><img src='" . get_avatar($r->user_avatar) . "'></span> " . htmlspecialchars($r->user_name);

        $action       = anchor(
            get_uri("daily_reporting/view_report/" . $r->id),
            "<i data-feather='eye' class='icon-14'></i>",
            ["class" => "view", "title" => app_lang("view")]
        );

        if ($this->login_user->is_admin || $this->_can_manage_forms_and_depts()) {
            $action .= js_anchor(
                "<i data-feather='x' class='icon-14 text-danger ml10'></i>",
                [
                    "title" => app_lang("delete"),
                    "class" => "delete",
                    "data-id" => $r->id,
                    "data-action-url" => get_uri("daily_reporting/delete_report"),
                    "data-action" => "delete-confirmation"
                ]
            );
        }

        return [
            $r->id,
            format_to_date($r->report_date, false),
            $user_html,
            $dept_badge,
            nl2br(htmlspecialchars($r->summary ?? '')),
            format_to_date($r->created_at, true),
            $action
        ];
    }

    // ----------------------------------------------------------------
    // SUBMIT REPORT
    // ----------------------------------------------------------------

    function submit($id = 0) {
        if (!$this->_is_reporting_member() && !$this->login_user->is_admin) {
             app_redirect("forbidden");
        }
        $view_data = $this->_base_view_data();
        $view_data['today'] = date('Y-m-d');
        $view_data['tab']   = 'submit';
        $view_data['report_info'] = null;
        $view_data['field_values'] = [];

        // Today's assigned task (from briefing)
        $view_data['today_task'] = $this->DailyTasks_model->get_for_user_date($this->login_user->id, date('Y-m-d'));

        if ($id) {
            $report = $this->DailyReports_model->get_one($id);
            if ($report && ($this->login_user->is_admin || $report->user_id == $this->login_user->id)) {
                // Restriction: Members can edit only on same day.
                if (!$this->login_user->is_admin && $report->report_date !== date('Y-m-d')) {
                    app_redirect("forbidden");
                }
                $view_data['report_info'] = $report;
                $view_data['field_values'] = $this->DailyReportValues_model->get_values_for_report($id);
            }
        }

        if ($this->request->isAJAX()) {
            return $this->template->view('DailyReporting\Views/submit_form', $view_data);
        }
        return $this->template->render('DailyReporting\Views/submit_form', $view_data);
    }

    // AJAX: dynamic fields on dept change
    function get_fields_for_dept() {
        $dept_id   = $this->request->getPost("department_id");
        $report_id = $this->request->getPost("report_id");
        $fields    = $this->DailyFormFields_model->get_details(['department_id' => intval($dept_id)])->getResult();
        
        if ($report_id) {
            $values = $this->DailyReportValues_model->get_values_for_report($report_id);
            $val_map = [];
            foreach ($values as $v) {
                $val_map[$v->field_id] = $v->field_value;
            }
            foreach ($fields as &$f) {
                $f->current_value = isset($val_map[$f->id]) ? $val_map[$f->id] : '';
            }
        }
        
        echo json_encode(['success' => true, 'fields' => $fields]);
    }

    function save_report() {
        $report_date   = $this->request->getPost("report_date") ?: date('Y-m-d');
        $department_id = $this->request->getPost("department_id");
        $summary       = $this->request->getPost("summary");
        $id            = $this->request->getPost("id");

        if (!$department_id) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        // 1. Restriction: Each member can submit only ONE report per day
        if (!$id) {
            $existing = $this->DailyReports_model->get_details([
                "user_id" => $this->login_user->id,
                "report_date" => $report_date
            ])->getRow();
            if ($existing) {
                echo json_encode(["success" => false, "message" => app_lang("dr_already_submitted_today")]);
                return;
            }
        } else {
            // 2. Restriction: Members can EDIT only on same day. Admin is free.
            $report_info = $this->DailyReports_model->get_one($id);
            if (!$this->login_user->is_admin && $report_info->report_date !== date('Y-m-d')) {
                echo json_encode(["success" => false, "message" => app_lang("dr_edit_expired")]);
                return;
            }
        }

        $data = [
            "user_id"       => $this->login_user->id,
            "department_id" => $department_id,
            "report_date"   => $report_date,
            "summary"       => $summary,
            "updated_at"    => get_current_utc_time(),
        ];

        if (!$id) {
            $data["created_at"] = get_current_utc_time();
            $data["status"]     = "submitted"; // default status
        }

        $report_id = $this->DailyReports_model->ci_save($data, $id);

        if ($report_id === false) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        if ($report_id === true) {
            // Update returned true (not insert), use the original $id
            $report_id = intval($id);
        }

        if ($report_id) {
            // Clear old values if editing — use parameterized query builder (Security: no raw interpolation)
            if ($id) {
                $db = \Config\Database::connect();
                $db->table($db->prefixTable('dr_report_values'))
                   ->where('report_id', intval($id))
                   ->delete();
            }

            $fields = $this->DailyFormFields_model->get_details(['department_id' => $department_id])->getResult();
            
            // 3. Validate required fields
            foreach ($fields as $field) {
                // Check conditional logic: skip validation if field is hidden
                if ($field->condition_field_id) {
                    $trigger_id = $field->condition_field_id;
                    $trigger_val = $this->request->getPost("field_" . $trigger_id);
                    if (is_array($trigger_val)) {
                        $trigger_val = implode(",", $trigger_val);
                    }
                    if ($trigger_val != $field->condition_value) {
                        continue; // Condition NOT met, field is hidden, so not required
                    }
                }

                if ($field->required) {
                    $val = $this->request->getPost("field_" . $field->id);
                    if (is_array($val)) $val = array_filter($val);
                    if (!$val) {
                        echo json_encode(["success" => false, "message" => $field->label . ": " . app_lang("field_required")]);
                        return;
                    }
                }
            }

            foreach ($fields as $field) {
                $val = $this->request->getPost("field_" . $field->id);
                if ($val !== null) {
                    $value_data = [
                        "report_id"   => $report_id,
                        "field_id"    => $field->id,
                        "field_value" => is_array($val) ? implode(',', $val) : $val,
                    ];
                    $this->DailyReportValues_model->ci_save($value_data);
                }
            }
            echo json_encode(["success" => true, "message" => app_lang("record_saved"), "id" => $report_id]);
        } else {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
        }
    }

    // ----------------------------------------------------------------
    // VIEW REPORT DETAIL
    // ----------------------------------------------------------------

    function view_report($id = 0) {
        if (!$id) app_redirect("daily_reporting/dashboard");

        $report = $this->DailyReports_model->get_details(["id" => $id])->getRow();
        if (!$report) app_redirect("daily_reporting/dashboard");

        if (!$this->_can_view_full_dashboard() && $report->user_id != $this->login_user->id) {
            app_redirect("forbidden");
        }

        $view_data = $this->_base_view_data();
        $view_data['report']       = $report;
        $view_data['field_values'] = $this->DailyReportValues_model->get_values_for_report($id);
        $view_data['task']         = $this->DailyTasks_model->get_for_user_date($report->user_id, $report->report_date);
        $view_data['tab']          = 'dashboard';
        
        // Restriction: Members can edit only on same day. Admin/HOD check.
        $view_data['can_edit'] = ($this->login_user->is_admin || $report->report_date === date('Y-m-d'));

        return $this->template->render('DailyReporting\Views/view_report', $view_data);
    }



    function delete_report() {
        if (!$this->login_user->is_admin && !$this->_can_manage_forms_and_depts()) {
            echo json_encode(["success" => false, "message" => app_lang("forbidden")]);
            return;
        }
        $id = $this->request->getPost("id");
        if ($id && $this->DailyReports_model->delete($id)) {
            echo json_encode(["success" => true, "message" => app_lang("record_deleted")]);
        } else {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
        }
    }

    // ----------------------------------------------------------------
    // FORM BUILDER
    // ----------------------------------------------------------------

    function form_builder() {
        if (!$this->_can_manage_forms_and_depts()) app_redirect("forbidden");

        $dept_id = $this->request->getVar("dept_id");
        $view_data = $this->_base_view_data();
        $view_data['tab'] = 'form_builder';
        $view_data['dept_id'] = $dept_id;

        if ($dept_id === null) {
            // Summary view: Department-wise Form List
            // Migration is run during install/update only — not on every page load
            $db = \Config\Database::connect();
            $dp = $db->prefixTable('dr_departments');
            $df = $db->prefixTable('dr_form_fields');
            
            $sql = "SELECT d.id, d.name, d.color, d.created_at,
                           (SELECT COUNT(*) FROM $df f WHERE f.department_id = d.id AND f.deleted=0) as total_fields,
                           (SELECT MAX(f.updated_at) FROM $df f WHERE f.department_id = d.id AND f.deleted=0) as last_updated
                    FROM $dp d 
                    WHERE d.deleted=0
                    ORDER BY d.sort ASC";

            try {
                $query = $db->query($sql);
                $view_data['form_list'] = ($query !== false) ? $query->getResult() : [];
            } catch (\Exception $e) {
                $view_data['form_list'] = [];
            }
            
            if ($this->request->isAJAX()) {
                return $this->template->view('DailyReporting\Views/department_wise_form_list', $view_data);
            }
            return $this->template->render('DailyReporting\Views/dashboard', $view_data);
        } else {
            // Detailed view for a specific department
            $view_data['form_fields'] = $this->DailyFormFields_model->get_details(['department_id' => $dept_id, 'exact_department' => true])->getResult();
            $view_data['selected_dept_id'] = $dept_id;
            
            if ($this->request->isAJAX()) {
                return $this->template->view('DailyReporting\Views/form_builder', $view_data);
            }
            return $this->template->render('DailyReporting\Views/dashboard', $view_data);
        }
    }
    

    function field_modal_form() {
        if (!$this->_can_manage_forms_and_depts()) app_redirect("forbidden");
        $id = $this->request->getPost("id");
        $dept_id = $this->request->getPost("department_id");
        $type = $this->request->getPost("field_type");
        $view_data = $this->_base_view_data();
        $view_data['field_info'] = $id ? $this->DailyFormFields_model->get_one($id) : false;
        $view_data['default_dept_id'] = $dept_id;
        $view_data['default_field_type'] = $type;
        return $this->template->view('DailyReporting\Views/modal_field_form', $view_data);
    }

    function save_field() {
        if (!$this->_can_manage_forms_and_depts()) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        $id   = $this->request->getPost("id");
        $label = $this->request->getPost("label");
        if (!$label) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        $data = [
            "department_id" => $this->request->getPost("department_id") ?: 0,
            "label"         => $label,
            "field_key"     => strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $label)),
            "field_type"    => $this->request->getPost("field_type") ?: "text",
            "options"       => $this->request->getPost("options"),
            "placeholder"   => $this->request->getPost("placeholder"),
            "default_value" => $this->request->getPost("default_value"),
            "help_text"     => $this->request->getPost("help_text"),
            "required"      => $this->request->getPost("required") ? 1 : 0,
            "column_width"  => in_array($this->request->getPost("column_width"), ['full','half','third','quarter'])
                                    ? $this->request->getPost("column_width") : 'full',
            "condition_field_id" => $this->request->getPost("condition_field_id") ?: 0,
            "condition_value"    => $this->request->getPost("condition_value") ?: null,
            "updated_at"    => get_current_utc_time(),
        ];

        $sort = $this->request->getPost("sort");
        if ($sort !== null) {
            $data["sort"] = $sort;
        }

        if (!$id) {
            $data["created_at"] = get_current_utc_time();
            if (!isset($data["sort"])) $data["sort"] = 0;
        }

        $save_id = $this->DailyFormFields_model->ci_save($data, $id);
        echo json_encode(["success" => true, "message" => app_lang("record_saved"), "id" => $save_id]);
    }

    function delete_field() {
        if (!$this->_can_manage_forms_and_depts()) { echo json_encode(["success" => false]); return; }
        $id = $this->request->getPost("id");
        if ($id) {
            $delete_data = ["deleted" => 1];
            $this->DailyFormFields_model->ci_save($delete_data, $id);
            echo json_encode(["success" => true, "message" => app_lang("record_deleted")]);
        } else {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
        }
    }

    function reorder_fields() {
        if (!$this->_can_manage_forms_and_depts()) { echo json_encode(["success" => false]); return; }
        $order = $this->request->getPost("order");
        if (is_array($order)) {
            foreach ($order as $sort => $id) {
                if ($id && is_numeric($id)) {
                    $save_data = ["sort" => $sort];
                    $this->DailyFormFields_model->ci_save($save_data, $id);
                }
            }
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false]);
        }
    }

    // ----------------------------------------------------------------
    // DEPARTMENTS
    // ----------------------------------------------------------------

    function departments() {
        if (!$this->_can_manage_forms_and_depts()) app_redirect("forbidden");

        $view_data = $this->_base_view_data();
        $view_data['tab'] = 'departments';

        if ($this->request->isAJAX()) {
            if ($this->request->getVar("ajax_tab")) {
                return $this->template->view('DailyReporting\Views/departments', $view_data);
            }
            return $this->template->view('DailyReporting\Views/dashboard', $view_data);
        }
        return $this->template->render('DailyReporting\Views/dashboard', $view_data);
    }

    function department_modal_form() {
        if (!$this->_can_manage_forms_and_depts()) app_redirect("forbidden");
        $id = $this->request->getPost("id");
        $view_data = $this->_base_view_data();
        $view_data['dept_info'] = $id ? $this->DailyDepartments_model->get_one($id) : false;
        return $this->template->view('DailyReporting\Views/modal_department_form', $view_data);
    }

    function save_department() {
        if (!$this->_can_manage_forms_and_depts()) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }
        $id   = $this->request->getPost("id");
        $name = $this->request->getPost("name");
        if (!$name) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }
        $data = [
            "name"  => $name,
            "color" => $this->request->getPost("color") ?: "#6366f1",
            "sort"  => $this->request->getPost("sort") ?: 0,
        ];
        $save_id = $this->DailyDepartments_model->ci_save($data, $id);
        echo json_encode(["success" => true, "message" => app_lang("record_saved"), "id" => $save_id]);
    }

    function delete_department() {
        if (!$this->_can_manage_forms_and_depts()) { echo json_encode(["success" => false]); return; }
        $id = $this->request->getPost("id");
        if ($id) {
            $delete_data = ["deleted" => 1];
            $this->DailyDepartments_model->ci_save($delete_data, $id);
            echo json_encode(["success" => true, "message" => app_lang("record_deleted")]);
        } else {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
        }
    }

    // ================================================================
    // MORNING BRIEFING (v0.3)
    // ================================================================

    /**
     * Briefing access — admin OR users with HOD permission OR full dashboard access.
     */
    private function _can_run_briefing() {
        if ($this->login_user->is_admin) return true;
        if ($this->_can_view_full_dashboard()) return true;

        $permissions = $this->login_user->permissions ?? [];
        if (is_string($permissions)) $permissions = unserialize($permissions);
        if (is_array($permissions) && get_array_value($permissions, "daily_reporting_hod") == "1") {
            return true;
        }
        return false;
    }

    /**
     * Main Briefing page — full layout (sidebar + content panel).
     */
    function briefing() {
        if (!$this->_can_run_briefing()) app_redirect("forbidden");

        // Clean up temporary CleanupDR plugin files if they exist
        $cleanup_dir = PLUGINPATH . 'CleanupDR/';
        if (is_dir($cleanup_dir)) {
            if (file_exists($cleanup_dir . 'index.php')) {
                @unlink($cleanup_dir . 'index.php');
            }
            @rmdir($cleanup_dir);
        }

        $today      = date('Y-m-d');
        $yesterday  = date('Y-m-d', strtotime('-1 day'));

        $view_data  = $this->_base_view_data();
        $view_data['tab']             = 'briefing';
        $view_data['today']           = $today;
        $view_data['yesterday']       = $yesterday;
        $view_data['briefing_users']  = $this->_get_briefing_users($yesterday, $today);

        return $this->template->render('DailyReporting\Views/briefing', $view_data);
    }

    /**
     * Build sidebar list — authorized staff + their yesterday-report + today-task status.
     */
    private function _get_briefing_users($yesterday, $today) {
        $staff_ids = $this->DailyReports_model->get_authorized_staff_ids();
        if (empty($staff_ids)) return [];

        $db = \Config\Database::connect();
        $users_table   = $db->prefixTable('users');
        $reports_table = $db->prefixTable('dr_reports');
        $tasks_table   = $db->prefixTable('dr_daily_tasks');
        $depts_table   = $db->prefixTable('dr_departments');

        $ids_str = implode(',', array_map('intval', $staff_ids));

        $sql = "SELECT u.id, u.first_name, u.last_name, u.image, u.job_title,
                       (SELECT r.id FROM $reports_table r
                          WHERE r.user_id=u.id AND r.report_date=" . $db->escape($yesterday) . "
                          AND r.deleted=0 ORDER BY r.id DESC LIMIT 1) AS yesterday_report_id,
                       (SELECT r.department_id FROM $reports_table r
                          WHERE r.user_id=u.id AND r.report_date=" . $db->escape($yesterday) . "
                          AND r.deleted=0 ORDER BY r.id DESC LIMIT 1) AS yesterday_dept_id,
                       (SELECT t.id FROM $tasks_table t
                          WHERE t.user_id=u.id AND t.task_date=" . $db->escape($today) . "
                          AND t.deleted=0 ORDER BY t.id DESC LIMIT 1) AS today_task_id
                FROM $users_table u
                WHERE u.id IN ($ids_str) AND u.deleted=0 AND u.status='active'
                ORDER BY u.first_name ASC";

        $rows = $db->query($sql)->getResult();

        // Attach dept name via a small lookup
        $dept_lookup = [];
        $deps = $db->query("SELECT id, name, color FROM $depts_table WHERE deleted=0")->getResult();
        foreach ($deps as $d) {
            $dept_lookup[$d->id] = $d;
        }
        foreach ($rows as &$r) {
            $r->dept_name = (!empty($r->yesterday_dept_id) && isset($dept_lookup[$r->yesterday_dept_id]))
                            ? $dept_lookup[$r->yesterday_dept_id]->name : '';
        }
        return $rows;
    }

    /**
     * AJAX: load yesterday's report + assign-task panel for the selected user.
     */
    function briefing_user_data() {
        if (!$this->_can_run_briefing()) {
            echo json_encode(["success" => false, "message" => app_lang("forbidden")]);
            return;
        }

        $user_id   = intval($this->request->getPost("user_id"));
        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        if (!$user_id) {
            echo json_encode(["success" => false, "message" => "Invalid user"]);
            return;
        }

        $user_info = $this->Users_model->get_one($user_id);
        if (!$user_info || $user_info->deleted) {
            echo json_encode(["success" => false, "message" => "User not found"]);
            return;
        }

        // Yesterday's report (if any)
        $report  = $this->DailyReports_model->get_details(["user_id" => $user_id, "report_date" => $yesterday])->getRow();
        $fields  = [];
        $values  = [];
        if ($report) {
            $field_rs = $this->DailyFormFields_model->get_details(['department_id' => $report->department_id])->getResult();
            $fields   = $field_rs;
            $val_rs   = $this->DailyReportValues_model->get_values_for_report($report->id);
            foreach ($val_rs as $v) {
                $values[$v->field_id] = $v->field_value;
            }
        }

        // Today's task (if already assigned)
        $task = $this->DailyTasks_model->get_for_user_date($user_id, $today);

        // Carry-forward suggestion (last unfinished task before today)
        $carry = $this->DailyTasks_model->get_unfinished_before($user_id, $today);

        $view_data = [
            'login_user'  => $this->login_user,
            'user_info'   => $user_info,
            'today'       => $today,
            'yesterday'   => $yesterday,
            'report'      => $report,
            'fields'      => $fields,
            'values'      => $values,
            'task'        => $task,
            'carry'       => $carry,
            'departments' => $this->DailyDepartments_model->get_details()->getResult(),
        ];

        return $this->template->view('DailyReporting\Views/briefing_user_panel', $view_data);
    }

    /**
     * Save (insert/update) a daily task assignment.
     */
    function save_task() {
        if (!$this->_can_run_briefing()) {
            echo json_encode(["success" => false, "message" => app_lang("forbidden")]);
            return;
        }

        $id          = $this->request->getPost("id");
        $user_id     = intval($this->request->getPost("user_id"));
        $task_date   = $this->request->getPost("task_date") ?: date('Y-m-d');
        $description = trim($this->request->getPost("task_description"));
        $priority    = $this->request->getPost("priority") ?: 'medium';
        $dept_id     = intval($this->request->getPost("department_id"));

        if (!in_array($priority, ['low', 'medium', 'high'])) $priority = 'medium';

        if (!$user_id) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        if ($description === '') {
            $existing = null;
            if ($id) {
                $existing = $this->DailyTasks_model->get_one($id);
            } else {
                $existing = $this->DailyTasks_model->get_for_user_date($user_id, $task_date);
            }
            if ($existing && $existing->id) {
                $this->DailyTasks_model->delete($existing->id);
            }
            echo json_encode(["success" => true, "message" => app_lang("record_deleted"), "id" => 0, "deleted" => true]);
            return;
        }


        // Fetch existing task to preserve individual task statuses
        $existing_task = null;
        if ($id) {
            $existing_task = $this->DailyTasks_model->get_one($id);
        } else {
            $existing_task = $this->DailyTasks_model->get_for_user_date($user_id, $task_date);
        }

        $existing_map = [];
        if ($existing_task && !empty($existing_task->task_description)) {
            $existing_lines = array_filter(array_map('trim', explode("\n", $existing_task->task_description)));
            foreach ($existing_lines as $el) {
                $status = 'assigned';
                $priority = 'medium';
                $clean_text = $el;
                if (preg_match('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/', $el, $matches)) {
                    $status = $matches[1];
                    if (!empty($matches[2])) {
                        $priority = $matches[2];
                    }
                    $clean_text = trim($matches[3]);
                }
                $existing_map[$clean_text] = [
                    'status' => $status,
                    'priority' => $priority
                ];
            }
        }

        // Process lines and restore/add status & priority prefix
        $lines = array_filter(array_map('trim', explode("\n", $description)));
        $processed_lines = [];
        foreach ($lines as $line) {
            $status = 'assigned';
            $priority = 'medium';
            $clean_line = $line;
            
            // Check if incoming line already has prefix
            if (preg_match('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/', $line, $matches)) {
                $status = $matches[1];
                if (!empty($matches[2])) {
                    $priority = $matches[2];
                }
                $clean_line = trim($matches[3]);
            } else {
                // If it is a completely new line (no prefix), check if it exists in the database already to restore status/priority
                if (isset($existing_map[$clean_line])) {
                    $status = $existing_map[$clean_line]['status'];
                    $priority = $existing_map[$clean_line]['priority'];
                } else {
                    $status = 'assigned';
                    // Default to overall task priority
                    $priority = $this->request->getPost("priority") ?: 'medium';
                }
            }
            $processed_lines[] = "[$status][$priority] $clean_line";
        }
        $description = implode("\n", $processed_lines);

        $data = [
            "user_id"          => $user_id,
            "department_id"    => $dept_id,
            "task_date"        => $task_date,
            "task_description" => $description,
            "priority"         => $priority,
            "assigned_by"      => $this->login_user->id,
            "updated_at"       => get_current_utc_time(),
        ];

        if (!$id) {
            $data["created_at"] = get_current_utc_time();
            $data["status"]     = "assigned";
        }

        $save_id = $this->DailyTasks_model->ci_save($data, $id);
        if ($save_id === false) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }
        echo json_encode(["success" => true, "message" => app_lang("record_saved"), "id" => $save_id]);
    }

    /**
     * Mark a task as skipped (e.g. user on leave).
     */
    function skip_task() {
        if (!$this->_can_run_briefing()) { echo json_encode(["success" => false]); return; }

        $user_id   = intval($this->request->getPost("user_id"));
        $task_date = $this->request->getPost("task_date") ?: date('Y-m-d');
        $reason    = trim($this->request->getPost("reason") ?: '');

        if (!$user_id) { echo json_encode(["success" => false]); return; }

        $existing = $this->DailyTasks_model->get_for_user_date($user_id, $task_date);
        $data = [
            "user_id"          => $user_id,
            "task_date"        => $task_date,
            "task_description" => $reason !== '' ? $reason : '— Skipped —',
            "priority"         => 'low',
            "status"           => 'skipped',
            "assigned_by"      => $this->login_user->id,
            "updated_at"       => get_current_utc_time(),
        ];
        if (!$existing) {
            $data["created_at"] = get_current_utc_time();
        }
        $save_id = $this->DailyTasks_model->ci_save($data, $existing ? $existing->id : 0);
        echo json_encode(["success" => $save_id !== false, "message" => app_lang("record_saved")]);
    }

    /**
     * Employee updates the status of their assigned task from the submit form.
     */
    function update_task_status() {
        $task_id = intval($this->request->getPost("task_id"));
        $status  = $this->request->getPost("status");
        $note    = trim($this->request->getPost("completion_note") ?: '');
        $task_description = $this->request->getPost("task_description");

        if (!$task_id || !in_array($status, ['assigned', 'in_progress', 'completed', 'carry_forward'])) {
            echo json_encode(["success" => false, "message" => app_lang("error_occurred")]);
            return;
        }

        $task = $this->DailyTasks_model->get_one($task_id);
        if (!$task || $task->user_id != $this->login_user->id) {
            echo json_encode(["success" => false, "message" => app_lang("forbidden")]);
            return;
        }

        $data = [
            "status"          => $status,
            "completion_note" => $note,
            "updated_at"      => get_current_utc_time(),
        ];
        if ($task_description !== null) {
            $data["task_description"] = trim($task_description);
        }
        $this->DailyTasks_model->ci_save($data, $task_id);
        echo json_encode(["success" => true, "message" => app_lang("record_saved")]);
    }

    // ================================================================

    function save_update() {
        if (!($this->login_user && $this->login_user->is_admin)) {
            show_404();
        }

        $this->validate_submitted_data(array(
            "file_name" => "required"
        ));

        $temp_file_path = get_setting("temp_file_path");
        $file_name = $this->request->getPost("file_name");
        $plugin_zip_file = $temp_file_path . $file_name;

        if (!class_exists('ZipArchive')) {
            echo json_encode(array("success" => false, 'message' => "Please install the ZipArchive package in your server."));
            exit();
        }

        if (!file_exists($plugin_zip_file)) {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            exit();
        }

        try {
            $zip = new \ZipArchive;
            if ($zip->open($plugin_zip_file) !== TRUE) {
                echo json_encode(array("success" => false, 'message' => "Could not open ZIP file."));
                exit();
            }

            $plugin_path = FCPATH . "plugins/";

            // Extract to plugins directory
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $file_info_array = $zip->statIndex($i);
                $extracted_file_name = get_array_value($file_info_array, "name");
                $dir = dirname($extracted_file_name);

                if (substr($extracted_file_name, -1, 1) == '/') {
                    continue;
                }

                // --- Security: ZIP Slip prevention ---
                // Verify the extracted path stays within the plugins directory
                $real_plugin_path = realpath($plugin_path);
                $target_path      = $plugin_path . $extracted_file_name;
                // Resolve as much of the path as possible without requiring it to exist yet
                $real_target = realpath(dirname($target_path));
                if ($real_target === false || strpos($real_target . DIRECTORY_SEPARATOR, $real_plugin_path . DIRECTORY_SEPARATOR) !== 0) {
                    throw new \Exception("Path traversal detected in ZIP entry: " . $extracted_file_name);
                }

                // Create directory if it doesn't exist
                if ($dir !== "." && !is_dir($plugin_path . $dir)) {
                    if (!mkdir($plugin_path . $dir, 0755, true)) {
                        throw new \Exception("Failed to create directory: " . $dir);
                    }
                }

                // Write file
                $contents = $zip->getFromIndex($i);
                if (file_put_contents($plugin_path . $extracted_file_name, $contents) === false) {
                    throw new \Exception("Failed to write file: " . $extracted_file_name);
                }
            }

            $zip->close();
            delete_file_from_directory($plugin_zip_file);

            // Run migrations immediately after file update 
            if (file_exists($plugin_path . "DailyReporting/Config/Migration.php")) {
                require_once $plugin_path . "DailyReporting/Config/Migration.php";
                \DailyReporting\Config\Migration::run();
            }

            echo json_encode(array("success" => true, 'message' => "Plugin updated successfully. Reloading..."));
        } catch (\Exception $ex) {
            echo json_encode(array("success" => false, 'message' => $ex->getMessage()));
        }
    }
}
