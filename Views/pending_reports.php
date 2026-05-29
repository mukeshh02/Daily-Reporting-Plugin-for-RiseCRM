<?php
$departments     = $departments ?? [];
$team_members    = $team_members ?? [];
$is_admin_or_hod  = $is_admin_or_hod ?? false;
?>
<div class="card border-top-0 rounded-top-0">
    <div class="table-responsive p15 pt0">
        <table id="dr-pending-reports-table" class="display no-title" cellspacing="0" width="100%"></table>
    </div>
</div>

<?php
$dept_dropdown = [["id" => "", "text" => "- " . app_lang("dr_department") . " -"]];
foreach ($departments as $d) {
    $dept_dropdown[] = ["id" => $d->id, "text" => $d->name];
}

$member_dropdown = [["id" => "", "text" => "- " . app_lang("member") . " -"]];
if ($is_admin_or_hod && !empty($team_members)) {
    foreach ($team_members as $m) {
        $member_dropdown[] = ["id" => $m->id, "text" => $m->first_name . " " . $m->last_name];
    }
}
?>

<script type="text/javascript">
$(document).ready(function () {
    $("#dr-pending-reports-table").appTable({
        source: '<?php echo_uri("daily_reporting/list_data") ?>',
        filterParams: {pending: 1},
        order: [[1, "desc"]],
        smartFilterIdentity: "dr_pending_report_list",
        filterDropdown: [
            {name: "department_id", class: "w200", options: <?php echo json_encode($dept_dropdown); ?>},
            <?php if ($is_admin_or_hod): ?>
            {name: "user_id",       class: "w200", options: <?php echo json_encode($member_dropdown); ?>}
            <?php endif; ?>
        ],
        rangeRadioButtons: [{name: "range_radio_button", selectedOption: 'dynamic', options: ['dynamic'], dynamicRanges: ['today', 'yesterday', 'this_week', 'last_week', 'this_month']}],
        columns: [
            {title: "<?php echo app_lang('id'); ?>",         class: "w50"},
            {title: "<?php echo app_lang('date'); ?>",        class: "w100"},
            {title: "<?php echo app_lang('member'); ?>",      class: "w200"},
            {title: "<?php echo app_lang('job_title'); ?>"},
            {title: "<?php echo app_lang('status'); ?>",      class: "w100 text-center"}
        ],
        printColumns: [0, 1, 2, 3, 4],
        xlsColumns:   [0, 1, 2, 3, 4],
        onInitComplete: function() {
            if (typeof feather !== 'undefined') feather.replace();
        }
    });
});
</script>
