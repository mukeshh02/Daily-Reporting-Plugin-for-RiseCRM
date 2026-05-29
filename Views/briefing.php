<?php
$briefing_users = $briefing_users ?? [];
$today          = $today ?? date('Y-m-d');
$yesterday      = $yesterday ?? date('Y-m-d', strtotime('-1 day'));

$total       = count($briefing_users);
$task_done   = 0;
$no_report   = 0;
foreach ($briefing_users as $u) {
    if (!empty($u->today_task_id)) $task_done++;
    if (empty($u->yesterday_report_id)) $no_report++;
}
?>
<div id="page-content" class="page-wrapper clearfix">

    <div class="card">
        <div class="page-title clearfix">
            <h1 class="mt-0 mb-0">
                <i data-feather="coffee" class="icon-16 mr10"></i>
                <?php echo app_lang('dr_morning_briefing'); ?>
                <span class="text-off font-13 ml10"><?php echo format_to_date($today, false); ?></span>
            </h1>
            <div class="title-button-group">
                <span class="badge mr10" id="dr-briefing-progress"
                      style="background:linear-gradient(135deg,#10b981,#059669); color:#fff; padding:6px 12px; font-size:12px; border-radius:6px;">
                    <i data-feather="check-circle" class="icon-12 mr3"></i>
                    <span id="dr-task-done"><?php echo $task_done; ?></span> / <?php echo $total; ?> <?php echo app_lang('dr_assigned'); ?>
                </span>
                <a href="<?php echo get_uri('daily_reporting/dashboard'); ?>" class="btn btn-default">
                    <i data-feather="arrow-left" class="icon-14 mr5"></i><?php echo app_lang('back'); ?>
                </a>
            </div>
        </div>

        <div class="card-body p0">
            <div class="row no-gutters" style="margin:0;">

                <!-- LEFT: Team sidebar -->
                <div class="col-md-3 col-lg-3 dr-briefing-sidebar border-end">
                    <div class="dr-sidebar-header">
                        <div class="position-relative">
                            <i data-feather="search" class="dr-search-icon"></i>
                            <input type="text" id="dr-briefing-search" class="form-control form-control-sm dr-search-input"
                                   placeholder="<?php echo app_lang('search'); ?>...">
                        </div>
                        <div class="dr-legend mt10">
                            <span title="<?php echo app_lang('dr_task_assigned'); ?>">
                                <span class="dr-status-dot rounded-circle bg-success"></span> <?php echo $task_done; ?>
                            </span>
                            <span title="<?php echo app_lang('dr_pending_assignment'); ?>">
                                <span class="dr-status-dot rounded-circle bg-warning"></span> <?php echo $total - $task_done - $no_report; ?>
                            </span>
                            <span title="<?php echo app_lang('dr_no_report_yesterday'); ?>">
                                <span class="dr-status-dot rounded-circle bg-danger"></span> <?php echo $no_report; ?>
                            </span>
                        </div>
                    </div>

                    <?php if (empty($briefing_users)): ?>
                        <div class="text-center p30 text-off">
                            <i data-feather="users" style="width:40px;height:40px;display:block;margin:0 auto 10px;opacity:0.3;"></i>
                            <p class="mb0"><?php echo app_lang('dr_no_authorized_members'); ?></p>
                        </div>
                    <?php else: ?>
                        <div id="dr-briefing-user-list" class="list-group rounded-0">
                            <?php foreach ($briefing_users as $u):
                                $has_report = !empty($u->yesterday_report_id);
                                $has_task   = !empty($u->today_task_id);
                                $dot_class  = $has_task ? 'bg-success' : ($has_report ? 'bg-warning' : 'bg-danger');
                                $dot_title  = $has_task
                                                ? app_lang('dr_task_assigned')
                                                : ($has_report ? app_lang('dr_pending_assignment') : app_lang('dr_no_report_yesterday'));
                            ?>
                            <div class="dr-briefing-emp list-group-item d-flex align-items-center border-0 border-bottom"
                                 data-user-id="<?php echo $u->id; ?>"
                                 data-has-report="<?php echo $has_report ? '1' : '0'; ?>"
                                 data-name="<?php echo strtolower(htmlspecialchars($u->first_name . ' ' . $u->last_name . ' ' . ($u->dept_name ?? '') . ' ' . ($u->job_title ?? ''))); ?>">
                                <span class="avatar avatar-xs mr10 dr-emp-avatar">
                                    <img src="<?php echo get_avatar($u->image); ?>" alt="">
                                </span>
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="font-13 fw-bold text-truncate"><?php echo htmlspecialchars($u->first_name . ' ' . $u->last_name); ?></div>
                                    <div class="text-off font-11 text-truncate">
                                        <?php echo $u->dept_name ? htmlspecialchars($u->dept_name) : htmlspecialchars($u->job_title ?: '—'); ?>
                                    </div>
                                </div>
                                <span class="dr-status-dot rounded-circle <?php echo $dot_class; ?>"
                                      title="<?php echo $dot_title; ?>"></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- RIGHT: User panel (AJAX-loaded) -->
                <div class="col-md-9 col-lg-9">
                    <div id="dr-briefing-panel" class="dr-briefing-content">
                        <div class="dr-empty-state">
                            <i data-feather="user-check"></i>
                            <h5><?php echo app_lang('dr_select_member_to_brief'); ?></h5>
                            <p class="mb0"><?php echo app_lang('dr_briefing_help'); ?></p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
    /* ==== Sidebar ==== */
    .dr-briefing-sidebar {
        min-height: 600px;
        max-height: 80vh;
        overflow-y: auto;
        padding: 0;
    }
    .dr-sidebar-header {
        padding: 14px 16px;
        border-bottom: 1px solid rgba(125,125,125,0.12);
        position: sticky;
        top: 0;
        background: inherit;
        z-index: 5;
    }
    .dr-search-input {
        padding-left: 30px !important;
    }
    .dr-search-icon {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        width: 14px;
        height: 14px;
        opacity: 0.5;
        pointer-events: none;
    }
    .dr-legend {
        display: flex;
        gap: 14px;
        font-size: 11px;
        color: #888;
    }
    .dr-legend > span {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .dr-briefing-emp {
        cursor: pointer;
        transition: background 0.15s, padding-left 0.15s;
        background-color: transparent !important;
        border-color: rgba(125,125,125,0.1) !important;
    }
    .dr-briefing-emp:hover {
        background-color: rgba(125, 125, 125, 0.05) !important;
    }
    .dr-briefing-emp.active {
        border-left: 4px solid #00b0ff !important;
    }
    .dr-emp-avatar img { border: 1px solid rgba(125,125,125,0.18); }

    /* ==== Status dots ==== */
    .dr-status-dot {
        display: inline-block;
        width: 10px;
        height: 10px;
        flex-shrink: 0;
        border: 2px solid rgba(255,255,255,0.12);
    }
    .dr-status-dot.bg-success { background:#22c55e !important; }
    .dr-status-dot.bg-warning { background:#f59e0b !important; }
    .dr-status-dot.bg-danger  { background:#ef4444 !important; }

    /* ==== Empty state ==== */
    .dr-empty-state {
        text-align: center;
        padding: 70px 30px;
        color: #888;
    }
    .dr-empty-state i {
        width: 54px;
        height: 54px;
        display: block;
        margin: 0 auto 16px;
        opacity: 0.25;
    }
    .dr-empty-state h5 { font-weight: 500; margin-bottom: 6px; }
    .dr-empty-state p { font-size: 13px; max-width: 340px; margin: 0 auto; }

    /* ==== Briefing content area ==== */
    .dr-briefing-content { min-height: 600px; }

    /* ==== Yesterday Report KPI grid ==== */
    .dr-kpi {
        background: rgba(125,125,125,0.05);
        border: 1px solid rgba(125,125,125,0.12);
        border-radius: 6px;
        padding: 11px 13px;
        margin-bottom: 10px;
        transition: border-color 0.15s;
    }
    .dr-kpi:hover { border-color: rgba(99,102,241,0.3); }
    .dr-kpi .dr-kpi-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #888;
        margin: 0 0 5px;
        line-height: 1.3;
        min-height: 28px;
    }
    .dr-kpi .dr-kpi-value {
        font-size: 20px;
        font-weight: 700;
        color: #6366f1;
        margin: 0;
        line-height: 1;
        word-break: break-word;
    }
    .dr-kpi.good .dr-kpi-value { color: #10b981; }
    .dr-kpi.warn .dr-kpi-value { color: #f59e0b; }
    .dr-kpi.danger .dr-kpi-value { color: #ef4444; }
    .dr-kpi.text .dr-kpi-value { font-size: 14px; color: inherit; font-weight: 600; }

    /* ==== Misc ==== */
    .dr-task-summary {
        background: rgba(99,102,241,0.06);
        border-left: 3px solid #6366f1;
        padding: 11px 14px;
        border-radius: 4px;
        font-size: 13px;
        line-height: 1.55;
    }
    .dr-carry-alert {
        background: rgba(245,158,11,0.1);
        border: 1px solid rgba(245,158,11,0.3);
        padding: 11px 14px;
        border-radius: 6px;
        font-size: 12.5px;
        margin-bottom: 14px;
    }
    .dr-carry-alert a { color: #f59e0b; font-weight: 600; text-decoration: none; }
    .dr-carry-alert a:hover { text-decoration: underline; }

    /* ==== Priority pills ==== */
    .dr-priority-btn {
        transition: all 0.15s;
        cursor: pointer;
    }
    .dr-priority-btn:hover { opacity: 0.85; }
</style>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    var DR_LANG = {
        loading: <?php echo json_encode(app_lang("loading")); ?>,
        error_occurred: <?php echo json_encode(app_lang("error_occurred")); ?>
    };
    var DR_URL_USER_DATA = <?php echo json_encode(site_url("daily_reporting/briefing_user_data")); ?>;

    function loadUserPanel($card) {
        $('.dr-briefing-emp').removeClass('active');
        $card.addClass('active');

        var userId = $card.data('user-id');
        var postData = { user_id: userId };
        if (AppHelper && AppHelper.csrfTokenName) postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;

        $('#dr-briefing-panel').html(
            '<div class="dr-empty-state">' +
            '<i data-feather="loader"></i>' +
            '<p class="mb0">' + DR_LANG.loading + '...</p>' +
            '</div>'
        );
        if (typeof feather !== 'undefined') feather.replace();

        $.ajax({
            url: DR_URL_USER_DATA,
            type: 'POST',
            data: postData,
            success: function (html) {
                $('#dr-briefing-panel').html(html);
                if (typeof feather !== 'undefined') feather.replace();
                // Auto-focus the task input for fast typing
                setTimeout(function () { $('#dr-task-input').trigger('focus'); }, 80);
            },
            error: function () {
                $('#dr-briefing-panel').html('<div class="alert alert-danger m20">' + DR_LANG.error_occurred + '</div>');
            }
        });
    }

    $(document).on('click', '.dr-briefing-emp', function () {
        loadUserPanel($(this));
    });

    // Sidebar search
    $('#dr-briefing-search').on('keyup', function () {
        var q = $(this).val().toLowerCase().trim();
        $('.dr-briefing-emp').each(function () {
            var name = $(this).data('name') || '';
            $(this).toggle(q === '' || name.indexOf(q) !== -1);
        });
    });

    // Auto-load first user
    var $first = $('.dr-briefing-emp').first();
    if ($first.length) loadUserPanel($first);

    // Update progress badge + dot after a task is saved
    $(document).on('dr:task-saved', function (e, data) {
        var $card = $('.dr-briefing-emp[data-user-id="' + data.user_id + '"]');
        if (!$card.length) return;
        var $dot  = $card.find('.dr-status-dot');
        if (data.deleted) {
            if ($dot.hasClass('bg-success')) {
                $dot.removeClass('bg-success');
                var hasReport = $card.data('has-report') == '1';
                if (hasReport) {
                    $dot.addClass('bg-warning');
                } else {
                    $dot.addClass('bg-danger');
                }
                var current = Math.max(0, parseInt($('#dr-task-done').text() || '0', 10) - 1);
                $('#dr-task-done').text(current);
            }
        } else {
            if (!$dot.hasClass('bg-success')) {
                $dot.removeClass('bg-warning bg-danger').addClass('bg-success');
                var current = parseInt($('#dr-task-done').text() || '0', 10) + 1;
                $('#dr-task-done').text(current);
            }
        }
    });
});
</script>
