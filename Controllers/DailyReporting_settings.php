<?php

namespace DailyReporting\Controllers;

use App\Controllers\Security_Controller;

class DailyReporting_settings extends Security_Controller {

    function __construct() {
        parent::__construct();
        // Only admin can access these simplified settings
        $this->access_only_admin();
    }

    function index() {
        $db = \Config\Database::connect();
        $db_prefix = $db->getPrefix();

        // Get teams
        $view_data["teams_dropdown"] = $db->query("SELECT id, title FROM {$db_prefix}team WHERE deleted=0")->getResult();
        
        // Get staff
        $view_data["staff_dropdown"] = $db->query("SELECT id, first_name, last_name FROM {$db_prefix}users WHERE user_type='staff' AND deleted=0 AND status='active'")->getResult();

        return $this->template->render("DailyReporting\Views/settings/index", $view_data);
    }

    function save_settings() {
        $this->access_only_admin();
        $Settings_model = model("App\Models\Settings_model");

        $settings = array(
            "daily_reporting_reporting_members",
            "daily_reporting_reporting_teams",
            "daily_reporting_dashboard_access",
            "daily_reporting_admin_access"
        );

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_array($value)) {
                $value = implode(",", $value);
            }
            $Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }
}
