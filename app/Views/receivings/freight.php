<?= view('partial/header') ?>
<?php
$due='0.00';
$open=[];
foreach ($balances as $r) {
    $left=bcsub((string)$r['accrued'],(string)$r['paid'],2);
    $due=bcadd($due,$left,2);
    if ($left>0) $open[$r['ref_id']]=$left;
}
?>
<div dir="rtl" style="text-align:right;max-width:980px;margin:auto">
<a href="<?= site_url('receivings') ?>" class="btn btn-default hidden-print">رجوع للمشتريات</a>
<?php if (model(\App\Models\Employee::class)->isAdmin((int)session('person_id'))): ?>
<a class="btn btn-default hidden-print" href="<?= site_url('account_ledger') ?>?panel=finance">رجوع للصندوق</a>
<?php endif ?>
<h3>النقل والمواصلات <small>المتبقي <?= to_currency($due) ?></small></h3>
<?php foreach (['paid_notice'=>'success','pay_error'=>'danger'] as $key=>$class): ?>
<?php if ($message=session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?>"><?= esc($message) ?></div><?php endif ?>
<?php endforeach ?>
<?php if ($open): ?>
<?= form_open('receivings/freight',['class'=>'panel panel-body panel-default hidden-print']) ?>
<h4>سند صرف من الصندوق</h4>
<p>اختر الفاتورة وأدخل المبلغ المدفوع فعليًا. يمكنك سداد جزء من المستحق أو كامل الرصيد.</p>
<input type="hidden" name="nonce" value="<?= esc($nonce,'attr') ?>">
<label>فاتورة المشتريات<select class="form-control" name="invoice" required>
<option value="">اختر الفاتورة</option>
<?php foreach ($open as $id=>$left): ?>
<option value="<?= (int)$id ?>">رقم <?= (int)$id ?> · المتبقي <?= $left ?></option>
<?php endforeach ?>
</select></label>
<label>المبلغ بالعملة الأساسية<input class="form-control" name="amount" required inputmode="decimal"></label>
<label>اسم مستلم المبلغ<input class="form-control" name="recipient" required maxlength="80"></label>
<p><label><input type="checkbox" name="approve" value="1" required> أؤكد صرف المبلغ نقدًا من الصندوق</label></p>
<button type="submit" class="btn btn-success">اعتماد سند الصرف</button>
<?= form_close() ?>
<?php else: ?><p>لا توجد مبالغ نقل مستحقة حاليًا.</p><?php endif ?>
<h4>كشف الاستحقاقات</h4>
<div class="table-responsive"><table class="table table-striped">
<thead><tr><td>الفاتورة</td><td>التاريخ</td><td>المستحق</td><td>المدفوع</td><td>المتبقي</td></tr></thead>
<tbody><?php foreach ($balances as $r): ?>
<tr><td><?= (int)$r['ref_id'] ?></td><td><?= esc($r['day']) ?></td>
<td><?= to_currency($r['accrued']) ?></td><td><?= to_currency($r['paid']) ?></td><td><?= to_currency($open[$r['ref_id']]??0) ?></td></tr>
<?php endforeach ?></tbody></table></div>
<h4>آخر ١٠٠ سند صرف نقل</h4>
<table class="table table-striped"><thead><tr><td>التاريخ</td><td>السند والفاتورة والمستلم</td><td>المبلغ</td></tr></thead>
<tbody><?php foreach ($vouchers as $v): ?>
<tr><td><?= esc($v['moment']) ?></td><td><?= esc($v['detail']) ?></td><td><?= to_currency($v['amount']) ?></td></tr>
<?php endforeach ?></tbody></table>
</div>
<?= view('partial/footer') ?>
