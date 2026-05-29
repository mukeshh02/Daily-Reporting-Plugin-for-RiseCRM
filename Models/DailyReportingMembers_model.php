<?php

namespace DailyReporting\Models;

use App\Models\Crud_model;

class DailyReportingMembers_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dr_members';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $dr_members_table = $this->db->prefixTable('dr_members');
        $users_table = $this->db->prefixTable('users');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $dr_members_table.id=$id";
        }

        $user_id = $this->_get_clean_value($options, "user_id");
        if ($user_id) {
            $where .= " AND $dr_members_table.user_id=$user_id";
        }

        $sql = "SELECT $dr_members_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS member_name, $users_table.image AS member_avatar, $users_table.job_title
        FROM $dr_members_table
        LEFT JOIN $users_table ON $users_table.id = $dr_members_table.user_id
        WHERE $dr_members_table.deleted=0 $where";

        return $this->db->query($sql);
    }

}
