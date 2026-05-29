<?php
$form_list = $form_list ?? [];
?>
<div class="card border-top-0 rounded-top-0 xs-no-bottom-margin">
    <div class="card-header clearfix">
        <div class="float-start">
            <h5 class="mb0">
                <i data-feather="sliders" class="icon-16 mr5"></i>
                Daily Reporting Forms
            </h5>
        </div>
        <div class="float-end">
            <!-- Link to Departments section since each department has one form -->
            <button class="btn btn-default btn-sm" onclick="$('[data-bs-target=\'#dr-depts-section\']').trigger('click')">
                <i data-feather="plus" class="icon-14 mr5"></i> <?php echo app_lang('create'); ?>
            </button>
        </div>
    </div>

    <?php if (empty($form_list)): ?>
    <div class="text-center p30 text-off">
        <i data-feather="layout" style="width:40px;height:40px;display:block;margin:0 auto 10px;opacity:0.3;"></i>
        <p class="mb10">No forms found. Create a department first.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="display mb0" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th class="pl15 w50">#</th>
                    <th><?php echo app_lang('dr_department'); ?></th>
                    <th class="w150 text-center">FIELDS</th>
                    <th class="w150 text-center"><?php echo app_lang('created_date'); ?></th>
                    <th class="w100 text-center"><?php echo app_lang('dr_action'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($form_list as $f): ?>
                <tr>
                    <td class="pl15 text-off"><?php echo $f->id; ?></td>
                    <td>
                        <span class="dot-badge mr10" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?php echo $f->color; ?>;box-shadow: 0 0 1px 1px rgba(0,0,0,0.1);"></span>
                        <strong><?php echo htmlspecialchars($f->name); ?></strong>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-info p5"><?php echo $f->total_fields; ?></span>
                    </td>
                    <td class="text-center text-off">
                        <?php echo $f->created_at ? format_to_date($f->created_at, false) : "-"; ?>
                    </td>
                    <td class="text-center">
                        <a href="javascript:void(0);" 
                           class="edit dr-edit-form" 
                           data-dept-id="<?php echo $f->id; ?>"
                           title="<?php echo app_lang('edit'); ?>">
                           <i data-feather="edit-2" class="icon-14"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script type="text/javascript">
$(document).ready(function () {
    if (typeof feather !== 'undefined') feather.replace();

    $('.dr-edit-form').on('click', function () {
        var dept_id = $(this).data('dept-id');
        appLoader.show();
        $.ajax({
            url: '<?php echo get_uri("daily_reporting/form_builder"); ?>',
            data: { dept_id: dept_id, ajax_tab: 1 },
            success: function (res) {
                appLoader.hide();
                $('#dr-builder-section').html(res);
            }
        });
    });
});
</script>
