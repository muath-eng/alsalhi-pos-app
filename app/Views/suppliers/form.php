<?php
/**
 * @var string $controller_name
 * @var object $person_info
 */
?>

<div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open("$controller_name/save/$person_info->person_id", ['id' => 'supplier_form', 'class' => 'form-horizontal']) ?>
    <fieldset id="supplier_basic_info">
        <div class="form-group form-group-sm">
            <?= form_label(lang('Suppliers.company_name'), 'company_name', ['class' => 'control-label col-xs-3 text-danger required']) ?>
            <div class="col-xs-8">
                <?= form_input([
                    'name' => 'company_name',
                    'id' => 'company_name_input',
                    'class' => 'form-control input-sm',
                    'value' => html_entity_decode($person_info->company_name ?? '')
                ]) ?>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <?= form_label(lang('Common.phone_number'), 'phone_number', ['class' => 'control-label col-xs-3']) ?>
            <div class="col-xs-8">
                <?= form_input([
                    'name' => 'phone_number',
                    'id' => 'phone_number',
                    'class' => 'form-control input-sm',
                    'value' => $person_info->phone_number ?? ''
                ]) ?>
            </div>
        </div>
    </fieldset>
<?= form_close() ?>

<script type="text/javascript">
    $(document).ready(function() {
        $('#supplier_form').validate($.extend({
            submitHandler: function(form) {
                $(form).ajaxSubmit({
                    success: function(response) {
                        dialog_support.hide();
                        table_support.handle_submit("<?= esc($controller_name) ?>", response);
                    },
                    dataType: 'json'
                });
            },
            errorLabelContainer: '#error_message_box',
            rules: {
                company_name: 'required'
            },
            messages: {
                company_name: "<?= lang('Suppliers.company_name_required') ?>"
            }
        }, form_support.error));
    });
</script>
