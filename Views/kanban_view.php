<?php
$pipeline_statuses = $pipeline_statuses ?? [];
$stages            = $stages ?? [];

// Status label map using app_lang keys
$status_lang_keys = [
    'not_started' => 'dr_not_started',
    'in_progress' => 'dr_in_progress',
    'review'      => 'dr_under_review',
    'completed'   => 'dr_completed',
];

// Bootstrap badge classes for each status (no custom colors)
$status_badge_class = [
    'not_started' => 'bg-secondary',
    'in_progress' => 'bg-primary',
    'review'      => 'bg-warning',
    'completed'   => 'bg-success',
];
?>
<div class="panel-body pt0 pb0 no-border">
    <div id="kanban-wrapper" class="overflow-auto">
        <ul id="dr-kanban-container" class="kanban-container clearfix">
            <?php foreach ($pipeline_statuses as $key => $info):
                $stage_cards   = $stages[$key] ?? [];
                $status_label  = app_lang($status_lang_keys[$key] ?? $key);
                $badge_class   = $status_badge_class[$key] ?? 'bg-secondary';
            ?>
            <li class="kanban-col kanban-dr-<?php echo $key; ?>">
                <div class="kanban-col-title">
                    <i data-feather="<?php echo $info['icon']; ?>" class="icon-16 mr5"></i>
                    <?php echo $status_label; ?>
                    <span class="kanban-item-count float-end"><?php echo count($stage_cards); ?></span>
                </div>

                <div id="dr-kanban-list-<?php echo $key; ?>" class="kanban-item-list" data-status="<?php echo $key; ?>">
                    <?php foreach ($stage_cards as $r): ?>
                    <div class="kanban-item panel panel-default mb10" data-id="<?php echo $r->id; ?>">
                        <div class="panel-body p10">

                            <!-- User Row -->
                            <div class="d-flex align-items-center mb5">
                                <span class="avatar avatar-xs mr10">
                                    <img src="<?php echo get_avatar($r->user_avatar); ?>" alt="">
                                </span>
                                <strong class="font-13 text-truncate"><?php echo $r->user_name; ?></strong>
                            </div>

                            <!-- Department Badge -->
                            <div class="mb5">
                                <span class="badge bg-secondary"><?php echo $r->department_name; ?></span>
                            </div>

                            <!-- Date -->
                            <div class="text-off font-12 mb5">
                                <i data-feather="calendar" class="icon-12 mr5"></i>
                                <?php echo format_to_date($r->report_date, false); ?>
                            </div>

                            <!-- Summary snippet -->
                            <?php if ($r->summary): ?>
                            <div class="font-12 text-muted mb5" style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;">
                                <?php echo htmlspecialchars($r->summary); ?>
                            </div>
                            <?php endif; ?>

                            <!-- Footer Actions -->
                            <div class="b-t mt10 pt10 d-flex justify-content-between align-items-center">
                                <span class="badge <?php echo $badge_class; ?>"><?php echo $status_label; ?></span>
                                <a href="<?php echo get_uri('daily_reporting/view_report/' . $r->id); ?>"
                                   class="btn btn-default btn-xs">
                                    <i data-feather="eye" class="icon-13"></i>
                                </a>
                            </div>

                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    $(".kanban-item-list").each(function () {
        var listId = this.id;
        Sortable.create($("#" + listId)[0], {
            animation: 150,
            group: "dr-kanban-item-list",
            ghostClass: "kanban-sortable-ghost",
            chosenClass: "kanban-sortable-chosen",
            onAdd: function (evt) {
                var itemEl    = evt.item;
                var newStatus = $(itemEl).closest(".kanban-item-list").attr("data-status");
                var oldColEl  = evt.from;
                var reportId  = $(itemEl).data("id");

                appLoader.show();
                var postData = {id: reportId, status: newStatus};
                if (AppHelper && AppHelper.csrfTokenName) {
                    postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;
                }

                $.ajax({
                    url: "<?php echo get_uri('daily_reporting/save_pipeline_status'); ?>",
                    type: "POST",
                    dataType: "json",
                    data: postData,
                    success: function (result) {
                        appLoader.hide();
                        if (result.success) {
                            appAlert.success(result.message, {duration: 3000});

                            // Update badge counts
                            var $fromCount = $(oldColEl).closest("li.kanban-col").find(".kanban-item-count");
                            var $toCount   = $(itemEl).closest("li.kanban-col").find(".kanban-item-count");
                            var fromN = parseInt($fromCount.text()) || 0;
                            var toN   = parseInt($toCount.text()) || 0;
                            if (fromN > 0) $fromCount.text(fromN - 1);
                            $toCount.text(toN + 1);

                            if (typeof feather !== 'undefined') feather.replace();
                        } else {
                            appAlert.error(result.message);
                            $(oldColEl).append(itemEl);
                        }
                    }
                });
            }
        });
    });

    adjustViewHeightWidth && adjustViewHeightWidth();
});
</script>
