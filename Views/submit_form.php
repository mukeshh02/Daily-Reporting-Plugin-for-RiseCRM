<?php
$departments = $departments ?? [];
$form_fields = $form_fields ?? [];
$today       = $today ?? date('Y-m-d');
$report_info = $report_info ?? null;
$field_values = $field_values ?? [];
$today_task  = $today_task ?? null;
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <div class="page-title clearfix">
            <h1 class="mt-0 mb-0">
                <i data-feather="edit-3" class="icon-16 mr10"></i>
                <?php echo app_lang('dr_submit_report'); ?>
            </h1>
            <div class="title-button-group">
                <a href="<?php echo get_uri('daily_reporting/dashboard'); ?>" class="btn btn-default">
                    <i data-feather="arrow-left" class="icon-14 mr5"></i><?php echo app_lang('back'); ?>
                </a>
            </div>
        </div>

        <div class="card-body p20">

            <?php if ($today_task && !$report_info): ?>
            <div class="card mb20" style="background:rgba(99,102,241,0.04); border:1px solid rgba(99,102,241,0.2); border-radius: 12px; box-shadow: 0 4px 12px rgba(99,102,241,0.05);">
                <div class="card-body p20">
                    <div class="d-flex align-items-start mb15">
                        <i data-feather="target" class="icon-20 mr10 mt3" style="color:#6366f1; flex-shrink:0;"></i>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb10">
                                <div class="font-11 text-uppercase fw-bold text-indigo" style="letter-spacing:0.8px; opacity:0.85; color: #4f46e5;">
                                    <?php echo app_lang('dr_today_assigned_task'); ?>
                                    <?php if (!empty($today_task->priority)): ?>
                                        <span class="badge ms-2"
                                              style="background:<?php echo $today_task->priority === 'high' ? '#ef4444' : ($today_task->priority === 'low' ? '#10b981' : '#f59e0b'); ?>; color:#fff; font-size: 9px; padding: 3px 6px;">
                                            <?php echo strtoupper($today_task->priority); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="font-12 text-muted" id="dr-overall-status-badge" style="padding: 2px 8px; border-radius: 12px; background: rgba(99,102,241,0.1); color: #6366f1; font-weight: 600; text-transform: uppercase;">
                                    <?php echo app_lang('dr_status_' . $today_task->status); ?>
                                </span>
                            </div>
                            
                            <!-- Hidden input for overall status -->
                            <input type="hidden" id="dr-task-status" data-task-id="<?php echo $today_task->id; ?>" value="<?php echo $today_task->status; ?>">

                            <?php
                            $task_lines = array_filter(array_map('trim', explode("\n", $today_task->task_description)));
                            ?>
                            <div id="dr-individual-tasks-container" style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach ($task_lines as $index => $line):
                                    $status = 'assigned';
                                    $priority = 'medium';
                                    $clean_text = $line;
                                    if (preg_match('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/', $line, $matches)) {
                                        $status = $matches[1];
                                        if (!empty($matches[2])) {
                                            $priority = $matches[2];
                                        }
                                        $clean_text = trim($matches[3]);
                                    }
                                    
                                    $is_completed = $status === 'completed';
                                    $checked_attr = $is_completed ? 'checked' : '';
                                    $text_decoration = $is_completed ? 'text-decoration: line-through; opacity: 0.55;' : '';
                                ?>
                                    <div class="dr-individual-task-item d-flex align-items-center justify-content-between p10" 
                                         style="background: rgba(125, 125, 125, 0.05); border: 1px solid rgba(125, 125, 125, 0.15); border-radius: 8px; transition: all 0.2s;"
                                         data-index="<?php echo $index; ?>"
                                         data-text="<?php echo htmlspecialchars($clean_text, ENT_QUOTES); ?>"
                                         data-priority="<?php echo $priority; ?>">
                                        
                                        <div class="d-flex align-items-center flex-grow-1" style="min-width: 0;">
                                            <input type="checkbox" class="dr-task-item-checkbox mr10" style="width:16px; height:16px; cursor:pointer; accent-color:#6366f1; margin-right: 10px;" <?php echo $checked_attr; ?>>
                                            
                                            <!-- Priority badge -->
                                            <?php
                                            $pri_cfg = [
                                                'low' => ['#10b981', 'Low'],
                                                'medium' => ['#f59e0b', 'Medium'],
                                                'high' => ['#ef4444', 'High']
                                            ];
                                            $badge_info = $pri_cfg[$priority] ?? $pri_cfg['medium'];
                                            ?>
                                            <span class="badge mr8" style="background: <?php echo $badge_info[0]; ?>; color: #fff; font-size: 9px; padding: 2px 5px; border-radius: 4px; flex-shrink: 0; user-select: none; margin-right: 8px;">
                                                <?php echo $badge_info[1]; ?>
                                            </span>

                                            <span class="font-14 fw-semibold dr-task-item-text" style="word-break: break-all; <?php echo $text_decoration; ?>">
                                                <?php echo htmlspecialchars($clean_text); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="d-flex align-items-center ms-3" style="flex-shrink: 0;">
                                            <select class="form-control form-control-sm dr-task-item-status" style="width:auto; display:inline-block; border-color: rgba(125,125,125,0.2); font-size: 12px; height: 28px; padding: 2px 8px;">
                                                <?php
                                                $statuses = [
                                                    'assigned'      => app_lang('dr_status_assigned'),
                                                    'in_progress'   => app_lang('dr_status_in_progress'),
                                                    'completed'     => app_lang('dr_status_completed'),
                                                    'carry_forward' => app_lang('dr_status_carry_forward'),
                                                ];
                                                foreach ($statuses as $k => $v):
                                                    $sel = $status === $k ? 'selected' : '';
                                                ?>
                                                    <option value="<?php echo $k; ?>" <?php echo $sel; ?>><?php echo $v; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <form id="dr-submit-form">
                <?php if ($report_info): ?>
                    <input type="hidden" name="id" value="<?php echo $report_info->id; ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"><?php echo app_lang('dr_report_date'); ?> *</label>
                            <input type="date" name="report_date" class="form-control"
                                   value="<?php echo $report_info ? $report_info->report_date : $today; ?>" 
                                   max="<?php echo $today; ?>" 
                                   <?php echo $report_info && !$is_admin ? 'readonly' : ''; ?> required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"><?php echo app_lang('dr_department'); ?> *</label>
                            <select name="department_id" id="dr_dept_select" class="form-control" required>
                                <option value=""><?php echo '— ' . app_lang('dr_select_department') . ' —'; ?></option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo $d->id; ?>" <?php echo ($report_info && $report_info->department_id == $d->id) ? 'selected' : ''; ?>><?php echo $d->name; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_summary'); ?></label>
                    <textarea name="summary" class="form-control" rows="4"
                              placeholder="<?php echo app_lang('dr_summary_placeholder'); ?>"><?php echo $report_info ? $report_info->summary : ''; ?></textarea>
                </div>

                <div id="dr-dynamic-fields"></div>

                <div class="form-group mt15">
                    <button type="submit" class="btn btn-primary">
                        <i data-feather="send" class="icon-14 mr5"></i><?php echo app_lang('dr_submit_report'); ?>
                    </button>
                    <a href="<?php echo get_uri('daily_reporting/dashboard'); ?>"
                       class="btn btn-default ml10"><?php echo app_lang('cancel'); ?></a>
                </div>

            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    // Load dynamic fields when dept changes
    $('#dr_dept_select').on('change', function () {
        var deptId = $(this).val();
        if (!deptId) { $('#dr-dynamic-fields').html(''); return; }

        var reportId = '<?php echo $report_info ? $report_info->id : 0; ?>';
        var postData = {department_id: deptId, report_id: reportId};
        if (AppHelper && AppHelper.csrfTokenName) postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;

        $.ajax({
            url: '<?php echo site_url("daily_reporting/get_fields_for_dept"); ?>',
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                if (!res.success || !res.fields.length) { $('#dr-dynamic-fields').html(''); return; }

                var widthMap = { 'full':'col-md-12', 'half':'col-md-6', 'third':'col-md-4', 'quarter':'col-md-3' };

                // Group fields into rows: accumulate until a 'full' field closes the row
                var html = '<hr><h6 class="font-13 fw-bold mt10 mb10"><?php echo app_lang("dr_dept_fields"); ?></h6>';
                html += '<div class="row">';

                $.each(res.fields, function (i, f) {
                    var colClass = widthMap[f.column_width] || 'col-md-12';
                    var req     = f.required == 1 ? 'required' : '';
                    var val     = (f.current_value !== undefined && f.current_value !== null && f.current_value !== '') 
                                    ? f.current_value : (f.default_value || '');
                    var condId  = f.condition_field_id || 0;
                    var condVal = f.condition_value || '';
                    var ph      = f.placeholder ? 'placeholder="' + f.placeholder + '"' : '';

                    html += '<div class="' + colClass + ' dr-conditional-field" data-id="' + f.id + '" data-cond-id="' + condId + '" data-cond-val="' + condVal + '" data-required="' + (f.required == 1 ? '1' : '0') + '">';
                    html += '<div class="form-group">';
                    
                    if (f.field_type !== 'heading' && f.field_type !== 'paragraph') {
                        html += '<label class="form-label">' + f.label + (f.required == 1 ? ' <span class="text-danger">*</span>' : '') + '</label>';
                    }

                    if (f.field_type === 'heading') {
                        html += '<h5 class="fw-bold mt10 mb5" style="border-bottom:1px solid rgba(0,0,0,0.05); padding-bottom:5px;">' + f.label + '</h5>';
                    } else if (f.field_type === 'paragraph') {
                        html += '<div class="text-off" style="font-size:13px; line-height:1.5;">' + f.label + '</div>';
                    } else if (f.field_type === 'textarea') {
                        html += '<textarea name="field_' + f.id + '" class="form-control" rows="3" ' + req + ' ' + ph + '>' + val + '</textarea>';
                    } else if ((f.field_type === 'select' || f.field_type === 'multiselect') && f.options) {
                        var isMulti = (f.field_type === 'multiselect');
                        var name = isMulti ? 'field_' + f.id + '[]' : 'field_' + f.id;
                        html += '<select name="' + name + '" class="form-control" ' + req + ' ' + (isMulti ? 'multiple' : '') + '>';
                        if (!isMulti) html += '<option value="">— <?php echo app_lang("select"); ?> —</option>';
                        
                        var sel_vals = val ? (Array.isArray(val) ? val : String(val).split(',')) : [];
                        $.each(f.options.split('\n'), function (j, opt) {
                            opt = $.trim(opt);
                            if (opt) {
                                var sel = ($.inArray(opt, sel_vals) !== -1) ? 'selected' : '';
                                html += '<option value="' + opt + '" ' + sel + '>' + opt + '</option>';
                            }
                        });
                        html += '</select>';
                    } else if (f.field_type === 'checkbox' || f.field_type === 'radio') {
                        var opts = f.options ? f.options.split('\n') : [];
                        var sel_vals = val ? (Array.isArray(val) ? val : String(val).split(',')) : [];
                        $.each(opts, function (j, opt) {
                            opt = $.trim(opt);
                            if (!opt) return;
                            var inputName = f.field_type === 'checkbox' ? 'field_' + f.id + '[]' : 'field_' + f.id;
                            var checked = ($.inArray(opt, sel_vals) !== -1) ? 'checked' : '';
                            html += '<div class="form-check">';
                            html += '<input type="' + f.field_type + '" name="' + inputName + '" value="' + opt + '" class="form-check-input" id="fld_' + f.id + '_' + j + '" ' + checked + '>';
                            html += '<label class="form-check-label" for="fld_' + f.id + '_' + j + '">' + opt + '</label>';
                            html += '</div>';
                        });
                    } else {
                        html += '<input type="' + f.field_type + '" name="field_' + f.id + '" value="' + val + '" class="form-control" ' + req + ' ' + ph + '>';
                    }

                    if (f.help_text) {
                        html += '<p class="text-off mt5 mb0" style="font-size:11px;">' + f.help_text + '</p>';
                    }

                    html += '</div>'; // .form-group
                    html += '</div>'; // .col
                });

                html += '</div>'; // .row

                $('#dr-dynamic-fields').html(html);
                if (typeof feather !== 'undefined') feather.replace();
                checkConditions(); // Run immediately 
            }
        });
    });

    // Conditional logic runner
    $(document).on('change', '[name^="field_"]', function() {
        checkConditions();
    });

    function checkConditions() {
        $('.dr-conditional-field').each(function() {
            var $field = $(this);
            var condId = $field.data('cond-id');
            var condVal = $field.data('cond-val');
            var isRequired = $field.data('required') == "1";

            if (!condId || condId == "0") { 
                $field.show(); 
                return; 
            }

            var triggered = false;
            // Handle both scalar and array names (checkboxes)
            var $triggers = $('[name="field_' + condId + '"], [name="field_' + condId + '[]"]');
            
            $triggers.each(function() {
                var $t = $(this);
                if ($t.is(':checkbox') || $t.is(':radio')) {
                    if ($t.is(':checked') && $t.val() == condVal) triggered = true;
                } else {
                    if ($t.val() == condVal) triggered = true;
                }
            });

            if (triggered) {
                $field.show();
                if (isRequired) $field.find('input, select, textarea').attr('required', 'required');
            } else {
                $field.hide();
                $field.find('input, select, textarea').removeAttr('required');
            }
        });
    }

    // Auto-trigger change to load fields if editing
    <?php if ($report_info): ?>
        $('#dr_dept_select').trigger('change');
    <?php endif; ?>

    // Helper to calculate overall status based on individual tasks
    function calculateOverallStatus(statuses) {
        if (statuses.length === 0) return 'assigned';
        
        var allCompleted = true;
        var allCarry = true;
        var anyInProgress = false;
        var anyCompleted = false;
        var anyCarry = false;
        
        $.each(statuses, function(i, s) {
            if (s !== 'completed') allCompleted = false;
            if (s !== 'carry_forward') allCarry = false;
            if (s === 'in_progress') anyInProgress = true;
            if (s === 'completed') anyCompleted = true;
            if (s === 'carry_forward') anyCarry = true;
        });
        
        if (allCompleted) return 'completed';
        if (allCarry) return 'carry_forward';
        if (anyInProgress) return 'in_progress';
        if (anyCompleted || anyCarry) return 'in_progress'; // mixed progress
        return 'assigned';
    }

    // Map status key to display language label
    var statusLabels = {
        'assigned': <?php echo json_encode(app_lang('dr_status_assigned')); ?>,
        'in_progress': <?php echo json_encode(app_lang('dr_status_in_progress')); ?>,
        'completed': <?php echo json_encode(app_lang('dr_status_completed')); ?>,
        'carry_forward': <?php echo json_encode(app_lang('dr_status_carry_forward')); ?>
    };

    function syncTasksAndSubmit() {
        var taskId = $('#dr-task-status').data('task-id');
        if (!taskId) return;
        
        var serializedLines = [];
        var statuses = [];
        
        $('.dr-individual-task-item').each(function() {
            var text = $(this).data('text');
            var status = $(this).find('.dr-task-item-status').val();
            var priority = $(this).data('priority') || 'medium';
            statuses.push(status);
            serializedLines.push('[' + status + '][' + priority + '] ' + text);
        });
        
        var overallStatus = calculateOverallStatus(statuses);
        var taskDescSerialized = serializedLines.join('\n');
        
        // Update overall status badge and hidden input
        $('#dr-task-status').val(overallStatus);
        $('#dr-overall-status-badge').text(statusLabels[overallStatus] || overallStatus);
        
        var postData = {
            task_id: taskId,
            status: overallStatus,
            task_description: taskDescSerialized
        };
        if (AppHelper && AppHelper.csrfTokenName) postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;
        
        $.ajax({
            url: '<?php echo site_url("daily_reporting/update_task_status"); ?>',
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                if (res.success) {
                    appAlert.success(res.message, { duration: 1500 });
                }
            }
        });
    }

    // Checkbox toggle changes status to completed or assigned
    $(document).on('change', '.dr-task-item-checkbox', function () {
        var $item = $(this).closest('.dr-individual-task-item');
        var $select = $item.find('.dr-task-item-status');
        var $text = $item.find('.dr-task-item-text');
        
        if ($(this).is(':checked')) {
            $select.val('completed');
            $text.css({ 'text-decoration': 'line-through', 'opacity': '0.55' });
        } else {
            $select.val('assigned');
            $text.css({ 'text-decoration': 'none', 'opacity': '1' });
        }
        syncTasksAndSubmit();
    });

    // Dropdown change updates checkbox state
    $(document).on('change', '.dr-task-item-status', function () {
        var $item = $(this).closest('.dr-individual-task-item');
        var $checkbox = $item.find('.dr-task-item-checkbox');
        var $text = $item.find('.dr-task-item-text');
        var status = $(this).val();
        
        if (status === 'completed') {
            $checkbox.prop('checked', true);
            $text.css({ 'text-decoration': 'line-through', 'opacity': '0.55' });
        } else {
            $checkbox.prop('checked', false);
            $text.css({ 'text-decoration': 'none', 'opacity': '1' });
        }
        syncTasksAndSubmit();
    });

    // Submit
    $('#dr-submit-form').on('submit', function (e) {
        e.preventDefault();
        appLoader.show();
        var formData = $(this).serialize();
        if (AppHelper && AppHelper.csrfTokenName) formData += '&' + AppHelper.csrfTokenName + '=' + AppHelper.csrfHash;

        $.ajax({
            url: '<?php echo site_url("daily_reporting/save_report"); ?>',
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    setTimeout(function () {
                        window.location.href = '<?php echo get_uri("daily_reporting/dashboard"); ?>';
                    }, 1200);
                } else {
                    appAlert.error(res.message);
                }
            }
        });
    });
});
</script>
