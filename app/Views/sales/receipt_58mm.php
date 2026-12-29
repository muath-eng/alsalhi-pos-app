<?php
/**
 * @var string $transaction_time
 * @var int $sale_id
 * @var string $employee
 * @var float $discount
 * @var array $cart
 * @var float $subtotal
 * @var array $taxes
 * @var float $total
 * @var array $payments
 * @var float $amount_change
 * @var string $barcode
 * @var array $config
 */
?>
<?php $receiptFontSize = $config['receipt_font_size'] ?? null; ?>
<div id="receipt_wrapper_58" class="receipt_wrapper_58"
    <?php if (is_numeric($receiptFontSize) && (float) $receiptFontSize >= 0) { ?>
        style="font-size: <?= (float) $receiptFontSize ?>px;"
    <?php } ?>>
    <div class="receipt">
        <div class="center_58">
        	<?php if($config['company_logo'] != '') { ?>
                <div id="company_name">
                    <img id="image" src="<?= base_url('uploads/' . esc($config['company_logo'], 'url')) ?>" alt="company_logo" />
                </div>
            <?php } ?>
            <strong><?= esc($config['company']) ?></strong><br>
            <?= nl2br(esc($config['address'])) ?><br>
            <?= esc($config['phone']) ?><br>
            <?= lang('Sales.receipt') ?><br>
            <?= esc($transaction_time) ?><br>
        </div>
        <br/>
        <div id="receipt_general_info">
            <?php if(isset($customer)) { ?>
                <div id="customer"><?= lang('Customers.customer') . esc(": $customer") ?></div>
            <?php } ?>
    
            <div id="sale_id"><?= lang('Sales.id') . esc(": $sale_id") ?></div>
    
            <?php if(!empty($invoice_number)) { ?>
                <div id="invoice_number"><?= lang('Sales.invoice_number') . ": " . esc($invoice_number) ?></div>
            <?php } ?>
    
            <div id="employee"><?= lang('Employees.employee') . esc(": $employee") ?></div>
        </div>
		<br/>
        <style>
.sold-name,.sold-qty{font-weight:700!important;color:#111!important;white-space:normal!important;overflow-wrap:anywhere;line-height:1.55}
@media print{#receipt_wrapper,#receipt_items,.items_58{max-width:100%!important;margin:auto!important} #receipt_items,.items_58{width:100%!important}#receipt_items td,.items_58 td,#items td.item-name{white-space:normal!important;overflow:visible!important;height:auto!important;overflow-wrap:anywhere}#receipt_items tr,#items tr,.items_58 tr{break-inside:avoid}.sold-name,.sold-qty{font-size:11pt!important;visibility:visible!important}}
</style>
<?php if (count($cart) && (float)current($cart)['quantity']<0): ?><div style="text-align:center;font-weight:bold;border:1px solid;padding:4px">مرتجع مبيعات · الكمية المرتجعة</div><?php endif ?>
<table class="items_58">
            <?php foreach($cart as $item): ?>
            
            <tr>
                <td colspan="2" dir="rtl"><strong dir="auto" class="sold-name"><?= esc(trim($item['name'].' '.($item['attribute_values']??''))) ?></strong></td>
            </tr>
            <tr>
                <td>الكمية <b class="sold-qty" dir="ltr"><?= ((float)$item['quantity']!=(int)$item['quantity']?\App\Libraries\StoreOps::formatKg(abs((float)$item['quantity'])):to_quantity_decimals((string)abs((float)$item['quantity']))) ?></b> × <?= to_currency($item['price']); ?></td>
                <td style="text-align: right;"><?= to_currency($item[($config['receipt_show_total_discount'] ? 'total' : 'discounted_total')]) ?></td>
            </tr>
            <?php if($config['receipt_show_serialnumber'] && !empty($item['serialnumber'])) { ?>
            	<tr>
                	<td>&nbsp;&nbsp;<?= esc($item['serialnumber']) ?></td>
               	</tr>
            <?php } ?>
            <?php if($item['discount'] > 0) { ?>
                <tr>
                    <?php
                    if($item['discount_type'] == FIXED) { ?>
                        <td class="discount">&nbsp;&nbsp;<?= to_currency($item['discount']) . " " . lang('Sales.discount') ?></td>
                    <?php } elseif($item['discount_type'] == PERCENT) { ?>
                        <td class="discount">&nbsp;&nbsp;<?= to_decimals($item['discount']) . " " . lang('Sales.discount_included') ?></td>
                    <?php }?>
                    <td class="total-value"><?= to_currency($item['discounted_total']) ?></td>
                </tr>
            <?php } ?>
            
            <?php endforeach; ?>
        </table>

        <div class="totals_58">
        	<?php if($config['receipt_show_total_discount'] && $discount > 0) { ?>
            	<div><?= lang('Sales.sub_total') ?>&nbsp;<?= to_currency($prediscount_subtotal) ?></div>
            	<div><?= lang('Sales.discount') ?>: <?= to_currency($discount * -1) ?></div>
            <?php } ?>
       </div>
       <div class="totals_58"> 	
           	<?php if($config['receipt_show_taxes']) { ?>
                <div><?= lang('Sales.sub_total') ?> <?= to_currency($subtotal) ?></div>
                <?php foreach($taxes as $tax_group_index => $tax) { ?>
                	<div><?= (float)$tax['tax_rate'] . '% ' . $tax['tax_group'] ?>: <?= to_currency_tax($tax['sale_tax_amount']) ?></div>
                <?php } ?>
            <?php } ?>
       
            <div><?= lang('Sales.total') ?>: <?= to_currency($total); ?></div>
           	<?php
                $only_sale_check = false;
                $show_giftcard_remainder = false;
                foreach($payments as $payment_id => $payment) {
                    $only_sale_check |= $payment['payment_type'] == lang('Sales.check');
                    $splitpayment = explode(':', $payment['payment_type']);
                    $show_giftcard_remainder |= $splitpayment[0] == lang('Sales.giftcard');
            ?>
            	    <div><?= $splitpayment[0] ?>: <?= to_currency( $payment['payment_amount'] * -1 ) ?></div>
            <?php } ?>
            
            <?php if(isset($cur_giftcard_value) && $show_giftcard_remainder) { ?>
            	<div><?= lang('Sales.giftcard_balance') ?>: <?= to_currency($cur_giftcard_value) ?></div>
            <?php } ?>
            
            <div><?= lang($amount_change >= 0 ? ($only_sale_check ? 'Sales.check_balance' : 'Sales.change_due') : 'Sales.amount_due') ?>: <?= to_currency($amount_change); ?></div>
        </div>

        <div class="center footer">
           
        </div>
    </div>
 </div>
