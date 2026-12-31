<?php
/**
 * @var string $sale_id_num
 * @var bool $print_after_sale
 * @var string $customer_info
 * @var string $company_info
 * @var string $invoice_number
 * @var string $transaction_date
 * @var float $total
 * @var bool $include_hsn
 * @var string $discount
 * @var array $cart
 * @var float $subtotal
 * @var array $taxes
 * @var array $payments
 * @var float $amount_change
 * @var string $barcode
 * @var int $sale_id
 * @var array $config
 */
?>

<?= view('partial/header') ?>

<?php
if (isset($error_message)) {
    echo '<div class="alert alert-dismissible alert-danger">' . $error_message . '</div>';
    exit;
}
?>

<?php if (!empty($customer_email)): ?>
    <script type="text/javascript">
        $(document).ready(function() {
            const send_email = function() {
                $.get('<?= site_url() . "sales/sendPdf/$sale_id_num" ?>',
                    function(response) {
                        $.notify({
                            message: response.message
                        }, {
                            type: response.success ? 'success' : 'danger'
                        });
                    }, 'json'
                );
            };

            $("#show_email_button").click(send_email);

            <?php if (!empty($email_receipt)): ?>
                send_email();
            <?php endif; ?>
        });
    </script>
<?php endif; ?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale, 'selected_printer' => 'invoice_printer']) ?>

<div class="print_hide" id="control_buttons" style="text-align: right;">
    <a href="javascript:printdoc();">
        <div class="btn btn-info btn-sm" id="show_print_button"><?= '<span class="glyphicon glyphicon-print">&nbsp;</span>' . lang('Common.print') ?></div>
    </a>
    <?php
    /* This line will allow to print and go back to sales automatically.
     * echo anchor('sales', '<span class="glyphicon glyphicon-print">&nbsp;</span>' . lang('Common.print'), ['class' => 'btn btn-info btn-sm', 'id' => 'show_print_button', 'onclick' => 'window.print();'));
     */
?>
    <?php if (isset($customer_email) && !empty($customer_email)): ?>
        <a href="javascript:void(0);">
            <div class="btn btn-info btn-sm" id="show_email_button"><?= '<span class="glyphicon glyphicon-envelope">&nbsp;</span>' . lang('Sales.send_invoice') ?></div>
        </a>
    <?php endif; ?>
    <?= anchor("sales", '<span class="glyphicon glyphicon-shopping-cart">&nbsp;</span>' . lang('Sales.register'), ['class' => 'btn btn-info btn-sm', 'id' => 'show_sales_button']) ?>
    <?= anchor("sales/manage", '<span class="glyphicon glyphicon-list-alt">&nbsp;</span>' . lang('Sales.takings'), ['class' => 'btn btn-info btn-sm', 'id' => 'show_takings_button']) ?>
</div>

<?php $taxDocument=false; $isInvoice=true; ?>
<?php
// Render the recorded figures without recomputing the accounting totals.
$rows = array_values(array_filter($cart ?? [], static fn($r) => (int)($r['print_option'] ?? PRINT_YES) === PRINT_YES));
$isReturn = (float)($total ?? 0) < 0 || ($rows && !array_filter($rows, static fn($r) => (float)$r['quantity'] > 0));
$docTitle = $isReturn ? 'مرتجع مبيعات' : ($taxDocument ? 'فاتورة ضريبية' : 'فاتورة مبيعات');
$fmt = static fn($value) => esc(to_currency((string)$value));
$shown = static fn($value) => esc(to_currency((string)($isReturn ? abs((float)$value) : $value)));
// The totals still use the configured currency formatter. Use the same precision on each line.
$digits = max(0,(int)($config['currency_decimals'] ?? 2));
$plain = static function ($value) use ($digits) {
    $n = number_format((float)$value, $digits, '.', ',');
    return $digits ? rtrim(rtrim($n, '0'), '.') : $n;
};
// Only suppress the exact sample values shipped with the default store.
$receiptPhone = trim((string)($config['phone'] ?? ''));
$receiptCompany = (string)($company_info ?? '');
if ($receiptPhone === '555-555-5555') {
    $receiptPhone = '';
    $receiptCompany = implode("\n", array_filter(
        preg_split('/\r\n|\n|\r/', $receiptCompany),
        static fn($line) => trim($line) !== '555-555-5555'
    ));
}
$receiptPolicy = (string)($config['return_policy'] ?? '');
if (trim($receiptPolicy) === 'Test') $receiptPolicy = '';
$ref = (string)($sale_id ?? ('POS '.($sale_id_num ?? '')));
$cashierName = is_string($employee ?? null) ? trim($employee) : '';
$initialPaper = $isInvoice ? 'A4' : (($template ?? '')==='receipt_58mm' ? '58' : '80');
?>
<style>
.ps-slip{--cols:minmax(0,1fr) 16% 21% 23%;font:14px/1.3 Tahoma,Arial,sans-serif;text-align:right;direction:rtl;color:#132d36;margin:18px auto;background:white;padding:16px;box-shadow:0 3px 20px #1232;box-sizing:border-box;width:375px;max-width:100%;overflow-wrap:anywhere}
.ps-slip *{box-sizing:border-box;line-height:inherit;letter-spacing:normal;float:none;white-space:normal}
.ps-slip[data-size="58"]{width:260px;font-size:13px;--cols:minmax(0,1fr) 19% 21% 23%}
.ps-slip[data-size="80"]{--cols:minmax(0,1fr) 16% 20% 21%}
.ps-slip[data-size="A4"]{width:810px;padding:32px;font-size:15px;--cols:minmax(0,1fr) 15% 18% 19%}
.ps-slip[data-size="A4"][data-codes="1"]{--cols:minmax(0,1fr) 21% 13% 15% 17%}
.ps-slip .ps-brand{text-align:center;padding-bottom:.26em;border-bottom:1.5px solid;break-inside:avoid}
.ps-slip .ps-brand img{display:block;margin:0 auto .2em;max-width:42%;max-height:11mm;object-fit:contain}
.ps-slip .ps-name{font-size:1.28em;font-weight:bold;line-height:1.28}
.ps-slip .ps-contact{display:flex;flex-wrap:wrap;justify-content:center;gap:0 .7em;font-size:.94em}
.ps-slip .ps-pair{display:flex;align-items:baseline;justify-content:space-between;gap:.4em;break-inside:avoid}
.ps-slip .ps-pair>*{min-width:0}
.ps-slip .ps-pair>:last-child{text-align:left}
.ps-slip .ps-title{font-size:1.04em;font-weight:bold;padding-top:.16em}
.ps-slip .ps-meta{padding-bottom:.28em;break-inside:avoid;break-after:avoid}
.ps-slip .ps-people{display:flex;flex-wrap:wrap;justify-content:space-between;gap:0 .7em}
.ps-slip .ps-people>span{min-width:0}
.ps-slip .ps-items{width:100%;max-width:100%;margin:0!important;padding:0;table-layout:fixed;border-spacing:0;border-collapse:collapse;background:white;font:inherit;direction:rtl;color:inherit}
.ps-slip .ps-items thead{display:table-header-group}
.ps-slip .ps-items tr,.ps-slip .ps-product,.ps-slip .ps-heading{break-inside:avoid;page-break-inside:avoid}
.ps-slip .ps-items td,.ps-slip .ps-items th{padding:0!important;margin:0;border:0;font:inherit;vertical-align:middle;background:none!important}
.ps-slip .ps-items th{border-block:1.5px solid}
.ps-slip .ps-items td{border-bottom:1px dotted #aaa}
.ps-slip .ps-items tr:last-child td{border-bottom:1.5px solid}
.ps-slip .ps-heading,.ps-slip .ps-product{display:grid;grid-template-columns:var(--cols);align-items:center;direction:rtl;text-align:center;font-variant-numeric:tabular-nums}
.ps-slip .ps-heading{font-size:.95em;font-weight:bold;padding:.24em 0;break-after:avoid}
.ps-slip .ps-product{padding:.18em 0}
.ps-slip .ps-product>*,.ps-slip .ps-heading>*{min-width:0}
.ps-slip .ps-product>:first-child,.ps-slip .ps-heading>:first-child{text-align:right;padding-left:2px}
.ps-slip .ps-product>:last-child,.ps-slip .ps-heading>:last-child{text-align:left}
.ps-slip .sold-name,.ps-slip .sold-qty{font-size:1em;font-weight:bold}
.ps-slip .ps-sub{display:block;font-size:.92em}
.ps-slip .ps-note{font-size:.94em}
.ps-slip .ps-code-col,.ps-slip .ps-item-no,.ps-slip .ps-full{display:none}
.ps-slip[data-size="A4"] .ps-full{display:inline}
.ps-slip[data-size="A4"][data-codes="1"] .ps-code-col{display:block}
.ps-slip[data-size="80"][data-codes="1"] .ps-item-no{display:block;font-size:.92em}
.ps-slip .ps-measure{font-size:.89em}
.ps-slip .ps-amount,.ps-slip .sold-qty,.ps-slip .ps-code-col,.ps-slip .ps-item-no{direction:ltr;unicode-bidi:isolate}
.ps-slip .ps-amount{padding-inline-start:1px}
.ps-slip[data-size="58"] .ps-w58,.ps-slip[data-size="80"] .ps-w80,.ps-slip[data-size="A4"] .ps-wa4{grid-template-columns:28% 34% 38%;row-gap:.06em}
.ps-slip[data-size="58"] .ps-w58>:first-child,.ps-slip[data-size="80"] .ps-w80>:first-child,.ps-slip[data-size="A4"] .ps-wa4>:first-child{grid-column:1/-1}
.ps-slip[data-size="A4"] .ps-wa4 .ps-code-col{grid-column:1/-1;text-align:right}
.ps-slip .ps-end{margin:.28em 0;break-inside:avoid}
.ps-slip .ps-grand{font-size:1.1em;font-weight:bold;border-bottom:1.5px solid;padding:.2em 0;margin:.12em 0 .22em}
.ps-slip .ps-pair+.ps-grand{border-top:1.5px solid}
.ps-slip .ps-sign{break-inside:avoid;text-align:center;font-size:.92em;padding-top:.25em;border-top:1px dashed}
.ps-slip .ps-code img,.ps-slip .ps-code svg{display:block;width:auto;max-width:94%;height:auto;margin:.25em auto}
.ps-slip .ps-code{font-size:1em;font-weight:bold}
.ps-slip[data-size="A4"] .ps-end{width:52%;margin-right:auto}
.ps-slip[data-size="A4"] .ps-meta{display:grid;grid-template-columns:1fr 1fr;column-gap:2em;row-gap:.14em;padding:.42em 0}
.ps-slip[data-size="A4"] .ps-title{padding:0;grid-column:span 2;font-size:1.12em}
.ps-slip[data-size="A4"] .ps-people{display:contents}
.ps-slip[data-size="A4"] .ps-product{padding:.24em 0}
.ps-slip[data-size="A4"] .ps-heading{padding:.35em 0;font-size:1em}
.ps-slip[data-size="A4"] .ps-sign{display:flex;align-items:center;justify-content:space-between;gap:1.5em}
.ps-slip[data-size="A4"] .ps-sign>div:first-child{text-align:right}
.ps-slip[data-size="A4"] .ps-code{flex-shrink:0;max-width:42%}
.ps-slip .ps-heading>span{white-space:nowrap}
.ps-slip[data-size="58"] .ps-article,.ps-slip .ps-id58{display:none}
.ps-slip[data-size="58"][data-codes="1"] .ps-id58{display:block;grid-column:1/-1;grid-row:3;direction:ltr;text-align:right;font-size:.95em}
.ps-slip[data-size="58"] .ps-amount{padding-inline-start:0}
@media print{
 html,body,body .wrapper,body .wrapper .container,body .wrapper .row{margin:0!important;padding:0!important;width:100%!important;max-width:100%!important;min-width:0!important;height:auto!important;min-height:0!important;overflow:visible!important}
 /* The navigation also has .container. Never force hidden containers into print. */
 body .wrapper{display:block!important}
 body .wrapper .pos-nav,body .wrapper .hidden-print,#pos-command{display:none!important}
 body .ps-slip a[href]::after,body .ps-slip abbr[title]::after{content:none!important}
 .print_hide,.pos-nav,.navbar,.topbar,#menubar,#footer,#control_buttons,.modal,.alert,.notifyjs-corner,.wrapper:after,.container:before,.row:before{display:none!important}
 body .ps-slip,body .ps-slip *{visibility:visible!important;overflow:visible!important;color:#000!important;text-shadow:none!important;box-shadow:none!important}
 body .ps-slip{font-family:Tahoma,Arial,sans-serif!important;width:72mm!important;font-size:10pt!important;max-width:100%!important;margin:0 auto!important;padding:0!important}
 body .ps-slip[data-size="58"]{width:48mm!important;font-size:8.5pt!important}
 body .ps-slip[data-size="A4"]{width:188mm!important;font-size:11pt!important}
 body .ps-slip .ps-items th,body .ps-slip .ps-items td{font-size:inherit!important}
}

</style>
<section class="ps-slip" data-codes="<?= $isInvoice ? 1 : 0 ?>" data-size="<?= $initialPaper ?>" dir="rtl" lang="ar">
  <div class="ps-brand">
    <?php
    require_once __DIR__.'/../../Libraries/StoreBrand.php';
    \App\Libraries\StoreBrand::receipt($config);
    ?>
    <?php if ($isInvoice && trim($receiptCompany) !== ''): ?><?= nl2br(esc($receiptCompany)) ?>
    <?php else: ?><div class="ps-contact"><span><?= nl2br(esc($config['address']??'')) ?></span>
    <?php if($receiptPhone !== ''): ?><bdi dir="ltr"><?= esc($receiptPhone) ?></bdi><?php endif ?></div>
    <?php if(!empty($config['tax_id'])): ?><div>الرقم الضريبي <?= esc($config['tax_id']) ?></div><?php endif ?>
    <?php endif ?>
  </div>
  <div class="ps-meta">
    <div class="ps-pair ps-title"><span><?= $docTitle ?></span><bdi dir="ltr"><?= esc($ref) ?></bdi></div>
    <?php if(!empty($invoice_number)): ?><div class="ps-pair"><span>رقم الفاتورة</span><bdi><?= esc($invoice_number) ?></bdi></div><?php endif ?>
    <div class="ps-pair"><span>التاريخ</span><bdi dir="ltr"><?= esc($transaction_time ?? $transaction_date ?? '') ?></bdi></div>
    <div class="ps-people">
      <?php if($cashierName!==''): ?><span>الكاشير <bdi><?= esc($cashierName) ?></bdi></span><?php endif ?>
      <span>العميل <bdi><?= nl2br(esc($isInvoice && !empty($customer_info) ? $customer_info : (trim((string)($customer??''))?:'غير مسجّل'))) ?></bdi></span>
    </div>
  </div>
  <table class="ps-items" aria-label="أصناف الفاتورة">
    <thead><tr><th><div class="ps-heading"><span>الصنف</span><span class="ps-code-col">الباركود</span><span><span class="ps-article">ال</span>كمية</span><span>سعر<span class="ps-full"> الوحدة</span></span><span><span class="ps-article">ال</span>إجمالي</span></div></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $index=>$r):
        $q=(float)$r['quantity'];
        $fraction=$q!=floor($q);
        $qtyText=rtrim(rtrim(number_format(abs($q),3,'.',''),'0'),'.');
        $itemName=trim((string)($r['name']??'')) ?: (string)($r['item_name']??$r['item_number']??'صنف');
        $lineNet=$r['discounted_total']??$r['total'];
        $lineOff=abs((float)$r['total']-(float)$lineNet);
        $priceText=$plain($r['price']);
        $netText=$plain($isReturn?abs((float)$lineNet):$lineNet);
        $amountWidth=max(strlen($priceText),strlen($netText));
        $qtyWidth=strlen($qtyText)+(!$isReturn&&$q<0?1:0);
        $extra=($amountWidth>5||$qtyWidth>5?' ps-w58':'').($amountWidth>6||$qtyWidth>5?' ps-w80':'').($amountWidth>11||$qtyWidth>9?' ps-wa4':'');
        $idText=trim((string)($r['item_number']??''));
    ?>
    <tr><td>
    <div class="ps-product<?= $extra ?>">
      <div>
        <strong class="sold-name"><?= esc($itemName) ?></strong>
        <?php if($idText!==''): ?><bdi class="ps-item-no" dir="ltr"><?= esc($idText) ?></bdi><?php endif ?>
        <?php if(!empty($r['attribute_values'])): ?><span class="ps-sub"><?= esc($r['attribute_values']) ?></span><?php endif ?>
        <?php if(!empty($config['receipt_show_description'])&&!empty($r['description'])): ?><span class="ps-sub"><?= esc($r['description']) ?></span><?php endif ?>
        <?php if(!empty($config['receipt_show_serialnumber'])&&!empty($r['serialnumber'])): ?><span class="ps-sub">تسلسلي <?= esc($r['serialnumber']) ?></span><?php endif ?>
        <?php if(!empty($include_hsn)&&!empty($r['hsn_code'])): ?><span class="ps-sub">HSN <?= esc($r['hsn_code']) ?></span><?php endif ?>
        <?php if(!empty($config['receipt_show_tax_ind'])&&!empty($r['taxed_flag'])): ?><span class="ps-sub"><?= esc($r['taxed_flag']) ?></span><?php endif ?>
        <?php if($lineOff>=0.005): ?><span class="ps-sub">خصم <?= esc($plain($lineOff)) ?></span><?php endif ?>
      </div>
      <?php if($idText!==''): ?><bdi class="ps-id58" dir="ltr"><?= esc($idText) ?></bdi><?php endif ?>
      <bdi class="ps-code-col" dir="ltr"><?= esc($idText) ?></bdi>
      <span><bdi class="sold-qty" dir="ltr"><?= !$isReturn&&$q<0?'−':'' ?><?= $qtyText ?></bdi><?php if($fraction||!empty($r['by_weight'])): ?> <span class="ps-measure">كجم</span><?php endif ?></span>
      <bdi class="ps-amount" dir="ltr"><?= esc($priceText) ?></bdi>
      <bdi class="ps-amount" dir="ltr"><b><?= esc($netText) ?></b></bdi>
    </div>
    </td></tr>
    <?php endforeach ?>
    </tbody>
  </table>
  <div class="ps-end">
    <?php if(abs((float)($discount??0))>=.005): ?>
      <?php if(isset($prediscount_subtotal)): ?><div class="ps-pair"><span>قبل الخصم</span><bdi><?= $shown($prediscount_subtotal) ?></bdi></div><?php endif ?>
      <div class="ps-pair"><span>إجمالي الخصم</span><bdi><?= $fmt(abs((float)$discount)) ?></bdi></div>
    <?php endif ?>
    <?php if(($isInvoice||!empty($config['receipt_show_taxes'])) && !empty($taxes)): ?>
      <?php if(isset($subtotal)): ?><div class="ps-pair"><span>المجموع الفرعي</span><bdi><?= $shown($subtotal) ?></bdi></div><?php endif ?>
      <?php foreach($taxes as $tax): ?><div class="ps-pair"><span><?= esc($tax['tax_group']) ?> <?= (float)$tax['tax_rate'] ?>%</span><bdi><?= esc(to_currency_tax((string)($isReturn?abs((float)$tax['sale_tax_amount']):$tax['sale_tax_amount']))) ?></bdi></div><?php endforeach ?>
    <?php endif ?>
    <div class="ps-pair ps-grand"><span><?= $isReturn?'إجمالي المرتجع':'الإجمالي النهائي' ?></span><bdi><?= $shown($total) ?></bdi></div>
    <?php $gift=false; foreach(($payments??[]) as $pay):
        $method=explode(':',(string)$pay['payment_type'],2)[0];
        if($method===lang('Sales.giftcard'))$gift=true;
        if((float)$pay['payment_amount']==0)continue;
    ?>
    <div class="ps-pair"><span><?= $isReturn?'ردّ · ':'' ?><?= esc($method) ?></span><bdi><?= $shown($pay['payment_amount']) ?></bdi></div>
    <?php endforeach ?>
    <?php if($gift&&isset($cur_giftcard_value)): ?><div class="ps-pair"><span>رصيد البطاقة</span><bdi><?= $fmt($cur_giftcard_value) ?></bdi></div><?php endif ?>
    <?php if(isset($amount_change) && (!$isReturn || abs((float)$amount_change)>=.005)): ?>
      <div class="ps-pair"><b><?= $amount_change<0?'المتبقي على العميل':'الباقي للعميل' ?></b><bdi><?= $fmt(abs((float)$amount_change)) ?></bdi></div>
    <?php endif ?>
  </div>
  <div class="ps-sign">
    <div>
    <?php if($isInvoice): ?><div><?= nl2br(esc($config['payment_message']??'')) ?></div><div><?= nl2br(esc(trim((string)($comments??''))?:($config['invoice_default_comments']??''))) ?></div><?php endif ?>
    <?php if(trim($receiptPolicy) !== ''): ?><div><?= nl2br(esc($receiptPolicy)) ?></div><?php endif ?>
    <strong>شكرًا لزيارتكم</strong>
    </div>
    <?php if(!empty($barcode)): ?><div class="ps-code"><?= $barcode ?></div><?php endif ?>
  </div>
</section>
<script>
(function(){
 const ticket=document.currentScript.previousElementSibling,base=ticket.dataset.size;
 const page=document.createElement('style'); document.head.append(page);
 const label=document.createElement('label'),codes=document.createElement('input');
 label.className='print_hide';label.dir='rtl';label.style.cssText='margin:6px 10px;cursor:pointer';
 codes.type='checkbox';codes.id='ps-show-codes';
 label.append(codes,document.createTextNode(' باركود كل صنف'));
 const flag=()=>ticket.dataset.size==='A4'?'pos-codes-sheet':'pos-codes-roll';
 const applyCodes=()=>{ticket.dataset.codes=codes.checked?'1':'0'};
 codes.onchange=()=>{applyCodes();try{localStorage.setItem(flag(),ticket.dataset.codes)}catch(e){}};
 function size(v){
   const current=['58','80','A4'].includes(v)?v:base;
   ticket.dataset.size=current;
   let preference=null;
   try{preference=localStorage.getItem(flag())}catch(e){}
   codes.checked=preference===null?current==='A4':preference==='1';
   applyCodes();
   page.textContent=current==='A4'?'@page{size:A4 portrait;margin:10mm}':'@page{size:auto;margin:0}';
 }
 try{size(localStorage.getItem('pos-paper-width'))}catch(e){size(base)}
 function bind(){
   const bar=document.getElementById('control_buttons');
   if(bar)bar.append(label);
   const picker=document.getElementById('paper-mm');
   if(picker){size(picker.value);picker.addEventListener('change',()=>size(picker.value))}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bind);else bind();
})();
</script>

<script type="text/javascript">
    $(window).on("load", function() {
        // Install firefox addon in order to use this plugin
        if (window.jsPrintSetup) {
            <?php if (!$config['print_header']) { ?>
                // Set page header
                jsPrintSetup.setOption('headerStrLeft', '');
                jsPrintSetup.setOption('headerStrCenter', '');
                jsPrintSetup.setOption('headerStrRight', '');
            <?php } ?>

            <?php if (!$config['print_footer']) { ?>
                // Set empty page footer
                jsPrintSetup.setOption('footerStrLeft', '');
                jsPrintSetup.setOption('footerStrCenter', '');
                jsPrintSetup.setOption('footerStrRight', '');
            <?php } ?>
        }
    });
</script>

<?= view('partial/footer') ?>
