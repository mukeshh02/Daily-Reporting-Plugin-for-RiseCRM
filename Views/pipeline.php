<?php
$pipeline_statuses  = $pipeline_statuses ?? [];
$stages             = $stages ?? [];
$departments        = $departments ?? [];
$team_members       = $team_members ?? [];
$filter_dept        = $filter_dept ?? '';
$filter_user        = $filter_user ?? '';
$filter_date_from   = $filter_date_from ?? date('Y-m-d');
$filter_date_to     = $filter_date_to ?? date('Y-m-d');
$is_admin_or_hod    = $is_admin_or_hod ?? false;

// Build dropdowns for appFilters
$dept_dropdown    = [["id" => "", "text" => "- " . app_lang("dr_department") . " -"]];
foreach ($departments as $d) {
    $dept_dropdown[] = ["id" => $d->id, "text" => $d->name, "isSelected" => ($filter_dept == $d->id)];
}

$member_dropdown  = [["id" => "", "text" => "- " . app_lang("member") . " -"]];
if ($is_admin_or_hod && !empty($team_members)) {
    foreach ($team_members as $m) {
        $member_dropdown[] = ["id" => $m->id, "text" => $m->first_name . " " . $m->last_name, "isSelected" => ($filter_user == $m->id)];
    }
}
?>
<div class="card border-top-0 rounded-top-0 xs-no-bottom-margin">
    <div id="js-dr-kanban-filter-container">
        <div id="dr-kanban-filters"></div>
    </div>

    <div id="dr-load-kanban">
        <?php echo view("DailyReporting\Views/kanban_view", [
            'pipeline_statuses' => $pipeline_statuses,
            'stages'            => $stages,
        ]); ?>
    </div>
</div>

<img id="move-icon" class="hide" src="<?php echo get_file_uri("assets/images/move.png"); ?>" alt="" />

<script type="text/javascript">
var drKanbanContainerWidth = "";

adjustViewHeightWidth = function () {
    if (!$("#dr-kanban-container").length) return false;

    var totalColumns = "<?php echo count($pipeline_statuses); ?>";
    var columnWidth = (335 * totalColumns) + 5;
    if (isMobile()) {
        columnWidth = (230 * totalColumns) + 5;
    }

    if (columnWidth > drKanbanContainerWidth) {
        $("#dr-kanban-container").css("width", columnWidth + "px");
    } else {
        $("#dr-kanban-container").css("width", "100%");
    }

    var $wrapper = $("#kanban-wrapper");
    if ($wrapper.length && $wrapper[0].offsetWidth < $wrapper[0].scrollWidth) {
        $wrapper.css("overflow-x", "scroll");
    } else if ($wrapper.length) {
        $wrapper.css("overflow-x", "hidden");
    }

    if ($(".kanban-item-list").length) {
        var columnHeight = $(window).height() - $(".kanban-item-list").offset().top - 30;
        if (isMobile()) columnHeight = $(window).height() - 30;
        $(".kanban-item-list").height(columnHeight);
        $(".kanban-item-list").each(function () {
            $(this).css("overflow-y", this.offsetHeight < this.scrollHeight ? "scroll" : "hidden");
        });
    }
};

$(document).ready(function () {
    drKanbanContainerWidth = $("#dr-kanban-container").width();
    var scrollLeft = 0;

    var filterConfig = {
        source: '<?php echo get_uri("daily_reporting/pipeline_data"); ?>',
        targetSelector: '#dr-load-kanban',
        smartFilterIdentity: "dr_kanban",
        filterDropdown: [
            {name: "department_id", class: "w200", options: <?php echo json_encode($dept_dropdown); ?>}
            <?php if ($is_admin_or_hod): ?>
            ,{name: "user_id", class: "w200", options: <?php echo json_encode($member_dropdown); ?>}
            <?php endif; ?>
        ],
        filterDateRange: {name: "report_date_range", class: "w200"},
        beforeRelaodCallback: function () {
            scrollLeft = $("#kanban-wrapper").scrollLeft();
        },
        afterRelaodCallback: function () {
            setTimeout(function () {
                $("#kanban-wrapper").animate({scrollLeft: scrollLeft}, 'slow');
            }, 500);
        }
    };

    $("#dr-kanban-filters").appFilters(filterConfig);
    adjustViewHeightWidth();
});

$(window).resize(function () {
    adjustViewHeightWidth();
});
</script>
