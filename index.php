<?php

defined('PLUGINPATH') or exit('No direct script access allowed');

/*
  Plugin Name: Daily Reporting
  Description: A comprehensive daily reporting system for team members with form builder, department-wise submissions, Morning Briefing for task assignment, pipeline view, and role-based dashboard.
  Version: 0.4
  Author: Akashcamera.com
*/

// Run database migrations on app access — Optimized to only run when version changes
app_hooks()->add_action('app_hook_before_app_access', function () {
    $current_version = "0.4";
    if (get_setting("daily_reporting_db_version") !== $current_version) {
        require_once __DIR__ . '/Config/Migration.php';
        \DailyReporting\Config\Migration::run();
        
        // Save version to avoid running again next time
        $Settings_model = model("App\Models\Settings_model");
        $Settings_model->save_setting("daily_reporting_db_version", $current_version);
    }
});

// Register installation hook
register_installation_hook("DailyReporting", function () {
    include PLUGINPATH . "DailyReporting/install.php";
});

// Register uninstallation hook
register_uninstallation_hook("DailyReporting", function () {
    include PLUGINPATH . "DailyReporting/uninstall.php";
});

// Register update hook
register_update_hook("DailyReporting", function () {
    echo view('DailyReporting\Views\updates\modal_form');
});

// --- Helper: Access Check ---
if (!function_exists('instance_can_view_daily_reporting')) {
    function instance_can_view_daily_reporting() {
        $users_model = model("App\Models\Users_model");
        $login_user_id = $users_model->login_user_id();
        if (!$login_user_id) return false;

        $user_info = $users_model->get_access_info($login_user_id);
        if (!$user_info) return false;
        
        // All Staff members can access the module (at least for submission)
        if ($user_info->user_type === "staff") return true;

        return false;
    }
}

// --- Add Sidebar Menu ---
app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    if (instance_can_view_daily_reporting()) {
        $users_model = model("App\Models\Users_model");
        $login_user_id = $users_model->login_user_id();
        $user_info = $users_model->get_access_info($login_user_id);
        
        $is_admin = isset($user_info->is_admin) && $user_info->is_admin;
        $permissions = isset($user_info->permissions) ? (is_array($user_info->permissions) ? $user_info->permissions : unserialize($user_info->permissions)) : [];
        $is_hod = get_array_value($permissions, "daily_reporting_hod") == "1";

        // Briefing access — admin, HOD, or users in dashboard_access setting
        $dashboard_access = get_setting("daily_reporting_dashboard_access");
        $allowed_dash = $dashboard_access ? explode(',', $dashboard_access) : [];
        $can_brief = $is_admin || $is_hod || in_array($login_user_id, $allowed_dash);

        $submenu = [];
        $submenu["dr_tab_reports"] = [
            "name"  => "dr_tab_reports",
            "url"   => "daily_reporting/dashboard",
            "class" => "list"
        ];

        if ($can_brief) {
            $submenu["dr_morning_briefing"] = [
                "name"  => "dr_morning_briefing",
                "url"   => "daily_reporting/briefing",
                "class" => "coffee"
            ];
        }

        $submenu["dr_submit_report"] = [
            "name"  => "dr_submit_report",
            "url"   => "daily_reporting/submit",
            "class" => "plus-circle"
        ];

        $main_url = "daily_reporting/dashboard";

        $sidebar_menu["daily_reporting"] = [
            "name"    => "daily_reporting",
            "url"     => $main_url,
            "class"   => "clipboard",
            "submenu" => $submenu
        ];
    }
    return $sidebar_menu;
});
// --- Add Admin Settings Menu ---
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    if (instance_can_view_daily_reporting()) {
        $settings_menu["setup"][] = array("name" => "daily_reporting_settings", "url" => "daily_reporting_settings");
    }
    return $settings_menu;
});

// --- Role Permissions UI ---
app_hooks()->add_action('app_hook_role_permissions_extension', function () {
    $request = \Config\Services::request();
    $uri = $request->getUri();
    $segments = $uri->getSegments();
    $role_id = isset($segments[2]) ? $segments[2] : 0;

    if ($role_id) {
        $db = db_connect('default');
        $dbprefix = get_db_prefix();
        $role_info = $db->query("SELECT permissions FROM " . $dbprefix . "roles WHERE id=$role_id")->getRow();
        $permissions = $role_info ? unserialize($role_info->permissions) : array();
        if (!is_array($permissions)) $permissions = array();

        $dr_access = get_array_value($permissions, "daily_reporting_access");

        echo '<li>';
        echo '<div class="row">';
        echo '<label for="daily_reporting_access" class="col-md-3"><span data-feather="clipboard" class="icon-14"></span> ' . app_lang("daily_reporting_access") . '</label>';
        echo '<div class="col-md-9">';
        echo form_checkbox("daily_reporting_access", "1", $dr_access ? true : false, "id='daily_reporting_access' class='form-check-input'");
        echo '</div>';
        echo '</div>';
        echo '</li>';

        $dr_hod = get_array_value($permissions, "daily_reporting_hod");
        echo '<li>';
        echo '<div class="row">';
        echo '<label for="daily_reporting_hod" class="col-md-3"><span data-feather="eye" class="icon-14"></span> ' . app_lang("daily_reporting_hod") . '</label>';
        echo '<div class="col-md-9">';
        echo form_checkbox("daily_reporting_hod", "1", $dr_hod ? true : false, "id='daily_reporting_hod' class='form-check-input'");
        echo '</div>';
        echo '</div>';
        echo '</li>';

        $dr_manage_members = get_array_value($permissions, "daily_reporting_manage_members");
        echo '<li>';
        echo '<div class="row">';
        echo '<label for="daily_reporting_manage_members" class="col-md-3"><span data-feather="users" class="icon-14"></span> ' . app_lang("daily_reporting_manage_members") . '</label>';
        echo '<div class="col-md-9">';
        echo form_checkbox("daily_reporting_manage_members", "1", $dr_manage_members ? true : false, "id='daily_reporting_manage_members' class='form-check-input'");
        echo '</div>';
        echo '</div>';
        echo '</li>';
    }
});

// --- Save Role Permissions ---
app_hooks()->add_filter('app_filter_role_permissions_save_data', function ($permissions) {
    $request = \Config\Services::request();
    $permissions["daily_reporting_access"] = $request->getPost("daily_reporting_access") ? 1 : 0;
    $permissions["daily_reporting_hod"]    = $request->getPost("daily_reporting_hod") ? 1 : 0;
    $permissions["daily_reporting_manage_members"] = $request->getPost("daily_reporting_manage_members") ? 1 : 0;
    return $permissions;
});

// --- Inject Quick Add Link ---
app_hooks()->add_action('app_hook_layout_main_view_extension', function () {
    $users_model = model("App\Models\Users_model");
    $login_user_id = $users_model->login_user_id();
    if (!$login_user_id) return;
    
    $user_info = $users_model->get_access_info($login_user_id);
    if ($user_info->user_type !== "staff") return;

    $submit_url = get_uri("daily_reporting/submit");
    $lang_submit = app_lang("dr_submit_report");
    
    echo "
    <script type='text/javascript'>
        $(document).ready(function() {
            var drLink = \"<a href='{$submit_url}' class='dropdown-item clearfix' title='{$lang_submit}'><i data-feather='clipboard' class='icon-14 mr10'></i> {$lang_submit}</a>\";
            $('.quick-add-dropdown li').prepend(drLink);
            if (typeof feather !== 'undefined') feather.replace();
        });
    </script>
    ";
});
