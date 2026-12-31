<?= view('partial/header') ?>
<div dir="rtl" style="text-align:right;max-width:980px;margin:auto">
<a href="<?= site_url('receivings') ?>" class="btn btn-default hidden-print">رجوع للمشتريات</a>
<?php if (model(\App\Models\Employee::class)->isAdmin((int)session('person_id'))): ?>
<a class="btn btn-default hidden-print" href="<?= site_url('account_ledger') ?>?panel=finance">رجوع للصندوق</a>
<?php endif ?>
<h3>النقل والمواصلات <small>المتبقي <?= to_currency($balance['due']) ?></small></h3>
<?php foreach (['paid_notice'=>'success','pay_error'=>'danger'] as $key=>$class): ?>
<?php if ($message=session()->getFlashdata($key)): ?><div class="alert alert-<?= $class ?>"><?= esc($message) ?></div><?php endif ?>
<?php endforeach ?>
<p>إجمالي الاستحقاق <?= to_currency($balance['accrued']) ?> · إجمالي الصرف <?= to_currency($balance['paid']) ?></p>
<?php if ($balance['due']>0): ?>
<?= form_open('receivings/freight',['class'=>'panel panel-body panel-default hidden-print']) ?>
<h4>سند صرف من الصندوق</h4>
<input type="hidden" name="nonce" value="<?= esc($nonce,'attr') ?>">
<label>الحساب المقابل<select class="form-control" name="account" required>
<option value="206">النقل والمواصلات</option>
</select></label>
<label>المبلغ بالعملة الأساسية<input class="form-control" name="amount" required inputmode="decimal" autofocus></label>
<label>البيان (اختياري)<input class="form-control" name="note" maxlength="160"></label>
<button type="submit" class="btn btn-success">اعتماد سند الصرف</button>
<?= form_close() ?>
<?php else: ?><p>لا توجد مبالغ نقل مستحقة حاليًا.</p><?php endif ?>
<h4>آخر ١٠٠ سند صرف نقل</h4>
<table class="table table-striped"><thead><tr><td>التاريخ</td><td>رقم السند والبيان</td><td>المبلغ</td></tr></thead>
<tbody><?php foreach ($vouchers as $v): ?>
<tr><td><?= esc($v['moment']) ?></td><td><?= esc($v['detail']) ?></td><td><?= to_currency($v['amount']) ?></td></tr>
<?php endforeach ?></tbody></table>
</div>
<?= view('partial/footer') ?>
