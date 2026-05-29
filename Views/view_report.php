<?php
$report           = $report ?? null;
$field_values     = $field_values ?? [];
$pipeline_statuses = $pipeline_statuses ?? [];
$is_admin_or_hod  = $is_admin_or_hod ?? false;
$login_user       = $login_user ?? null;
if (!$report) return;

$can_edit = $can_edit ?? false;
?>
<div id="page-content" class="page-wrapper clearfix">

    <div class="card">
        <div class="page-title clearfix">
            <h1 class="mt-0 mb-0">
                <i data-feather="file-text" class="icon-16 mr10"></i>
                <?php echo app_lang('dr_daily_report'); ?> #<?php echo $report->id; ?>
            </h1>
            <div class="title-button-group">
                <?php if ($can_edit): ?>
                    <button id="dr-edit-btn" class="btn btn-primary ml10">
                        <i data-feather="edit" class="icon-14 mr5"></i><?php echo app_lang('edit'); ?>
                    </button>
                <?php endif; ?>
                <?php
                // Use can_view_dashboard (passed by controller) — is_admin_or_hod was never set by the controller
                $back_url = ($can_view_dashboard ?? false) ? 'daily_reporting/dashboard' : 'daily_reporting/submit';
                ?>
                <a href="<?php echo get_uri($back_url); ?>" class="btn btn-default ml10">
                    <i data-feather="arrow-left" class="icon-14 mr5"></i><?php echo app_lang('back'); ?>
                </a>
            </div>
        </div>

        <div class="card-body">

            <!-- Meta info -->
            <div class="row mb20">
                <div class="col-md-3 col-sm-6 mb10">
                    <div class="text-off font-12 mb3"><?php echo app_lang('dr_report_date'); ?></div>
                    <div class="fw-bold"><?php echo format_to_date($report->report_date, false); ?></div>
                </div>
                <div class="col-md-3 col-sm-6 mb10">
                    <div class="text-off font-12 mb3"><?php echo app_lang('dr_department'); ?></div>
                    <div class="fw-bold"><?php echo $report->department_name; ?></div>
                </div>
                <div class="col-md-3 col-sm-6 mb10">
                    <div class="text-off font-12 mb3"><?php echo app_lang('member'); ?></div>
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-xs mr10">
                            <img src="<?php echo get_avatar($report->user_avatar); ?>" alt="">
                        </span>
                        <span class="fw-bold"><?php echo $report->user_name; ?></span>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb10">
                    <div class="text-off font-12 mb3"><?php echo app_lang('dr_submitted_at'); ?></div>
                    <div class="fw-bold"><?php echo format_to_date($report->created_at, true); ?></div>
                </div>
            </div>

            <hr>

            <!-- Summary -->
            <?php if ($report->summary): ?>
            <div class="mb20">
                <div class="text-off font-12 mb5"><?php echo app_lang('dr_summary'); ?></div>
                <div class="font-14"><?php echo nl2br(htmlspecialchars($report->summary)); ?></div>
            </div>
            <?php endif; ?>

            <!-- Daily Tasks -->
            <?php if (!empty($task)): ?>
            <hr>
            <h5 class="mb15">
                <i data-feather="target" class="icon-14 mr5" style="color:#6366f1;"></i>
                <?php echo app_lang('dr_today_assigned_task'); ?>
                <span class="badge ms-2"
                      style="background:<?php echo $task->status === 'completed' ? '#10b981' : ($task->status === 'skipped' ? '#ef4444' : '#f59e0b'); ?>; color:#fff; font-size: 9px; padding: 3px 6px; text-transform: uppercase;">
                    <?php echo app_lang('dr_status_' . $task->status); ?>
                </span>
            </h5>
            
            <?php if ($task->status === 'skipped'): ?>
                <div class="alert alert-warning">
                    <i data-feather="skip-forward" class="icon-14 mr5"></i>
                    <strong><?php echo app_lang('dr_skipped_user'); ?>:</strong> <?php echo htmlspecialchars($task->task_description); ?>
                </div>
            <?php else: ?>
                <?php
                $task_lines = array_filter(array_map('trim', explode("\n", $task->task_description)));
                ?>
                <div id="dr-individual-tasks-container" style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 20px;">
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
                             style="background: rgba(125, 125, 125, 0.05); border: 1px solid rgba(125, 125, 125, 0.15); border-radius: 8px;">
                            
                            <div class="d-flex align-items-center flex-grow-1" style="min-width: 0;">
                                <input type="checkbox" class="mr10" style="width:16px; height:16px; pointer-events: none; accent-color:#6366f1; margin-right: 10px;" <?php echo $checked_attr; ?> disabled>
                                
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
                                <?php
                                $status_labels = [
                                    'assigned'      => ['#6366f1', app_lang('dr_status_assigned')],
                                    'in_progress'   => ['#f59e0b', app_lang('dr_status_in_progress')],
                                    'completed'     => ['#10b981', app_lang('dr_status_completed')],
                                    'carry_forward' => ['#a855f7', app_lang('dr_status_carry_forward')],
                                    'skipped'       => ['#ef4444', app_lang('dr_status_skipped')],
                                ];
                                $st_cfg = $status_labels[$status] ?? ['#6c757d', $status];
                                ?>
                                <span class="badge" style="background: <?php echo $st_cfg[0]; ?>; color: #fff; font-size: 9px; padding: 4px 8px; border-radius: 4px;">
                                    <?php echo $st_cfg[1]; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Dynamic field values -->
            <?php if (!empty($field_values)): ?>
            <hr>
            <h5 class="mb15"><?php echo app_lang('dr_dept_fields'); ?></h5>
            <div class="row">
                <?php foreach ($field_values as $fv): ?>
                <div class="col-md-6 mb15">
                    <div class="text-off font-12 mb3"><?php echo htmlspecialchars($fv->label); ?></div>
                    <div class="font-14"><?php echo nl2br(htmlspecialchars($fv->field_value ?? '')); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Report submission is stable. Editing is handled via modal or redirect. -->
            <?php if (!$can_edit && !$is_admin_or_hod): ?>
                <div class="alert alert-info mt20">
                    <i data-feather="info" class="icon-16 mr5"></i>
                    <?php echo app_lang('dr_edit_expired'); ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    $('#dr-edit-btn').on('click', function() {
        // We'll use the existing submission page but with an ID for editing
        window.location.href = '<?php echo get_uri("daily_reporting/submit/" . $report->id); ?>';
    });
});
</script>
