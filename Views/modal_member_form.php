<?php echo form_open(get_uri("daily_reporting/save_member"), array("id" => "dr-member-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="form-group">
            <div class="row">
                <label for="user_id" class=" col-md-3"><?php echo app_lang('member'); ?></label>
                <div class=" col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "dr_member_id",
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
        $("#dr-member-form").appForm({
            onSuccess: function(result) {
                $("#dr-members-table").appTable({newData: result.data, dataId: result.id});
            }
        });

        $("#dr_member_id").appDropdown({
            list_data: <?php echo json_encode($members_dropdown); ?>
        });
    });
</script>
