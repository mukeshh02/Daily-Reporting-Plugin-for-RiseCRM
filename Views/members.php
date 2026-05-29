<?php
$can_manage_members = $can_manage_members ?? false;
?>
<div class="card border-top-0 rounded-top-0">
    <div class="p15 pb0 d-flex justify-content-between align-items-center">
        <h4 class="m0"><?php echo app_lang("dr_tab_members"); ?></h4>
        <?php if ($can_manage_members): ?>
        <div>
            <?php echo modal_anchor(get_uri("daily_reporting/member_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('dr_add_member'), array("class" => "btn btn-default", "title" => app_lang('dr_add_member'))); ?>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="p15 pt10">
        <div class="alert alert-info">
            <i data-feather="info" class="icon-16 mr5"></i>
            <?php echo app_lang("dr_reporting_authorized_only"); ?>
        </div>
    </div>

    <div class="table-responsive p15 pt0">
        <table id="dr-members-table" class="display no-title" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    $("#dr-members-table").appTable({
        source: '<?php echo_uri("daily_reporting/members_list_data") ?>',
        order: [[1, "asc"]],
        columns: [
            {title: "<?php echo app_lang('id'); ?>", class: "w50"},
            {title: "<?php echo app_lang('member'); ?>"},
            {title: "<?php echo app_lang('job_title'); ?>"},
            {title: '<i data-feather="menu" class="icon-16"></i>', class: "text-center w50", orderable: false}
        ],
        onInitComplete: function() {
            if (typeof feather !== 'undefined') feather.replace();
        }
    });
});
</script>
