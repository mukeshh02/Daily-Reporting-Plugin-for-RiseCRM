<?php
$user_info   = $user_info ?? null;
$report      = $report ?? null;
$fields      = $fields ?? [];
$values      = $values ?? [];
$task        = $task ?? null;
$carry       = $carry ?? null;
$today       = $today ?? date('Y-m-d');
$yesterday   = $yesterday ?? date('Y-m-d', strtotime('-1 day'));
$departments = $departments ?? [];

if (!$user_info) return;

/**
 * Decide visual tone for KPI based on field type.
 */
function dr_kpi_tone($field, $value) {
    $type = $field->field_type ?? 'text';
    if (in_array($type, ['text', 'textarea', 'select', 'multiselect', 'checkbox', 'radio', 'date'])) {
        return 'text';
    }
    return '';
}

/**
 * Format value for display in KPI card.
 */
function dr_kpi_format($value) {
    if ($value === null || $value === '') return '—';
    if (is_numeric($value) && strlen((string)$value) >= 4 && strpos((string)$value, '.') === false) {
        // Indian-style comma formatting for large numbers
        return number_format((float)$value);
    }
    return htmlspecialchars($value);
}
?>

<div class="p20" id="dr-briefing-content" data-user-id="<?php echo $user_info->id; ?>">

    <!-- USER HEADER -->
    <div class="d-flex align-items-center mb20" style="padding-bottom:14px; border-bottom:1px solid rgba(125,125,125,0.12);">
        <span class="avatar avatar-md mr15">
            <img src="<?php echo get_avatar($user_info->image); ?>" alt="">
        </span>
        <div class="flex-grow-1">
            <h4 class="mb0"><?php echo htmlspecialchars($user_info->first_name . ' ' . $user_info->last_name); ?></h4>
            <div class="text-off font-13"><?php echo htmlspecialchars($user_info->job_title ?: '—'); ?></div>
        </div>
        <?php if ($task): ?>
            <span class="badge" style="background:#10b981; color:#fff; padding:6px 12px; font-size:11px;">
                <i data-feather="check" class="icon-12 mr3"></i>
                <?php echo app_lang('dr_task_assigned'); ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- YESTERDAY'S REPORT -->
    <div class="card mb15">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb0">
                <i data-feather="file-text" class="icon-14 mr5"></i>
                <?php echo app_lang('dr_yesterday_report'); ?>
                <?php if ($report): ?>
                    <span class="text-off font-12 ml5">#<?php echo $report->id; ?> · <?php echo format_to_date($yesterday, false); ?></span>
                <?php endif; ?>
            </h5>
            <?php if ($report): ?>
                <a href="<?php echo get_uri('daily_reporting/view_report/' . $report->id); ?>" target="_blank"
                   class="btn btn-default btn-sm">
                    <i data-feather="external-link" class="icon-12 mr3"></i><?php echo app_lang('view'); ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">

            <?php if (!$report): ?>
                <div class="text-center" style="padding:24px 12px;">
                    <i data-feather="alert-circle" style="width:36px; height:36px; opacity:0.35; color:#ef4444;"></i>
                    <h6 class="mt10 mb0" style="color:#ef4444; font-weight:500;">
                        <?php echo app_lang('dr_no_report_yesterday'); ?>
                    </h6>
                </div>
            <?php else: ?>

                <!-- meta row -->
                <div class="row mb15" style="padding-bottom:12px; border-bottom:1px dashed rgba(125,125,125,0.15);">
                    <div class="col-md-4 col-sm-6 mb5">
                        <div class="text-off font-11 text-uppercase" style="letter-spacing:0.3px;"><?php echo app_lang('dr_department'); ?></div>
                        <div class="fw-bold font-13 mt2">
                            <?php if (!empty($report->department_color)): ?>
                                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:<?php echo $report->department_color; ?>; margin-right:6px; vertical-align:middle;"></span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($report->department_name); ?>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb5">
                        <div class="text-off font-11 text-uppercase" style="letter-spacing:0.3px;"><?php echo app_lang('dr_submitted_at'); ?></div>
                        <div class="fw-bold font-13 mt2"><?php echo format_to_date($report->created_at, true); ?></div>
                    </div>
                </div>

                <?php if (!empty($report->summary)): ?>
                <div class="p15 mb15 font-13 border-start border-primary" style="background: rgba(0, 0, 0, 0.02); border-left-width: 3px !important; border-radius: 4px;">
                    <?php echo nl2br(htmlspecialchars($report->summary)); ?>
                </div>
                <?php endif; ?>

                <!-- Flat two-column layout matching Daily Report Details exactly -->
                <?php if (!empty($fields)): ?>
                <div class="row mt15">
                    <?php foreach ($fields as $f):
                        $val  = isset($values[$f->id]) ? $values[$f->id] : '';
                        $display_val = ($val === '' || $val === null) ? '—' : $val;
                        $col  = ($f->field_type === 'textarea' || $f->field_type === 'paragraph') ? 'col-md-12' : 'col-md-6';
                    ?>
                    <div class="<?php echo $col; ?> mb15">
                        <div class="text-off font-12 mb3"><?php echo htmlspecialchars($f->label); ?></div>
                        <div class="font-14"><?php echo nl2br(htmlspecialchars($display_val)); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-off text-center" style="padding:18px 12px; font-size:12px;">
                    <?php echo app_lang('dr_no_fields_yet'); ?>
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>

    <!-- ASSIGN TODAY'S TASK -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb0">
                <i data-feather="target" class="icon-14 mr5" style="color:#6366f1;"></i>
                <?php echo app_lang('dr_assign_today_task'); ?>
                <span class="text-off font-12 ml5"><?php echo format_to_date($today, false); ?></span>
            </h5>
        </div>
        <div class="card-body">

            <?php
            $carry_tasks = [];
            if ($carry && !empty($carry->task_description)) {
                $raw_carry_lines = array_filter(array_map('trim', explode("\n", $carry->task_description)));
                foreach ($raw_carry_lines as $cl) {
                    $status = 'assigned';
                    $priority = 'medium';
                    $clean_text = $cl;
                    if (preg_match('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/', $cl, $matches)) {
                        $status = $matches[1];
                        if (!empty($matches[2])) {
                            $priority = $matches[2];
                        }
                        $clean_text = trim($matches[3]);
                    }
                    if ($status !== 'completed' && $status !== 'skipped') {
                        $carry_tasks[] = "[$status][$priority] $clean_text";
                    }
                }
            }
            $carry_suggestion = implode("\n", $carry_tasks);
            ?>

            <?php if (!empty($carry_suggestion) && (!$task || empty($task->task_description))): ?>
            <div class="dr-carry-alert">
                <div class="d-flex align-items-start">
                    <i data-feather="repeat" class="icon-14 mr8" style="margin-top:2px; flex-shrink:0; color:#f59e0b;"></i>
                    <div class="flex-grow-1">
                        <strong><?php echo app_lang('dr_carry_forward_available'); ?>
                            <?php echo format_to_date($carry->task_date, false); ?>:</strong>
                        <em class="ml5"><?php 
                            $display_suggestions = array_map(function($line) {
                                return preg_replace('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*/', '', $line);
                            }, $carry_tasks);
                            echo htmlspecialchars(mb_strimwidth(implode(', ', $display_suggestions), 0, 140, '…')); 
                        ?></em>
                    </div>
                    <a href="javascript:void(0);" id="dr-carry-btn" class="ml10 fw-bold" data-text="<?php echo htmlspecialchars($carry_suggestion, ENT_QUOTES); ?>">
                        <?php echo app_lang('dr_carry_forward'); ?> →
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <form id="dr-task-form">
                <input type="hidden" name="id" value="<?php echo $task ? $task->id : ''; ?>">
                <input type="hidden" name="user_id" value="<?php echo $user_info->id; ?>">
                <input type="hidden" name="task_date" value="<?php echo $today; ?>">
                <input type="hidden" name="department_id" value="<?php echo $report ? $report->department_id : 0; ?>">

                <?php
                $assigned_tasks = [];
                if ($task && !empty($task->task_description)) {
                    $raw_lines = array_filter(array_map('trim', explode("\n", $task->task_description)));
                    foreach ($raw_lines as $el) {
                        $status = 'assigned';
                        $priority = 'medium';
                        $clean = $el;
                        if (preg_match('/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/', $el, $matches)) {
                            $status = $matches[1];
                            if (!empty($matches[2])) {
                                $priority = $matches[2];
                            }
                            $clean = trim($matches[3]);
                        }
                        $assigned_tasks[] = [
                            'text' => $clean,
                            'priority' => $priority,
                            'status' => $status
                        ];
                    }
                }
                ?>
                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_task_description'); ?> <span class="text-danger">*</span></label>
                    
                    <!-- Visible Checklist of Tasks -->
                    <div id="dr-tasks-checklist" class="mb10 <?php echo empty($assigned_tasks) ? 'hide' : ''; ?>">
                        <div class="p10" style="border: 1px solid rgba(125, 125, 125, 0.12); border-radius: 6px; background: rgba(0, 0, 0, 0.01);" id="dr-tasks-list-items">
                            <?php foreach ($assigned_tasks as $index => $t_data): 
                                $t_desc = $t_data['text'];
                                $t_pri = $t_data['priority'];
                            ?>
                                <div class="dr-task-item d-flex align-items-center justify-content-between p5 mb5" style="border-bottom: 1px solid rgba(125, 125, 125, 0.08); padding: 8px 0 !important;">
                                    <div class="d-flex align-items-center flex-grow-1" style="min-width: 0;">
                                        <span class="checkbox-blank mr10" style="width: 16px; height: 16px; border: 2px solid rgba(125, 125, 125, 0.35); border-radius: 4px; display: inline-block; margin-right: 10px; flex-shrink: 0;"></span>
                                        <span class="font-13 fw-semibold text-truncate dr-task-text text-primary mr10" style="margin-right: 10px;"><?php echo htmlspecialchars($t_desc); ?></span>
                                        
                                        <!-- Interactive Priority Badge -->
                                        <?php
                                        $badge_colors = [
                                            'low' => ['#10b981', 'Low'],
                                            'medium' => ['#f59e0b', 'Medium'],
                                            'high' => ['#ef4444', 'High']
                                        ];
                                        $badge_cfg = $badge_colors[$t_pri] ?? $badge_colors['medium'];
                                        ?>
                                        <span class="badge dr-task-pri-badge" style="background: <?php echo $badge_cfg[0]; ?>; color: #fff; font-size: 11px; padding: 3px 8px; border-radius: 4px; cursor: pointer; user-select: none;" data-index="<?php echo $index; ?>" data-priority="<?php echo $t_pri; ?>">
                                            <?php echo $badge_cfg[1]; ?>
                                        </span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link p0 text-danger dr-delete-task-btn" style="box-shadow: none; line-height: 1;" data-index="<?php echo $index; ?>">
                                        <i data-feather="trash-2" style="width: 14px; height: 14px;"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Single Task input -->
                    <div class="form-group mb5">
                        <div class="mt5 p0">
                            <input type="text" id="dr-task-input" class="form-control" placeholder="<?php echo app_lang('create_a_sub_task'); ?>" autocomplete="off" />
                        </div>
                    </div>
                    <div id="dr-task-options-panel" class="mt10 mb15 p0 hide">
                        <button type="button" id="dr-create-task-btn" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('create'); ?></button>
                        <button id="dr-task-options-panel-close" type="button" class="btn btn-default ms-2"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('cancel'); ?></button>
                    </div>

                    <!-- Hidden actual textarea for submission -->
                    <textarea name="task_description" id="dr-task-desc" class="form-control hide"><?php echo $task ? htmlspecialchars($task->task_description) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label"><?php echo app_lang('dr_priority'); ?></label>
                    <div class="d-flex" style="gap:8px;">
                        <?php
                        $cur_pri = $task ? $task->priority : 'medium';
                        $pris = [
                            'low'    => ['Low',    '#22c55e'],
                            'medium' => ['Medium', '#f59e0b'],
                            'high'   => ['High',   '#ef4444'],
                        ];
                        $btn_classes = [
                            'low' => $cur_pri === 'low' ? 'btn-success text-white' : 'btn-outline-success',
                            'medium' => $cur_pri === 'medium' ? 'btn-warning text-white' : 'btn-outline-warning',
                            'high' => $cur_pri === 'high' ? 'btn-danger text-white' : 'btn-outline-danger',
                        ];
                        foreach ($pris as $key => $cfg):
                            $active = $cur_pri === $key;
                            $class = $btn_classes[$key] ?? 'btn-outline-warning';
                        ?>
                        <button type="button"
                                class="btn btn-sm dr-priority-btn <?php echo $class; ?>"
                                data-priority="<?php echo $key; ?>"
                                data-color="<?php echo $cfg[1]; ?>"
                                style="padding:5px 14px; font-size:12px; font-weight:500; border-radius:5px;">
                            <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:<?php echo $cfg[1]; ?>; margin-right:6px; vertical-align:middle;"></span>
                            <?php echo $cfg[0]; ?>
                        </button>
                        <?php endforeach; ?>
                        <input type="hidden" name="priority" id="dr-priority-input" value="<?php echo $cur_pri; ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt15" style="padding-top:14px; border-top:1px solid rgba(125,125,125,0.12);">
                    <button type="button" id="dr-skip-btn" class="btn btn-default">
                        <i data-feather="skip-forward" class="icon-12 mr3"></i><?php echo app_lang('dr_skip_user'); ?>
                    </button>
                    <div>
                        <button type="submit" class="btn btn-default">
                            <i data-feather="save" class="icon-14 mr5"></i><?php echo app_lang('dr_save_task'); ?>
                        </button>
                        <button type="button" id="dr-save-next-btn" class="btn btn-primary ms-2">
                            <?php echo app_lang('dr_save_and_next'); ?>
                            <i data-feather="arrow-right" class="icon-14 ml3"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
$(function () {
    if (typeof feather !== 'undefined') feather.replace();

    var DR_LANG = {
        required:       <?php echo json_encode(app_lang("dr_task_description") . " " . app_lang("is_required")); ?>,
        all_briefed:    <?php echo json_encode(app_lang("dr_all_briefed")); ?>,
        confirm_skip:   <?php echo json_encode(app_lang("dr_confirm_skip")); ?>,
        error_occurred: <?php echo json_encode(app_lang("error_occurred")); ?>
    };

    // Priority pills
    $('.dr-priority-btn').on('click', function () {
        $('.dr-priority-btn').each(function () {
            var pri = $(this).data('priority');
            $(this).removeClass('btn-success btn-warning btn-danger text-white');
            if (pri === 'low') {
                $(this).addClass('btn-outline-success');
            } else if (pri === 'medium') {
                $(this).addClass('btn-outline-warning');
            } else if (pri === 'high') {
                $(this).addClass('btn-outline-danger');
            }
        });
        
        var selectedPri = $(this).data('priority');
        $(this).removeClass('btn-outline-success btn-outline-warning btn-outline-danger');
        if (selectedPri === 'low') {
            $(this).addClass('btn-success text-white');
        } else if (selectedPri === 'medium') {
            $(this).addClass('btn-warning text-white');
        } else if (selectedPri === 'high') {
            $(this).addClass('btn-danger text-white');
        }
        
        $('#dr-priority-input').val(selectedPri);
    });

    // Initialize tasks array from existing description
    var tasks = [];
    var rawDesc = $('#dr-task-desc').val() || '';
    if ($.trim(rawDesc)) {
        var rawLines = rawDesc.split('\n').map(function(t) { return $.trim(t); }).filter(Boolean);
        $.each(rawLines, function(i, line) {
            var status = 'assigned';
            var priority = 'medium';
            var clean = line;
            var matches = line.match(/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/);
            if (matches) {
                status = matches[1];
                if (matches[2]) {
                    priority = matches[2];
                }
                clean = $.trim(matches[3]);
            }
            tasks.push({
                text: clean,
                status: status,
                priority: priority
            });
        });
    }

    function renderTaskList() {
        var $list = $('#dr-tasks-list-items');
        $list.empty();
        
        if (tasks.length === 0) {
            $('#dr-tasks-checklist').addClass('hide');
            $('#dr-task-desc').val('');
            return;
        }

        $('#dr-tasks-checklist').removeClass('hide');
        
        var badgeClasses = {
            'low': 'bg-success',
            'medium': 'bg-warning',
            'high': 'bg-danger'
        };
        var badgeLabels = {
            'low': 'Low',
            'medium': 'Medium',
            'high': 'High'
        };
        
        $.each(tasks, function (index, item) {
            var text = item.text;
            var priority = item.priority || 'medium';
            var badgeClass = badgeClasses[priority] || badgeClasses['medium'];
            var badgeLabel = badgeLabels[priority] || badgeLabels['medium'];
            
            var itemHtml = 
                '<div class="dr-task-item d-flex align-items-center justify-content-between p5 mb5" style="border-bottom: 1px solid rgba(125, 125, 125, 0.08); padding: 8px 0 !important;">' +
                    '<div class="d-flex align-items-center flex-grow-1" style="min-width: 0;">' +
                        '<span class="checkbox-blank mr10" style="width: 16px; height: 16px; border: 2px solid rgba(125, 125, 125, 0.35); border-radius: 4px; display: inline-block; margin-right: 10px; flex-shrink: 0;"></span>' +
                        '<span class="font-13 fw-semibold text-truncate dr-task-text text-primary mr10" style="margin-right: 10px;">' + $.spanSanitize(text) + '</span>' +
                        '<span class="badge dr-task-pri-badge ' + badgeClass + '" style="font-size: 11px; padding: 3px 8px; border-radius: 4px; cursor: pointer; user-select: none;" data-index="' + index + '" data-priority="' + priority + '">' +
                            badgeLabel +
                        '</span>' +
                    '</div>' +
                    '<button type="button" class="btn btn-sm btn-link p0 text-danger dr-delete-task-btn" style="box-shadow: none; line-height: 1;" data-index="' + index + '">' +
                        '<i data-feather="trash-2" style="width: 14px; height: 14px;"></i>' +
                    '</button>' +
                '</div>';
            $list.append(itemHtml);
        });

        var serializedLines = [];
        $.each(tasks, function(i, item) {
            serializedLines.push('[' + item.status + '][' + item.priority + '] ' + item.text);
        });
        $('#dr-task-desc').val(serializedLines.join('\n'));
        if (typeof feather !== 'undefined') feather.replace();
    }

    // Support escaping HTML helper
    $.spanSanitize = function(input) {
        return $('<span>').text(input).html();
    };

    function addNewTask() {
        var val = $.trim($('#dr-task-input').val());
        if (!val) return;
        var defaultPriority = $('#dr-priority-input').val() || 'medium';
        tasks.push({
            text: val,
            status: 'assigned',
            priority: defaultPriority
        });
        renderTaskList();
        $('#dr-task-input').val('').focus();
        submitTask(false);
    }

    // Carry forward
    $('#dr-carry-btn').on('click', function () {
        var text = $(this).data('text') || '';
        if ($.trim(text)) {
            var newLines = text.split('\n').map(function(t) { return $.trim(t); }).filter(Boolean);
            $.each(newLines, function(i, line) {
                var status = 'assigned';
                var priority = 'medium';
                var clean = line;
                var matches = line.match(/^\[(assigned|in_progress|completed|carry_forward|skipped)\](?:\[(low|medium|high)\])?\s*(.*)$/);
                if (matches) {
                    status = matches[1];
                    if (matches[2]) {
                        priority = matches[2];
                    }
                    clean = $.trim(matches[3]);
                }
                
                var exists = false;
                $.each(tasks, function(idx, item) {
                    if (item.text === clean) {
                        exists = true;
                        return false;
                    }
                });
                
                if (!exists) {
                    tasks.push({
                        text: clean,
                        status: status,
                        priority: priority
                    });
                }
            });
            renderTaskList();
        }
        $('#dr-task-input').trigger('focus');
        $(this).closest('.dr-carry-alert').fadeOut(200);
    });

    // Show save & cancel button when the checklist-add-item-form is focused
    $("#dr-task-input").focus(function() {
        $("#dr-task-options-panel").removeClass("hide");
    });

    $("#dr-task-options-panel-close").click(function() {
        $("#dr-task-options-panel").addClass("hide");
        $("#dr-task-input").val("");
    });

    function submitTask(goNext, isDeletion) {
        var $form = $('#dr-task-form');
        var descVal = $.trim($('#dr-task-desc').val());
        // Remove empty check validation to allow saving empty task description (deletes the task)
        var formData = $form.serialize();
        if (AppHelper && AppHelper.csrfTokenName) formData += '&' + AppHelper.csrfTokenName + '=' + AppHelper.csrfHash;

        appLoader.show();
        $.ajax({
            url: <?php echo json_encode(site_url("daily_reporting/save_task")); ?>,
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    if (res.id !== undefined) $form.find('input[name="id"]').val(res.id ? res.id : '');

                    var userId = $('#dr-briefing-content').data('user-id');
                    $(document).trigger('dr:task-saved', [{ user_id: userId, deleted: res.deleted ? true : false }]);

                    if (goNext) {
                        var $next = $('.dr-briefing-emp.active').nextAll('.dr-briefing-emp:visible').first();
                        if ($next.length) $next.trigger('click');
                        else appAlert.info(DR_LANG.all_briefed);
                    }
                } else {
                    appAlert.error(res.message);
                }
            },
            error: function () {
                appLoader.hide();
                appAlert.error(DR_LANG.error_occurred);
            }
        });
    }

    $('#dr-task-form').on('submit', function (e) {
        e.preventDefault();
        submitTask(false);
    });

    $('#dr-save-next-btn').on('click', function () {
        submitTask(true);
    });

    // Enter = Add Task, Ctrl/Cmd+Enter = Save & Next
    $('#dr-task-input').on('keydown', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            if (e.ctrlKey || e.metaKey) {
                var val = $.trim($('#dr-task-input').val());
                if (val) {
                    var defaultPriority = $('#dr-priority-input').val() || 'medium';
                    tasks.push({
                        text: val,
                        status: 'assigned',
                        priority: defaultPriority
                    });
                    renderTaskList();
                    $('#dr-task-input').val('');
                }
                submitTask(true);
            } else {
                addNewTask();
            }
        }
    });

    $('#dr-create-task-btn').on('click', function () {
        addNewTask();
    });

    // Delete task
    $(document).on('click', '.dr-delete-task-btn', function (e) {
        e.preventDefault();
        var index = $(this).data('index');
        if (index !== undefined) {
            tasks.splice(index, 1);
            renderTaskList();
            submitTask(false, true); // Pass true for isDeletion
        }
    });

    // Toggle priority badge
    $(document).on('click', '.dr-task-pri-badge', function(e) {
        e.preventDefault();
        var index = $(this).data('index');
        if (index === undefined) return;
        
        var currentPriority = $(this).data('priority') || 'medium';
        var nextPriority = 'medium';
        if (currentPriority === 'low') {
            nextPriority = 'medium';
        } else if (currentPriority === 'medium') {
            nextPriority = 'high';
        } else if (currentPriority === 'high') {
            nextPriority = 'low';
        }
        
        tasks[index].priority = nextPriority;
        renderTaskList();
        submitTask(false);
    });

    // Skip user
    $('#dr-skip-btn').on('click', function () {
        if (!confirm(DR_LANG.confirm_skip)) return;
        var userId = $('#dr-briefing-content').data('user-id');
        var postData = { user_id: userId, task_date: <?php echo json_encode($today); ?> };
        if (AppHelper && AppHelper.csrfTokenName) postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;

        appLoader.show();
        $.ajax({
            url: <?php echo json_encode(site_url("daily_reporting/skip_task")); ?>,
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    $(document).trigger('dr:task-saved', [{ user_id: userId }]);
                    var $next = $('.dr-briefing-emp.active').nextAll('.dr-briefing-emp:visible').first();
                    if ($next.length) $next.trigger('click');
                } else {
                    appAlert.error(res.message);
                }
            }
        });
    });
});
</script>
