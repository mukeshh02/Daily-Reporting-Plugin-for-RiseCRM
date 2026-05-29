<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "daily_reporting_settings";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <div class="card mb20">
                <div class="card-header">
                    <h4><?php echo app_lang("daily_reporting_settings"); ?></h4>
                </div>
                <?php echo form_open(get_uri("daily_reporting_settings/save_settings"), array("id" => "dr-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
                <div class="card-body">
                    
                    <div class="form-group mb15">
                        <div class="row">
                            <label class="col-md-3"><strong><?php echo app_lang("reporting_members"); ?></strong></label>
                            <div class="col-md-9">
                                <div class="text-off mb10"><?php echo app_lang("dr_reporting_members_help"); ?></div>
                                
                                <div class="mb15">
                                    <label class="text-off small"><?php echo app_lang("dr_teams"); ?></label>
                                    <input type="text" value="<?php echo get_setting("daily_reporting_reporting_teams"); ?>" name="daily_reporting_reporting_teams[]" id="dr_reporting_teams" class="form-control" placeholder="<?php echo app_lang('dr_teams'); ?>" />
                                </div>

                                <div>
                                    <label class="text-off small"><?php echo app_lang("dr_users"); ?></label>
                                    <input type="text" value="<?php echo get_setting("daily_reporting_reporting_members"); ?>" name="daily_reporting_reporting_members[]" id="dr_reporting_users" class="form-control" placeholder="<?php echo app_lang('dr_users'); ?>" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb15 border-top pt15">
                        <div class="row">
                            <label class="col-md-3"><strong><?php echo app_lang("dashboard_access"); ?></strong></label>
                            <div class="col-md-9">
                                <div class="text-off mb10"><?php echo app_lang("dr_dashboard_access_help"); ?></div>
                                <input type="text" value="<?php echo get_setting("daily_reporting_dashboard_access"); ?>" name="daily_reporting_dashboard_access[]" id="dr_dashboard_access" class="form-control" placeholder="<?php echo app_lang('users'); ?>" />
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb15 border-top pt15">
                        <div class="row">
                            <label class="col-md-3"><strong><?php echo app_lang("dr_form_department_access"); ?></strong></label>
                            <div class="col-md-9">
                                <div class="text-off mb10"><?php echo app_lang("dr_form_department_access_help"); ?></div>
                                <input type="text" value="<?php echo get_setting("daily_reporting_admin_access"); ?>" name="daily_reporting_admin_access[]" id="dr_admin_access" class="form-control" placeholder="<?php echo app_lang('users'); ?>" />
                            </div>
                        </div>
                    </div>

                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                </div>
                <?php echo form_close(); ?>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#dr-settings-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 3000});
            }
        });

        var team_data = <?php echo json_encode(array_map(function($t){ return ["id"=>$t->id, "text"=>$t->title]; }, $teams_dropdown)); ?>;
        var staff_data = <?php echo json_encode(array_map(function($u){ return ["id"=>$u->id, "text"=>$u->first_name." ".$u->last_name]; }, $staff_dropdown)); ?>;

        $("#dr_reporting_teams").select2({
            multiple: true,
            data: team_data
        }).select2('val', '<?php echo get_setting("daily_reporting_reporting_teams"); ?>'.split(','));

        $("#dr_reporting_users").select2({
            multiple: true,
            data: staff_data
        }).select2('val', '<?php echo get_setting("daily_reporting_reporting_members"); ?>'.split(','));

        $("#dr_dashboard_access").select2({
            multiple: true,
            data: staff_data
        }).select2('val', '<?php echo get_setting("daily_reporting_dashboard_access"); ?>'.split(','));

        $("#dr_admin_access").select2({
            multiple: true,
            data: staff_data
        }).select2('val', '<?php echo get_setting("daily_reporting_admin_access"); ?>'.split(','));
    });
</script>
