<?php
/**
 * @var string $controller_name
 * @var array $modes
 * @var string $mode
 * @var bool $show_stock_locations
 * @var array $stock_locations
 * @var int $stock_source
 * @var string $stock_destination
 * @var array $cart
 * @var bool $items_module_allowed
 * @var float $total
 * @var string $comment
 * @var bool $print_after_sale
 * @var string $reference
 * @var array $payment_options
 * @var array $config
 */
?>

<?= view('partial/header') ?>

<?php
if (isset($error)) {
    echo '<div class="alert alert-dismissible alert-danger">' . esc($error) . '</div>';
}

if (!empty($warning)) {
    echo '<div class="alert alert-dismissible alert-warning">' . esc($warning) . '</div>';
}

if (isset($success)) {
    echo '<div class="alert alert-dismissible alert-success">' .esc($success) . '</div>';
}
?>

<?= view('partial/return_desk',['purchaseReturn'=>true]) ?>
<div dir="rtl" class="hidden-print" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:10px 0">
<?php if (\App\Libraries\StoreOps::permit((int)session('person_id'),'freight_pay')): ?>
<a class="btn btn-primary" href="<?= site_url('receivings/freight') ?>">النقل والمواصلات · سند صرف</a>
<?php endif ?>
<button type="button" class="btn btn-success" style="font-weight:bold;padding:10px 17px;background:#00695a;border:0" data-open-returns>+ إضافة مرتجع مشتريات</button>
<span style="color:#40576b">اختر الفاتورة، ثم حدّد الأصناف والكميات</span></div>
<div id="register_wrapper">

    <!-- Top register controls -->

    <?= form_open("$controller_name/changeMode", ['id' => 'mode_form', 'class' => 'form-horizontal panel panel-default']) ?>

    <div class="panel-body form-group">
        <ul>
            <li class="pull-left first_li">
                <label class="control-label"><?= lang(ucfirst($controller_name) . '.mode') ?></label>
            </li>
            <li class="pull-left">
                <?= form_dropdown('mode', $modes, $mode, ['onchange' => "if(this.value==='return'){this.value=this.dataset.prev||'receive'; $(this).selectpicker('refresh'); window.openReturnDesk();}else{ $('#mode_form').submit();}", 'data-prev'=>$mode, 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => 'fit']) ?>
            </li>

            <?php if ($show_stock_locations) { ?>
                <li class="pull-left">
                    <label class="control-label"><?= lang(ucfirst($controller_name) . '.stock_source') ?></label>
                </li>
                <li class="pull-left">
                    <?= form_dropdown('stock_source', $stock_locations, $stock_source, ['onchange' => "$('#mode_form').submit();", 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => 'fit']) ?>
                </li>

                <?php if ($mode == 'requisition') { ?>
                    <li class="pull-left">
                        <label class="control-label"><?= lang(ucfirst($controller_name) . '.stock_destination') ?></label>
                    </li>
                    <li class="pull-left">
                        <?= form_dropdown('stock_destination', $stock_locations, $stock_destination, ['onchange' => "$('#mode_form').submit();", 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => 'fit']) ?>
                    </li>
            <?php
                }
            }
            ?>
        </ul>
    </div>

    <?= form_close() ?>

    <?= form_open("$controller_name/add", ['id' => 'add_item_form', 'class' => 'form-horizontal panel panel-default']) ?>

    <div class="panel-body form-group">
        <ul>
            <li class="pull-left first_li">
                <label for="item" class="control-label">
                    <?php if ($mode == 'receive' or $mode == 'requisition') { ?>
                        <?= lang(ucfirst($controller_name) . '.find_or_scan_item') ?>
                    <?php } else { ?>
                        <?= lang(ucfirst($controller_name) . '.find_or_scan_item_or_receipt') ?>
                    <?php } ?>
                </label>
            </li>

            <li class="pull-left">
                <?= form_input(['name' => 'item', 'id' => 'item', 'class' => 'form-control input-sm', 'size' => '50', 'tabindex' => '1', 'aria-describedby' => 'receiving_item_shortcut_hint']) ?>
<?php $pBuy=true; require APPPATH.'Views/partial/register_choice.php'; ?>
<?php $headBuy=$cart?reset($cart):[];$buyCurrency=$headBuy['buy_code']??'';
if($mode==='receive' && \App\Libraries\StoreOps::permit((int)session('person_id'),'fx')):
$buyRates=[];foreach(['USD','SAR'] as $iso)$buyRates[$iso]=$buyCurrency===$iso?$headBuy['buy_rate']:\App\Libraries\StoreOps::quote($iso); ?>
<div dir="rtl" style="background:#eaf6f4;padding:8px;border-radius:8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
<label>عملة المورد
<select name="buy_code" class="form-control input-sm" onchange="document.getElementById('buy-unit').hidden=!this.value">
<?php if(!$buyCurrency): ?><option value="">العملة الأساسية · <?= esc($config['currency_symbol']??'ر.ي') ?></option><?php endif ?>
<?php foreach($buyRates as $iso=>$value): if(!$cart||$buyCurrency===$iso): ?>
<option value="<?= $iso ?>" <?= $value>0?'':'disabled' ?>><?= $iso==='SAR'?'ريال سعودي':'دولار أمريكي' ?> · <?= $value>0?(float)$value:'حدّد السعر أولاً' ?></option>
<?php endif;endforeach ?></select></label>
<?php foreach($buyRates as $iso=>$value): ?><input type="hidden" name="buy_rate_<?= $iso ?>" value="<?= esc((string)$value,'attr') ?>"><?php endforeach ?>
<span id="buy-unit" <?= $buyCurrency?'':'hidden' ?>>تكلفة الحبة أو الكيلو بالعملة الأجنبية <input name="buy_price" inputmode="decimal" style="max-width:100px"> <small>حتى عند شراء كرتون</small></span>
<small>اختر المورد قبل الشراء الأجنبي. تُثبّت العملة والسعر مع أول صنف.</small></div>
<?php endif ?>
                    <small id="receiving_item_shortcut_hint" class="help-block supermarket-item-search-shortcut">F2 للعودة إلى حقل الصنف ومسح الباركود.</small>
            </li>

            <li class="pull-right">
                <button type="button" id="new_item_button" class="btn btn-info btn-sm pull-right modal-dlg" data-btn-submit="<?= lang('Common.submit') ?>" data-btn-new="<?= lang('Common.new') ?>" data-href="<?= "items/view" ?>" title="<?= lang('Sales.new_item') ?>">
                    <span class="glyphicon glyphicon-tag">&nbsp;</span><?= lang('Sales.new_item') ?>
                </button>
            </li>
        </ul>
    </div>

    <?= form_close() ?>

    <!-- Receiving Items List -->

    <table class="sales_table_100" id="register">
        <thead>
            <tr>
                <th style="width: 5%;"><?= lang('Common.delete') ?></th>
                <th style="width: 15%;"><?= lang('Sales.item_number') ?></th>
                <th style="width: 23%;"><?= lang(ucfirst($controller_name) . '.item_name') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.cost') ?></th>
                <th style="width: 8%;"><?= lang(ucfirst($controller_name) . '.quantity') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.ship_pack') ?></th>
                <th style="width: 14%;"><?= lang(ucfirst($controller_name) . '.discount') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.total') ?></th>
                <th style="width: 5%;"><?= lang(ucfirst($controller_name) . '.update') ?></th>
            </tr>
        </thead>

        <tbody id="cart_contents">
            <?php if (count($cart) == 0) { ?>
                <tr>
                    <td colspan="9">
                        <div class="alert alert-dismissible alert-info"><?= lang('Sales.no_items_in_cart') ?></div>
                    </td>
                </tr>
                <?php
            } else {
                foreach (array_reverse($cart, true) as $line => $item) {
                ?>

                    <?= form_open("$controller_name/editItem/$line", ['class' => 'form-horizontal', 'id' => "cart_$line"]) ?>

                    <tr>
                        <td><?= anchor("$controller_name/deleteItem/$line", '<span class="glyphicon glyphicon-trash"></span>') ?></td>
                        <td><?= esc($item['item_number']) ?></td>
                        <td style="text-align: center;">
                            <?= esc($item['name'] . ' ' . implode(' ', [$item['attribute_values'], $item['attribute_dtvalues']])) ?><br>
                            <?= 'الرصيد '.esc((string)(float)$item['in_stock']).(!empty($item['by_weight'])?' كجم':'').' · '.esc($item['stock_name']) ?>
                            <?= form_hidden('location', (string)$item['item_location']) ?>
                        </td>

                        <?php if ($items_module_allowed && $mode != 'requisition') { ?>
                            <td>
                                <?= form_input([
                                    'name'    => 'price',
                                    'class'   => 'form-control input-sm',
                                    ...(!empty($item['buy_code'])?['readonly'=>'readonly']:[]),
                                    'value'   => to_currency_no_money($item['price']),
                                    'onClick' => 'this.select();'
                                ]) ?>
                            </td>
                        <?php } else { ?>
                            <td>
                                <?= $item['price'] ?>
                                <?= form_hidden('price', to_currency_no_money($item['price'])) ?>
                            </td>
                        <?php } ?>

                        <td>
                            <?= form_input(['name'=>'quantity','class'=>'form-control input-sm','value'=>!empty($item['by_weight'])?\App\Libraries\StoreOps::formatKg($item['quantity']):to_quantity_decimals($item['quantity']),'onClick'=>'this.select();']) ?>
                            <?php if(!empty($item['by_weight'])): ?><small data-net-kg="<?= \App\Libraries\StoreOps::formatKg($item['quantity']) ?>"><?= abs(round((float)$item['quantity']*1000)) ?> جرام</small><?php endif ?>
                        </td>
                        <td>
                            <?php if((float)$item['receiving_quantity']>1): ?>
                            <small>إجمالي <?= (int)$item['receiving_quantity']*abs((float)$item['quantity']) ?> حبة<br>العبوة <?= to_currency((float)$item['price']*$item['receiving_quantity']) ?></small>
                            <?php endif ?>
                            <?= form_dropdown(
                                'receiving_quantity',
                                $item['receiving_quantity_choices'],
                                $item['receiving_quantity'],
                                ['class' => 'form-control input-sm']
                            ) ?>
                        </td>

                        <?php if ($items_module_allowed && $mode != 'requisition') { ?>
                            <td>
                                <div class="input-group">
                                    <?= form_input(['name' => 'discount', 'class' => 'form-control input-sm', 'value' => $item['discount_type'] ? to_currency_no_money($item['discount']) : to_decimals($item['discount']), 'onClick' => 'this.select();']) ?>
                                    <span class="input-group-btn">
                                        <?= form_checkbox([
                                            'id'           => 'discount_toggle',
                                            'name'         => 'discount_toggle',
                                            'value'        => 1,
                                            'data-toggle'  => "toggle",
                                            'data-size'    => 'small',
                                            'data-onstyle' => 'success',
                                            'data-on'      => '<b>' . $config['currency_symbol'] . '</b>',
                                            'data-off'     => '<b>%</b>',
                                            'data-line'    => $line,
                                            'checked'      => $item['discount_type'] == 1
                                        ]) ?>
                                    </span>
                                </div>
                            </td>
                        <?php } else { ?>
                            <td><?= $item['discount'] ?></td>
                            <?= form_hidden('discount', (string)$item['discount']) ?>
                        <?php } ?>
                        <td>
                            <?= to_currency($item['total']) ?>
                        </td>
                        <td>
                            <a href="javascript:$('#<?= esc("cart_$line", 'js') ?>').submit();" title=<?= lang(ucfirst($controller_name) . '.update') ?>>
                                <span class="glyphicon glyphicon-refresh"></span>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <?php if ($item['allow_alt_description'] == 1) {
                        ?>
                            <td style="color: #2F4F4F;"><?= lang('Sales.description_abbrv') . ':' ?></td>
                        <?php } ?>
                        <td colspan="2" style="text-align: left;">
                            <?php
                            if ($item['allow_alt_description'] == 1) {
                                echo form_input([
                                    'name'  => 'description',
                                    'class' => 'form-control input-sm',
                                    'value' => $item['description']
                                ]);
                                } else {
                                    if ($item['description'] != '') {
                                        echo esc($item['description']);
                                        echo form_hidden('description', $item['description']);
                                    } else {
                                        echo '<i>' . lang('Sales.no_description') . '</i>';
                                        echo form_hidden('description', '');
                                    }
                                }
                            ?>
                        </td>
                        <td colspan="7"></td>
                    </tr>

                    <?= form_close() ?>

            <?php
                }
            }
            ?>
        </tbody>
    </table>
</div>

<!-- Overall Receiving -->

<div id="overall_sale" class="panel panel-default">
    <div class="panel-body">
        <?php if (isset($supplier)) { ?>

            <table class="sales_table_100">
                <tr>
                    <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.supplier') ?></th>
                    <th style="width: 45%; text-align: right;"><?= esc($supplier) ?></th>
                </tr>
                <?php if (!empty($supplier_email)) { ?>
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.supplier_email') ?></th>
                        <th style="width: 45%; text-align: right;"><?= esc($supplier_email) ?></th>
                    </tr>
                <?php } ?>
                <?php if (!empty($supplier_address)) { ?>
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.supplier_address') ?></th>
                        <th style="width: 45%; text-align: right;"><?= esc($supplier_address) ?></th>
                    </tr>
                <?php } ?>
                <?php if (!empty($supplier_location)) { ?>
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.supplier_location') ?></th>
                        <th style="width: 45%; text-align: right;"><?= esc($supplier_location) ?></th>
                    </tr>
                <?php } ?>
            </table>

            <?= anchor(
                "$controller_name/removeSupplier",
                '<span class="glyphicon glyphicon-remove">&nbsp;</span>' . lang('Common.remove') . ' ' . lang('Suppliers.supplier'),
                [
                    'class' => 'btn btn-danger btn-sm',
                    'id'    => 'remove_supplier_button',
                    'title' => lang('Common.remove') . ' ' . lang('Suppliers.supplier')
                ]
            ) ?>

        <?php } else { ?>

            <?= form_open("$controller_name/selectSupplier", ['id' => 'select_supplier_form', 'class' => 'form-horizontal']) ?>

            <div class="form-group" id="select_customer">
                <label id="supplier_label" for="supplier" class="control-label" style="margin-bottom: 1em; margin-top: -1em;">
                    <?= lang(ucfirst($controller_name) . '.select_supplier') ?>
                </label>
                <?= form_input([
                    'name'  => 'supplier',
                    'id'    => 'supplier',
                    'class' => 'form-control input-sm',
                    'value' => lang(ucfirst($controller_name) . '.start_typing_supplier_name'),
                    'autocomplete' => 'off',
                    'aria-describedby' => 'supplier_shortcut_hint'
                ]) ?>
                <small id="supplier_shortcut_hint" class="help-block">اضغط F4 أو Alt + السهم للأسفل لعرض قائمة الموردين، أو اضغط على الحقل لعرضها.</small>

                <button id="new_supplier_button" class="btn btn-info btn-sm modal-dlg" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= "suppliers/view" ?>" title="<?= lang(ucfirst($controller_name) . '.new_supplier') ?>">
                    <span class="glyphicon glyphicon-user">&nbsp;</span><?= lang(ucfirst($controller_name) . '.new_supplier') ?>
                </button>

            </div>

            <?= form_close() ?>

        <?php } ?>

        <table class="sales_table_100" id="sale_totals">
            <tr>
                <?php if ($mode != 'requisition') { ?>
                    <th style="width: 55%;"><?= lang('Sales.total') ?></th>
                    <th style="width: 45%; text-align: right;"><?= to_currency($total) ?></th>
                <?php } else { ?>
                    <th style="width: 55%;"></th>
                    <th style="width: 45%; text-align: right;"></th>
                <?php } ?>
            </tr>
        </table>

        <?php if (count($cart) > 0) { ?>
            <div id="finish_sale">
                <?php if ($mode == 'requisition') { ?>

                    <?= form_open("$controller_name/requisitionComplete", ['id' => 'finish_receiving_form', 'class' => 'form-horizontal']) ?>
                        <input type="hidden" name="checkout_key" value="<?= esc($checkoutKey,'attr') ?>">

                    <div class="form-group form-group-sm">
                        <label id="comment_label" for="comment"><?= lang('Common.comments') ?></label>
                        <?= form_textarea([
                            'name'  => 'comment',
                            'id'    => 'comment',
                            'class' => 'form-control input-sm',
                            'value' => $comment,
                            'rows'  => '4'
                        ]) ?>

                        <div class="btn btn-sm btn-danger pull-left" id="cancel_receiving_button">
                            <span class="glyphicon glyphicon-remove">&nbsp;</span><?= lang(ucfirst($controller_name) . '.cancel_receiving') ?>
                        </div>
                        <div class="btn btn-sm btn-success pull-right" id="finish_receiving_button">
                            <span class="glyphicon glyphicon-ok">&nbsp;</span><?= lang(ucfirst($controller_name) . '.complete_receiving') ?>
                        </div>
                    </div>

                    <?= form_close() ?>

                <?php } else { ?>

                    <?= form_open("$controller_name/complete", ['id' => 'finish_receiving_form', 'class' => 'form-horizontal']) ?>
                        <input type="hidden" name="checkout_key" value="<?= esc($checkoutKey,'attr') ?>">
<?php if ($mode==='receive' && \App\Libraries\StoreOps::permit((int)session('person_id'),'freight')) {
    require APPPATH.'Views/partial/purchase_costs.php';
} ?>
<?php if($buyCurrency): ?><div class="alert alert-info" dir="rtl">
إجمالي المورد <bdi><?= bcadd(bcdiv((string)$total,$headBuy['buy_rate'],8),'0.005',2).' '.esc($buyCurrency) ?></bdi>
<br>السعر المثبت <?= (float)$headBuy['buy_rate'] ?> · المقابل <?= to_currency($total) ?><br>
المدفوع بالعملة الأساسية. اتركه فارغًا للسداد بالكامل أو اختر آجل. عند تغيير تكلفة صنف أعد إضافته.</div><?php endif ?>
<details style="background:#edf6f4;padding:8px" dir="rtl"><summary style="cursor:pointer">تواريخ دفعات الفاتورة</summary>
<p>أدخل التاريخ لتتبع الدفعة بالكمية. عند الإرجاع اختر تاريخ الدفعة المردودة.</p>
<?php foreach($cart as $key=>$r): ?><label><?= esc($r['name']) ?><input type="date" name="ops_expiry[<?= (int)$key ?>]" value="<?= esc((string)($costDraft['ops_expiry'][$key]??''),'attr') ?>" class="form-control input-sm"></label><?php endforeach ?>
</details>

                    <div class="form-group form-group-sm">
                        <label id="comment_label" for="comment"><?= lang('Common.comments') ?></label>
                        <?= form_textarea([
                            'name'  => 'comment',
                            'id'    => 'comment',
                            'class' => 'form-control input-sm',
                            'value' => $comment,
                            'rows'  => '4'
                        ]) ?>
                        <div id="payment_details">
                            <table class="sales_table_100">
                                <tr>
                                    <td><?= lang(ucfirst($controller_name) . '.print_after_sale') ?></td>
                                    <td>
                                        <?= form_checkbox([
                                            'name'    => 'recv_print_after_sale',
                                            'id'      => 'recv_print_after_sale',
                                            'class'   => 'checkbox',
                                            'value'   => 1,
                                            'checked' => $print_after_sale == 1
                                        ]) ?>
                                    </td>
                                </tr>
                                <?php if ($mode == "receive") { ?>
                                    <tr>
                                        <td><?= lang(ucfirst($controller_name) . '.reference') ?></td>
                                        <td>
                                            <?= form_input([
                                                'name'  => 'recv_reference',
                                                'id'    => 'recv_reference',
                                                'class' => 'form-control input-sm',
                                                'value' => $reference,
                                                'size'  => 5
                                            ]) ?>
                                            <?php if(!empty($repeatReference)): ?>
                                            <label style="display:block;font-weight:normal;color:#8f4014;white-space:normal">
                                              <input type="checkbox" name="allow_repeated_reference" value="<?= esc($repeatReference,'attr') ?>">
                                              راجعت الفاتورة وأريد اعتماد المرجع المكرّر
                                            </label>
                                            <?php endif ?>

                                        </td>
                                    </tr>
                                <?php } ?>
                                <tr>
                                    <td><?= lang('Sales.payment') ?></td>
                                    <td>
                                        <?= form_dropdown(
                                            'payment_type',
                                            $payment_options,
                                            $costDraft['payment_type'] ?? [],
                                            [
                                                'id'         => 'payment_types',
                                                'class'      => 'selectpicker show-menu-arrow',
                                                'data-style' => 'btn-default btn-sm',
                                                'data-width' => 'auto'
                                            ]
                                        ) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><?= lang('Sales.amount_tendered') ?></td>
                                    <td>
                                        <?= form_input([
                                            'name'  => 'amount_tendered',
                                            'value' => $costDraft['amount_tendered'] ?? '',
                                            'class' => 'form-control input-sm',
                                            'size'  => '5'
                                        ]) ?>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="btn btn-sm btn-danger pull-left" id="cancel_receiving_button">
                            <span class="glyphicon glyphicon-remove">&nbsp;</span><?= lang(ucfirst($controller_name) . '.cancel_receiving') ?>
                        </div>
                        <div class="btn btn-sm btn-success pull-right" id="finish_receiving_button">
                            <span class="glyphicon glyphicon-ok">&nbsp;</span><?= lang(ucfirst($controller_name) . '.complete_receiving') ?>
                        </div>
                    </div>

                    <?= form_close() ?>

                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        // F2 returns focus to the item/ barcode field for faster cashier workflows.
        $(document).on('keydown', function(event) {
            if (event.key !== 'F2') {
                return;
            }

            const target = event.target;
            if (target && $(target).is('input, textarea, select') && target.id !== 'item') {
                return;
            }

            event.preventDefault();
            document.getElementById('p-cancel')?.click();$('#item').val('').trigger('focus');
        });
        $("#item").autocomplete({
            source: '<?= esc("$controller_name/stockItemSearch") ?>',
            minChars: 0,
            delay: 10,
            autoFocus: false,
            select: function(a, ui) {
                window.posSelectItem(ui.item.value,!ui.item.byCode && /^\d+$/.test(String(ui.item.value)));
                return false;
            }
        });

        $('#item').focus();

        $('#item').keypress(function(e) {
            if (e.which == 13) {
                window.posSelectItem(this.value,false);
                return false;
            }
        });



        $('#comment').keyup(function() {
            $.post('<?= esc("$controller_name/setComment") ?>', {
                comment: $('#comment').val()
            });
        });

        $('#recv_reference').keyup(function() {
            $.post('<?= esc("$controller_name/setReference") ?>', {
                recv_reference: $('#recv_reference').val()
            });
        });

        $("#recv_print_after_sale").change(function() {
            $.post('<?= esc("$controller_name/setPrintAfterSale") ?>', {
                recv_print_after_sale: $(this).is(":checked")
            });
        });

        $('#item,#supplier').click(function() {
            $(this).attr('value', '');
        });

        $("#supplier").autocomplete({
            source: '<?= "suppliers/suggest" ?>',
            minLength: 0,
            minChars: 0,
            delay: 10,
            select: function(a, ui) {
                $(this).val(ui.item.value);
                $("#select_supplier_form").submit();
            }
        });

        // Open the supplier list on focus/click, including when the field is empty.
        $("#supplier").on("focus click", function() {
            if ($(this).val() === "<?= esc(lang(ucfirst($controller_name) . '.start_typing_supplier_name'), 'js') ?>") {
                $(this).val("");
            }
            $(this).autocomplete("search", "");
        });

        $(document).off('keydown.marketSupplier').on('keydown.marketSupplier', function(e) {
            if (e.key==='F4' && !$('.modal:visible').length && $('#supplier').length) {
                e.preventDefault();
                $('#supplier').focus().autocomplete('search','');
            }
        });

        // F4 or Alt+Down opens the supplier picker; use arrows + Enter to choose.
        $("#supplier").on("keydown", function(event) {
            if (event.key === "F4" || (event.altKey && (event.key === "ArrowDown" || event.keyCode === 40))) {
                event.preventDefault();
                $(this).autocomplete("search", "");
            }
        });

        dialog_support.init("a.modal-dlg, button.modal-dlg");

        $('#supplier').blur(function() {
            $(this).attr('value', "<?= lang(ucfirst($controller_name) . '.start_typing_supplier_name') ?>");
        });

        $("#finish_receiving_button").click(function() {
            if(this.dataset.busy)return;
            this.dataset.busy='1';this.setAttribute('aria-disabled','true');
            setTimeout(()=>{this.dataset.busy='';this.removeAttribute('aria-disabled')},4000);
            $('#finish_receiving_form').submit();
        });

        $("#cancel_receiving_button").click(function() {
            if (confirm('<?= lang(ucfirst($controller_name) . '.confirm_cancel_receiving') ?>')) {
                $('#finish_receiving_form').attr('action', '<?= esc("$controller_name/cancelReceiving") ?>');
                $('#finish_receiving_form').submit();
            }
        });

        $("#cart_contents input").keypress(function(event) {
            if (event.which == 13) {
                $(this).parents("tr").prevAll("form:first").submit();
            }
        });

        table_support.handle_submit = function(resource, response, stay_open) {
            if (response.success) {
                if (resource.match(/suppliers$/)) {
                    $("#supplier").val(response.id);
                    $("#select_supplier_form").submit();
                } else {
                window.posSelectItem(response.id,true);
                }
            }
        }

        $('[name="price"],[name="quantity"],[name="receiving_quantity"],[name="discount"],[name="description"],[name="serialnumber"]').change(function() {
            $(this).parents("tr").prevAll("form:first").submit()
        });

        $('[name="discount_toggle"]').change(function() {
            const input = $("<input>").attr("type", "hidden").attr("name", "discount_type").val(($(this).prop('checked')) ? 1 : 0);
            $('#cart_' + $(this).attr('data-line')).append($(input));
            $('#cart_' + $(this).attr('data-line')).submit();
        });

    });
</script>

<?= view('partial/footer') ?>
