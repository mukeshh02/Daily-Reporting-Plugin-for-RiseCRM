<?php
$tab               = $tab ?? 'dashboard';
$is_admin_or_hod   = $is_admin_or_hod ?? false;
$is_admin          = $is_admin ?? false;
$departments       = $departments ?? [];
$pipeline_statuses = $pipeline_statuses ?? [];
$stats             = $stats ?? null;
$filter_dept       = $filter_dept ?? '';
$filter_user       = $filter_user ?? '';
$filter_date_from  = $filter_date_from ?? date('Y-m-01');
$filter_date_to    = $filter_date_to ?? date('Y-m-d');
$team_members      = $team_members ?? [];
?>
<div id="page-content" class="page-wrapper clearfix all-tasks-view">

    <!-- Tab Navigation -->
    <ul id="dr-tabs" data-bs-toggle="ajax-tab" class="nav nav-tabs title" role="tablist">
        <li class="title-tab">
            <h4 class="pl15 pt10 pr15">
                <i data-feather="clipboard" class="icon-16 mr5"></i>
                <?php echo app_lang('daily_reporting'); ?>
            </h4>
        </li>

        <li class="nav-item">
            <a class="nav-link <?php echo ($tab === 'dashboard') ? 'active' : ''; ?>"
               data-bs-target="#dr-list-section"
               href="<?php echo get_uri('daily_reporting/dashboard?ajax_tab=1'); ?>">
               <?php echo app_lang('dr_tab_reports'); ?>
            </a>
        </li>

        <?php if ($can_view_dashboard): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo ($tab === 'pending') ? 'active' : ''; ?>"
               data-bs-target="#dr-pending-section"
               href="<?php echo get_uri('daily_reporting/dashboard?ajax_tab=1&section=pending'); ?>">
               <?php echo app_lang('dr_tab_pending_reports'); ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can_manage_forms): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo ($tab === 'form_builder') ? 'active' : ''; ?>"
               data-bs-target="#dr-builder-section"
               href="<?php echo get_uri('daily_reporting/form_builder?ajax_tab=1'); ?>">
               <?php echo app_lang('dr_tab_form_builder'); ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($tab === 'departments') ? 'active' : ''; ?>"
               data-bs-target="#dr-depts-section"
               href="<?php echo get_uri('daily_reporting/departments?ajax_tab=1'); ?>">
               <?php echo app_lang('dr_tab_departments'); ?>
            </a>
        </li>
        <?php endif; ?>
        
        <div class="tab-title clearfix no-border">
            <div class="title-button-group">
                <?php if ($is_admin || $is_reporting_member) { ?>
                    <a href="<?php echo get_uri('daily_reporting/submit'); ?>" class="btn btn-default">
                        <i data-feather="plus" class="icon-14 mr5"></i><?php echo app_lang('dr_submit_report'); ?>
                    </a>
                <?php } ?>
            </div>
        </div>
    </ul>

    <div class="tab-content">
        <div role="tabpanel" class="tab-pane fade show active" id="dr-list-section"></div>
        <div role="tabpanel" class="tab-pane fade" id="dr-pending-section"></div>
        <div role="tabpanel" class="tab-pane fade" id="dr-builder-section"></div>
        <div role="tabpanel" class="tab-pane fade" id="dr-depts-section"></div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    setTimeout(function () {
        var tab = "<?php echo $tab; ?>";
        if (tab === 'form_builder') {
            $("[data-bs-target='#dr-builder-section']").trigger('click');
        } else if (tab === 'departments') {
            $("[data-bs-target='#dr-depts-section']").trigger('click');
        } else if (tab === 'pending') {
            $("[data-bs-target='#dr-pending-section']").trigger('click');
        } else if (tab === 'members') {
            $("[data-bs-target='#dr-members-section']").trigger('click');
        } else {
            $("[data-bs-target='#dr-list-section']").trigger('click');
        }
    }, 150);

    $('#dr-tabs a').on('show.bs.tab', function (e) {
        var button = "";
        <?php if ($is_admin || $is_reporting_member) { ?>
            button = '<a href="<?php echo get_uri("daily_reporting/submit"); ?>" class="btn btn-default">' +
                     '<i data-feather="plus" class="icon-14 mr5"></i><?php echo app_lang("dr_submit_report"); ?>' +
                     '</a>';
        <?php } ?>
        $(".title-button-group").html(button);
        if (typeof feather !== 'undefined') feather.replace();
    });
});
</script>
