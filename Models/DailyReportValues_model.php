<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyReportValues_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_report_values';
        parent::__construct($this->table);
    }

    function get_values_for_report($report_id) {
        $values_table = $this->db->prefixTable('dr_report_values');
        $fields_table = $this->db->prefixTable('dr_form_fields');

        $sql = "SELECT $values_table.*, $fields_table.label, $fields_table.field_type, $fields_table.field_key
                FROM $values_table
                LEFT JOIN $fields_table ON $fields_table.id = $values_table.field_id
                WHERE $values_table.report_id=" . intval($report_id);

        return $this->db->query($sql)->getResult();
    }

    function delete_by_report($report_id) {
        $table = $this->db->prefixTable('dr_report_values');
        $this->db->query("DELETE FROM `$table` WHERE report_id=" . intval($report_id));
    }
}
