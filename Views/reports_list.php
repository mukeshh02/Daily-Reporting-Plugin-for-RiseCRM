<?php
$stats           = $stats ?? null;
$departments     = $departments ?? [];
$team_members    = $team_members ?? [];
$filter_dept     = $filter_dept ?? '';
$filter_user     = $filter_user ?? '';
$is_admin          = $is_admin ?? false;
$can_view_dashboard = $can_view_dashboard ?? false;
$is_reporting_member = $is_reporting_member ?? false;
?>
<div class="card border-top-0 rounded-top-0 xs-no-bottom-margin">

    <!-- Summary Stat Row -->
    <?php if ($can_view_dashboard): ?>
    <div class="row p15 pb0">
        <?php
        $stat_cards = [
            ['key' => 'dr_total_team_members',  'val' => $stats->total_members   ?? 0, 'icon' => 'users',         'class' => 'bg-info'],
            ['key' => 'dr_members_clocked_in',  'val' => $stats->clocked_in     ?? 0, 'icon' => 'clock',         'class' => 'bg-success'],
            ['key' => 'dr_reports_pending',     'val' => $stats->missing_reports ?? 0, 'icon' => 'alert-circle',  'class' => 'bg-danger'], // changed to bg-danger for visibility
            ['key' => 'dr_total_reports',       'val' => $stats->total_reports   ?? 0, 'icon' => 'clipboard',     'class' => 'bg-primary'],
        ];
        foreach ($stat_cards as $sc):
        ?>
        <div class="col-md-3 col-sm-6 col-12 mb15">
            <div class="card p15 border-left-3" style="border-left-color: var(--bs-<?php echo str_replace('bg-', '', $sc['class']); ?>)">
                <div class="d-flex align-items-center justify-content-between mb10">
                    <span class="text-off font-12 fw-bold text-uppercase"><?php echo app_lang($sc['key']); ?></span>
                    <span class="badge <?php echo $sc['class']; ?> p5 rounded">
                        <i data-feather="<?php echo $sc['icon']; ?>" class="icon-14"></i>
                    </span>
                </div>
                <div class="font-24 fw-bold"><?php echo $sc['val']; ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Reports Table -->
    <div class="table-responsive p15 pt0">
        <table id="dr-reports-table" class="display no-title" cellspacing="0" width="100%"></table>
    </div>
</div>

<?php
// Build filter dropdowns
$dept_dropdown = [["id" => "", "text" => "- " . app_lang("dr_department") . " -"]];
foreach ($departments as $d) {
    $dept_dropdown[] = ["id" => $d->id, "text" => $d->name];
}

$member_dropdown = [["id" => "", "text" => "- " . app_lang("member") . " -"]];
if ($can_view_dashboard && !empty($team_members)) {
    foreach ($team_members as $m) {
        $member_dropdown[] = ["id" => $m->id, "text" => $m->first_name . " " . $m->last_name];
    }
}
?>

<script type="text/javascript">
$(document).ready(function () {
        $("#dr-reports-table").appTable({
        source: '<?php echo_uri("daily_reporting/list_data") ?>',
        order: [[0, "desc"]],
        smartFilterIdentity: "dr_report_list",
        filterDropdown: [
            {name: "department_id", class: "w200", options: <?php echo json_encode($dept_dropdown); ?>},
            <?php if ($can_view_dashboard): ?>
            {name: "user_id",       class: "w200", options: <?php echo json_encode($member_dropdown); ?>}
            <?php endif; ?>
        ],
        rangeRadioButtons: [{name: "range_radio_button", selectedOption: 'dynamic', options: ['dynamic'], dynamicRanges: ['today', 'yesterday', 'this_week', 'last_week', 'this_month']}],
        columns: [
            {title: "<?php echo app_lang('id'); ?>",         class: "w50"},
            {title: "<?php echo app_lang('date'); ?>",        class: "w100"},
            {title: "<?php echo app_lang('member'); ?>",      class: "w150"},
            {title: "<?php echo app_lang('dr_department'); ?>",  class: "w150 text-center"},
            {title: "<?php echo app_lang('dr_summary'); ?>"},
            {title: "<?php echo app_lang('dr_submitted_at'); ?>", class: "w150"},
            {title: '<i data-feather="menu" class="icon-16"></i>', class: "text-center w50", orderable: false}
        ],
        printColumns: [0, 1, 2, 3, 4, 5],
        xlsColumns:   [0, 1, 2, 3, 4, 5],
        onInitComplete: function() {
            if (typeof feather !== 'undefined') feather.replace();
        }
    });
});
</script>
