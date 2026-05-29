<?php
$departments = $departments ?? [];
?>
<div class="card border-top-0 rounded-top-0 xs-no-bottom-margin">
    <div class="card-header clearfix">
        <div class="float-start">
            <h5 class="mb0">
                <i data-feather="briefcase" class="icon-16 mr5"></i>
                <?php echo app_lang('dr_tab_departments'); ?>
            </h5>
        </div>
        <div class="float-end">
            <?php echo modal_anchor(get_uri("daily_reporting/department_modal_form"),
                "<i data-feather='plus' class='icon-14 mr5'></i>" . app_lang('dr_add_department'),
                ["class" => "btn btn-default btn-sm", "title" => app_lang('dr_add_department')]
            ); ?>
        </div>
    </div>

    <?php if (empty($departments)): ?>
    <div class="text-center p30 text-off">
        <i data-feather="briefcase" style="width:40px;height:40px;display:block;margin:0 auto 10px;opacity:0.3;"></i>
        <p class="mb10"><?php echo app_lang('dr_no_departments'); ?></p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="display mb0" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th class="pl15 w50">#</th>
                    <th><?php echo app_lang('dr_department'); ?></th>
                    <th class="w150 text-center"><?php echo app_lang('dr_sort_order'); ?></th>
                    <th class="w100 text-center"><?php echo app_lang('dr_action'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $i => $d): ?>
                <tr>
                    <td class="pl15"><?php echo $i + 1; ?></td>
                    <td>
                        <span class="dot-badge mr10" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?php echo $d->color; ?>;box-shadow: 0 0 1px 1px rgba(0,0,0,0.1);"></span>
                        <strong><?php echo htmlspecialchars($d->name); ?></strong>
                    </td>
                    <td class="text-center"><?php echo $d->sort; ?></td>
                    <td class="text-center">
                        <?php echo modal_anchor(get_uri("daily_reporting/department_modal_form"),
                            "<i data-feather='edit-2' class='icon-14'></i>",
                            ["class" => "edit", "title" => app_lang('edit'), "data-post-id" => $d->id]
                        ); ?>
                        <a href="javascript:void(0);" class="delete dr-delete-dept ml5" data-id="<?php echo $d->id; ?>"
                           title="<?php echo app_lang('delete'); ?>">
                            <i data-feather="x" class="icon-14"></i>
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

    $(document).on('click', '.dr-delete-dept', function () {
        var id = $(this).data('id');
        if (!confirm('<?php echo app_lang("confirm_delete"); ?>')) return;
        var postData = {id: id};
        if (AppHelper && AppHelper.csrfTokenName) postData[AppHelper.csrfTokenName] = AppHelper.csrfHash;
        appLoader.show();
        $.ajax({
            url: '<?php echo site_url("daily_reporting/delete_department"); ?>',
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                appLoader.hide();
                if (res.success) {
                    appAlert.success(res.message);
                    location.reload();
                } else {
                    appAlert.error(res.message);
                }
            }
        });
    });
});
</script>
