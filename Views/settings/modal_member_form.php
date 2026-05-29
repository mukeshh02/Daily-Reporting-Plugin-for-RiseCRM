<?php echo form_open(get_uri("daily_reporting_settings/save_member"), array("id" => "dr-member-settings-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="form-group">
            <div class="row">
                <label for="user_id" class=" col-md-3"><?php echo app_lang('member'); ?></label>
                <div class=" col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "dr_member_id_settings",
                        "name" => "user_id",
                        "value" => "",
                        "class" => "form-control",
                        "placeholder" => app_lang('member'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#dr-member-settings-form").appForm({
            onSuccess: function(result) {
                $("#dr-members-settings-table").appTable({newData: result.data, dataId: result.id});
            }
        });

        $("#dr_member_id_settings").appDropdown({
            list_data: <?php echo json_encode($members_dropdown); ?>
        });
    });
</script>
