<?= view('partial/header') ?>
<style>
.mkt{direction:rtl;font:15px/1.7 Tahoma,Arial;color:#173550;margin:0 auto 60px;padding:0 12px}.mkt h2,.mkt h3{font-weight:bold;font-size:21px}.mkt .tiles,.mkt form{display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin:16px 0}.mkt .tiles div{flex:1 0 145px;background:#eff6fa;border-radius:8px;padding:14px;border-top:3px solid #147768}.mkt b{display:block;font-size:19px;font-variant-numeric:tabular-nums}.mkt section{padding:14px;border:1px solid #dae4eb;border-radius:10px;margin:14px 0}.mkt th,.mkt td{text-align:right}.mkt .loss{color:#a33227}.mkt caption{color:#18445b}.mkt .amt{direction:ltr;unicode-bidi:isolate}
@media print{.navbar,.topbar,#footer,.mkt form,.hidden-print{display:none!important}.mkt section{break-inside:auto}.mkt tr{break-inside:avoid}.table-responsive{overflow:visible!important}}
</style>
<div class="mkt" id="market-finance">
<h2>الصندوق والأرباح والديون</h2>
<p>من <?= esc($a) ?> إلى <?= esc($b) ?> · جميع نقاط البيع بالتوقيت المضبوط في النظام</p>
<?php foreach(['error'=>'danger','message'=>'success'] as $key=>$style): if($msg=session()->getFlashdata($key)): ?><div class="alert alert-<?= $style ?>"><?= esc($msg) ?></div><?php endif; endforeach ?>
<form method="get" action="<?= site_url('account_ledger') ?>">
<input type="hidden" name="panel" value="finance">
<label>من<input class="form-control" type="date" name="from" value="<?= esc($a) ?>" required></label>
<label>إلى<input class="form-control" type="date" name="to" value="<?= esc($b) ?>" required></label>
<button class="btn btn-primary">عرض الفترة</button>
<a class="btn btn-default" href="<?= site_url('account_ledger') ?>?panel=finance">اليوم</a>
<button id="cash-print" class="btn btn-success" type="button">طباعة حركة الصندوق</button>
<button class="btn btn-default" type="button" onclick="document.body.classList.remove('cash-only');window.print()">طباعة التقرير</button>
<a class="btn btn-info" href="<?= site_url('account_ledger') ?>">دفاتر الحسابات</a>
<a class="btn btn-primary" href="<?= site_url('receivings/freight') ?>">سند صرف · النقل والمواصلات</a>
<a class="btn btn-default" href="<?= site_url('expenses') ?>">تسجيل مصروف</a>
<a class="btn btn-default" href="<?= site_url('reports') ?>">تقارير المخزون والفواتير</a>
</form>
<?php
$incoming=$outgoing=[];
foreach ($rows as $r) {
 if ($r[2]>0) $incoming[]=$r; else $outgoing[]=$r;
}
$balance=bcadd($previous,$net,2);
$periodName=$a===$b?'اليوم':'الفترة';
?>
<style>
#cash-sheet{direction:rtl;color:#183b47;background:white;border-radius:9px;padding:18px;border:1px solid #ccd9dc}
#cash-sheet table{width:100%;table-layout:fixed;font-size:14px;border-collapse:collapse}
#cash-sheet td,#cash-sheet th{padding:7px;border:1px solid #bfced3;overflow-wrap:anywhere;text-align:right}
#cash-sheet thead tr:first-child th{background:#e4f4f0;text-align:center;font-size:16px;color:#146153}
#cash-sheet thead tr:first-child th+th{background:#fbede3;color:#8b4014}
#cash-sheet h3{text-align:center;margin:5px 0}#cash-sheet .balances{margin:15px auto 0;width:75%;break-inside:avoid}
#cash-sheet .balances tr:last-child{font-weight:bold;background:#e6f3f8;font-size:16px}
@media print{body.cash-only #market-finance>:not(#cash-sheet),body.cash-only #menubar,body.cash-only #footer,body.cash-only .pos-nav,body.cash-only .topbar{display:none!important}
body.cash-only #cash-sheet{padding:0;border:0}body.cash-only #cash-sheet table{font-size:10pt}body.cash-only #cash-sheet th,body.cash-only #cash-sheet td{border:1px solid #666;color:black;padding:5px}
body.cash-only #cash-sheet thead{display:table-header-group}body.cash-only #market-finance{margin:0;padding:0;width:100%}}
</style>
<div id="cash-sheet">
<h3>كشف حركة الصندوق النقدية</h3>
<p style="text-align:center"><?= esc($config['company']??'') ?> · من <bdi><?= esc($a) ?></bdi> إلى <bdi><?= esc($b) ?></bdi></p>
<table>
<colgroup><?php for($i=0;$i<2;$i++): ?><col style="width:14%"><col style="width:21%"><col style="width:15%"><?php endfor ?></colgroup>
<thead><tr><th colspan="3">المبيعات والمقبوضات والإيرادات</th><th colspan="3">المصروفات والمدفوعات</th></tr>
<tr><?php for($i=0;$i<2;$i++): ?><th>التاريخ</th><th>البيان</th><th>المبلغ</th><?php endfor ?></tr></thead>
<tbody>
<?php if(!$rows): ?><tr><td colspan="6">لا توجد حركة نقدية في الفترة المحددة</td></tr><?php endif ?>
<?php for($i=0;$i<max(count($incoming),count($outgoing));$i++): ?><tr>
<?php foreach([$incoming[$i]??null,$outgoing[$i]??null] as $r): ?>
<td dir="ltr"><?= $r?esc(substr($r[0],0,10)):'' ?></td><td><?= $r?esc($r[1]):'' ?></td><td><bdi><?= $r?esc(to_currency(ltrim((string)$r[2],'-'))):'' ?></bdi></td>
<?php endforeach ?></tr><?php endfor ?>
</tbody></table>
<table class="balances"><tbody>
<?php foreach(['الرصيد السابق'=>$previous,'إجمالي المقبوضات خلال '.$periodName=>$in,'إجمالي المصروفات والمدفوعات خلال '.$periodName=>$out,'الرصيد المتبقي'=>$balance] as $label=>$amount): ?>
<tr><th><?= esc($label) ?></th><td data-value="<?= esc($amount) ?>"><bdi><?= esc(to_currency($amount)) ?></bdi></td></tr>
<?php endforeach ?></tbody></table>
<small><?= esc($openingSource) ?> · يشمل النقد فقط، وتظهر المرتجعات بحسب اتجاه الدفع.</small>
</div>
<script>
(()=>{
const form=document.querySelector('#market-finance form[method=get]');
function printCash(){document.body.classList.add('cash-only');window.print()}
window.addEventListener('afterprint',()=>document.body.classList.remove('cash-only'));
form.querySelector('#cash-print').onclick=()=>{
 if(!form.reportValidity())return;
 if(form.elements.from.value==='<?= esc($a) ?>'&&form.elements.to.value==='<?= esc($b) ?>')return printCash();
 const u=new URL(form.action);u.search=new URLSearchParams(new FormData(form));u.searchParams.set('printcash','1');location.assign(u);
};
const u=new URL(location.href);
if(u.searchParams.has('printcash')){u.searchParams.delete('printcash');history.replaceState(null,'',u);window.addEventListener('load',printCash)}
})();
</script>

<div class="tiles">
<?php foreach(['المقبوضات النقدية'=>$in,'المدفوعات النقدية'=>$out,'صافي حركة النقد'=>$net,'صافي الربح التقديري'=>$profit] as $label=>$val): ?>
<div><?= esc($label) ?><b class="<?= $val<0?'loss':'' ?>"><?= esc(to_currency($val)) ?></b></div>
<?php endforeach ?>
</div>
<section class="hidden-print">
<h3>حركة نقدية جديدة</h3>
<form method="post" action="<?= site_url('account_ledger/save') ?>">
<?= csrf_field() ?><input type="hidden" name="panel" value="finance">
<input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>">
<label>الحركة<select class="form-control" name="kind"><?php foreach(\App\Libraries\MarketBook::CASH as $k=>$label): ?><option value="<?= $k ?>"><?= esc($label) ?></option><?php endforeach ?></select></label>
<label>التاريخ<input type="date" name="day" class="form-control" value="<?= date('Y-m-d') ?>" required></label>
<label>المبلغ<input class="form-control" name="amount" type="number" min="0.01" step="0.01" required></label>
<label>البيان<input class="form-control" name="note" maxlength="160" required></label>
<button class="btn btn-primary">تسجيل الحركة</button>
</form>
<p>سجّل المبيعات والمشتريات والمصروفات وحركات الحسابات من شاشاتها فقط. تُحتسب تلقائيًا هنا حسب طريقة الدفع.</p>
</section>
<section>
<h3>مطابقة الصندوق اليومية</h3>
<?php if($a===$b && $a<=date('Y-m-d')): ?>
<form method="post" action="<?= site_url('account_ledger/save') ?>" id="cash-compare">
<?= csrf_field() ?><input type="hidden" name="panel" value="finance"><input type="hidden" name="kind" value="close"><input type="hidden" name="day" value="<?= esc($a) ?>"><input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>"><input type="hidden" name="net" value="<?= esc($net) ?>">
<label>رصيد بداية اليوم<input class="form-control" name="opening" value="<?= esc($previous) ?>" type="number" min="0" step="0.01" required></label>
<label>العدّ الفعلي<input class="form-control" name="amount" type="number" min="0" step="0.01" required></label>
<label>ملاحظة<input class="form-control" name="note" maxlength="160"></label>
<button class="btn btn-success">حفظ مطابقة <?= esc($a) ?></button>
<output id="difference" aria-live="polite"></output>
</form>
<script>
document.querySelector('#cash-compare').addEventListener('input',function(){
 const f=this.elements, expected=Number(f.opening.value)+Number(f.net.value);
 document.querySelector('#difference').textContent='المتوقع '+expected.toFixed(2)+' · الفرق '+(Number(f.amount.value)-expected).toFixed(2);
});
</script>
<?php else: ?><p>اختر يومًا واحدًا حتى اليوم لتسجيل الإقفال.</p><?php endif ?>
<p>كل مطابقة تحفظ نتيجة العدّ وقت التسجيل. لا تمنع التعديلات اللاحقة. أعد المطابقة إذا تغيّرت الحركات.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>التاريخ</th><th>الافتتاح</th><th>المتوقع</th><th>الفعلي</th><th>الزيادة / العجز</th><th>ملاحظة</th></tr></thead><tbody>
<?php foreach($close as $r): ?><tr><td><?= esc($r['day_key']) ?></td><?php foreach([$r['opening'],$r['expected'],$r['amount'],bcsub($r['amount'],$r['expected'],2)] as $val): ?><td><?= esc(to_currency($val)) ?></td><?php endforeach ?><td><?= esc($r['note']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
</section>
<section><h3>الأرباح والخسائر</h3>
<table class="table table-striped"><tbody>
<?php foreach(['صافي المبيعات بعد المرتجعات دون الضريبة'=>$sold['revenue'],'تكلفة البضاعة المباعة'=>$sold['cost'],'مجمل الربح'=>$gross,'إيرادات أخرى'=>$income,'المصروفات'=>$spend,'الرواتب والمكافآت بعد الخصومات'=>$payroll,'خصومات العملاء مطروحًا منها خصومات الموردين'=>$discounts,'الربح أو الخسارة التقديرية'=>$profit,'صافي المشتريات بعد المرتجعات للمقارنة'=>$purchase] as $label=>$val): ?>
<tr><th><?= esc($label) ?></th><td><?= esc(to_currency($val)) ?></td></tr><?php endforeach ?>
</tbody></table>
<p>يعتمد التقدير على تكلفة الصنف المحفوظة عند البيع والرواتب المستحقة. لا تكرر الراتب في المصروفات. تُسجل المرتجعات المؤثرة على المخزون والربح من شاشة البيع أو الشراء.</p></section>
<section><h3>الأرصدة القائمة حتى <?= esc($b) ?></h3>
<table class="table table-striped"><thead><tr><th>الفئة</th><th>الحساب</th><th>لنا</th><th>علينا</th></tr></thead><tbody>
<?php $owed=$owing='0'; foreach($debts as $d): $v=$d['balance']; if($v>0)$owed=bcadd($owed,$v,2);else $owing=bcsub($owing,$v,2); ?>
<tr><td><?= esc(['customer'=>'عميل','supplier'=>'مورد','employee'=>'موظف'][$d['party_type']]??'') ?></td><td><a href="<?= site_url('account_ledger') ?>?<?= esc(http_build_query(['type'=>$d['party_type'],'person_id'=>$d['person_id'],'from'=>$a,'to'=>$b])) ?>"><?= esc($d['person']) ?></a></td><td><?= $v>0?esc(to_currency($v)):'—' ?></td><td><?= $v<0?esc(to_currency(abs($v))):'—' ?></td></tr>
<?php endforeach ?></tbody><tfoot><tr><th colspan="2">المجموع</th><th><?= esc(to_currency($owed)) ?></th><th><?= esc(to_currency($owing)) ?></th></tr></tfoot></table></section>
</div>
<?= view('partial/footer') ?>
