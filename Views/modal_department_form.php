<?php $dept_info = $dept_info ?? false; ?>

<div class="modal-header">
    <h5 class="modal-title">
        <i data-feather="briefcase" class="icon-16 mr10"></i>
        <?php echo $dept_info ? app_lang('dr_edit_department') : app_lang('dr_add_department'); ?>
    </h5>
</div>
<div class="modal-body">
    <form id="dr-dept-form">
        <?php if ($dept_info): ?>
        <input type="hidden" name="id" value="<?php echo $dept_info->id; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label class="form-label"><?php echo app_lang('dr_department'); ?> *</label>
            <input type="text" name="name" class="form-control"
                   value="<?php echo $dept_info ? htmlspecialchars($dept_info->name) : ''; ?>"
                   required placeholder="<?php echo app_lang('dr_dept_name_placeholder'); ?>">
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_color'); ?></label>
                    <input type="color" name="color" class="form-control"
                           style="height:38px;padding:3px 5px;"
                           value="<?php echo $dept_info ? $dept_info->color : '#6366f1'; ?>">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_sort_order'); ?></label>
                    <input type="number" name="sort" class="form-control"
                           value="<?php echo $dept_info ? (int)$dept_info->sort : 0; ?>">
                </div>
            </div>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><?php echo app_lang('close'); ?></button>
    <button type="button" id="dr-save-dept-btn" class="btn btn-primary">
        <i data-feather="save" class="icon-14 mr5"></i><?php echo app_lang('save'); ?>
    </button>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    $('#dr-save-dept-btn').on('click', function () {
        var formData = $('#dr-dept-form').serialize();
        if (AppHelper && AppHelper.csrfTokenName) formData += '&' + AppHelper.csrfTokenName + '=' + AppHelper.csrfHash;
        appLoader.show();
        $.ajax({
            url: '<?php echo site_url("daily_reporting/save_department"); ?>',
            type: 'POST', dataType: 'json', data: formData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    $('#ajaxModal').modal('hide');
                    location.reload();
                } else {
                    appAlert.error(res.message);
                }
            }
        });
    });
});
</script>
