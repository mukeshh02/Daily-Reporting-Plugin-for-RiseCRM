<?php
$field_info  = $field_info ?? false;
$departments = $departments ?? [];
?>
<div class="modal-header">
    <h5 class="modal-title">
        <i data-feather="<?php echo $field_info ? 'edit-2' : 'plus-circle'; ?>" class="icon-16 mr10"></i>
        <?php echo $field_info ? app_lang('dr_edit_field') : app_lang('dr_add_field'); ?>
    </h5>
</div>
<div class="modal-body">
    <form id="dr-field-form">
        <?php if ($field_info): ?>
        <input type="hidden" name="id" value="<?php echo $field_info->id; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label class="form-label"><?php echo app_lang('label'); ?> *</label>
            <input type="text" name="label" class="form-control"
                   value="<?php echo $field_info ? htmlspecialchars($field_info->label) : ''; ?>"
                   required placeholder="<?php echo app_lang('dr_field_label_placeholder'); ?>">
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('field_type'); ?></label>
                    <select name="field_type" id="dr_modal_field_type" class="form-control">
                        <?php foreach (['text','number','textarea','select','checkbox','radio','date'] as $t): ?>
                        <option value="<?php echo $t; ?>" <?php 
                           if ($field_info && $field_info->field_type === $t) echo 'selected'; 
                           else if (!$field_info && isset($default_field_type) && $default_field_type === $t) echo 'selected';
                        ?>>
                            <?php echo ucfirst($t); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_department'); ?></label>
                    <?php if (isset($default_dept_id) || $field_info): ?>
                        <?php 
                        $locked_dept_id = $field_info ? $field_info->department_id : $default_dept_id;
                        $dept_name = "Global";
                        foreach ($departments as $d) {
                            if ($d->id == $locked_dept_id) { $dept_name = $d->name; break; }
                        }
                        ?>
                        <input type="hidden" name="department_id" value="<?php echo $locked_dept_id; ?>">
                        <div class="pt5"><strong><?php echo $dept_name; ?></strong></div>
                    <?php else: ?>
                        <select name="department_id" class="form-control">
                            <option value="0"><?php echo '— ' . app_lang('dr_global_field') . ' —'; ?></option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?php echo $d->id; ?>">
                                <?php echo $d->name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-group" id="dr_options_row"
             style="<?php echo ($field_info && in_array($field_info->field_type, ['select','checkbox','radio'])) ? '' : 'display:none;'; ?>">
            <label class="form-label">
                <?php echo app_lang('options'); ?>
                <small class="text-off">(<?php echo app_lang('dr_one_per_line'); ?>)</small>
            </label>
            <textarea name="options" class="form-control" rows="4"
                      placeholder="Option A&#10;Option B&#10;Option C"><?php echo $field_info ? htmlspecialchars($field_info->options ?? '') : ''; ?></textarea>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_sort_order'); ?></label>
                    <input type="number" name="sort" class="form-control"
                           value="<?php echo $field_info ? (int)$field_info->sort : 0; ?>">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('required'); ?></label>
                    <div class="mt5">
                        <?php echo form_checkbox("required", "1", ($field_info && $field_info->required), "id='dr_field_required' class='form-check-input'"); ?>
                        <label class="form-check-label ml5" for="dr_field_required"><?php echo app_lang('required'); ?></label>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><?php echo app_lang('close'); ?></button>
    <button type="button" id="dr-save-field-btn" class="btn btn-primary">
        <i data-feather="save" class="icon-14 mr5"></i><?php echo app_lang('save'); ?>
    </button>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    $('#dr_modal_field_type').on('change', function () {
        var t = $(this).val();
        if (['select', 'checkbox', 'radio'].indexOf(t) !== -1) {
            $('#dr_options_row').show();
        } else {
            $('#dr_options_row').hide();
        }
    });

    $('#dr-save-field-btn').on('click', function () {
        var formData = $('#dr-field-form').serialize();
        if (AppHelper && AppHelper.csrfTokenName) formData += '&' + AppHelper.csrfTokenName + '=' + AppHelper.csrfHash;
        appLoader.show();
        $.ajax({
            url: '<?php echo site_url("daily_reporting/save_field"); ?>',
            type: 'POST', dataType: 'json', data: formData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    $('#ajaxModal').modal('hide');
                    // Reload the current section via AJAX
                    var dept_id = $('[name="department_id"]').val();
                    $.ajax({
                        url: '<?php echo get_uri("daily_reporting/form_builder"); ?>',
                        data: { dept_id: dept_id, ajax_tab: 1 },
                        success: function (tabRes) {
                            $('#dr-builder-section').html(tabRes);
                        }
                    });
                } else {
                    appAlert.error(res.message);
                }
            }
        });
    });
});
</script>
