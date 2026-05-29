<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyDepartments_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_departments';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $table = $this->db->prefixTable('dr_departments');
        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) $where .= " AND $table.id=$id";

        $sql = "SELECT $table.* FROM $table WHERE $table.deleted=0 $where ORDER BY $table.sort ASC, $table.id ASC";
        return $this->db->query($sql);
    }
}
