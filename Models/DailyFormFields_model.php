<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyFormFields_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_form_fields';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $fields_table = $this->db->prefixTable('dr_form_fields');
        $depts_table  = $this->db->prefixTable('dr_departments');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) $where .= " AND $fields_table.id=$id";

        $department_id = $this->_get_clean_value($options, "department_id");
        if ($department_id !== null && $department_id !== "") {
            if (isset($options["exact_department"]) && $options["exact_department"]) {
                $where .= " AND $fields_table.department_id=" . intval($department_id);
            } else {
                $where .= " AND ($fields_table.department_id=0 OR $fields_table.department_id=" . intval($department_id) . ")";
            }
        }

        $sql = "SELECT $fields_table.*,
                    $depts_table.name AS department_name
                FROM $fields_table
                LEFT JOIN $depts_table ON $depts_table.id = $fields_table.department_id
                WHERE $fields_table.deleted=0 $where
                ORDER BY $fields_table.sort ASC, $fields_table.id ASC";

        return $this->db->query($sql);
    }
}
