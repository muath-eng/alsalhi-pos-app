<?= view('partial/header') ?>

<?php
$typeLabels = ['customer' => 'العملاء', 'supplier' => 'الموردون', 'employee' => 'الموظفون'];
$balanceLabel = $type === 'supplier' ? ($balance >= 0 ? 'مستحق للمورد' : 'لنا لدى المورد') : ($type === 'employee' ? ($balance >= 0 ? 'مستحق على الموظف' : 'مستحق للموظف') : ($balance >= 0 ? 'مستحق لنا' : 'رصيد دائن'));
?>

<div class="page-header" id="ledger-top">
    <h3>دفاتر الحسابات وكشوف الحساب</h3>
</div>

<?php if (session()->getFlashdata('message')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<style>
.books-actions{display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin:12px 0}
.books-actions label{margin:0}
@media print{.topbar,.navbar,#footer,.books-actions,.hidden-print,.pos-nav,.alert,.modal{display:none!important}.table-responsive{overflow:visible!important}thead{display:table-header-group}tr{break-inside:avoid}body{direction:rtl}}
</style>
<div class="books-actions">
<?php if ($manager): ?><a class="btn btn-primary" href="<?= site_url('account_ledger') ?>?panel=finance">الصندوق والأرباح والديون</a><?php endif ?>
<a class="btn btn-default" href="<?= site_url('account_ledger') ?>?type=employee">الرواتب والسلف</a>
</div>
<?php if ($selected): ?>
<form class="books-actions" method="get" action="<?= site_url('account_ledger') ?>">
<input type="hidden" name="type" value="<?= esc($type) ?>"><input type="hidden" name="person_id" value="<?= (int)$person_id ?>">
<label>من تاريخ<input class="form-control" type="date" name="from" value="<?= esc($from) ?>"></label>
<label>إلى تاريخ<input class="form-control" type="date" name="to" value="<?= esc($to) ?>"></label>
<button class="btn btn-primary">تصفية</button>
<a class="btn btn-default" href="<?= site_url('account_ledger') ?>?type=<?= esc($type) ?>&amp;person_id=<?= (int)$person_id ?>">كل الحركات</a>
<button type="button" onclick="window.print()" class="btn btn-info">طباعة كشف الحساب</button>
</form>
<p><?= esc($from ?: 'بداية الحساب') ?> — <?= esc($to ?: 'آخر حركة') ?> · الرصيد السابق <?= esc(to_currency(abs($prior))) ?> <?= $prior==0?'':(($prior>0)===($type==='supplier')?'علينا':'لنا') ?></p>
<?php endif ?>


<div class="panel panel-default hidden-print">
    <div class="panel-heading"><strong>اختيار نوع الحساب</strong></div>
    <div class="panel-body">
        <div class="btn-group hidden-print" style="margin-bottom:16px" role="group" aria-label="نوع الحساب">
        <?php foreach ($typeLabels as $key => $label): ?>
            <a class="btn <?= $type === $key ? 'btn-primary' : 'btn-default' ?>" href="<?= site_url('account_ledger') ?>?type=<?= esc($key) ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
        </div>
        <?php if (empty($parties)): ?>
        <p class="alert alert-info">لا توجد حسابات في هذه الفئة. أضف بيانات <?= esc($party_label) ?> من القسم المخصص له أولًا.</p>
        <?php else: ?>
        <form method="get" action="<?= site_url('account_ledger') ?>" class="form-inline">
            <input type="hidden" name="type" value="<?= esc($type) ?>">
            <div class="form-group">
                <label for="person_id">الاسم</label>
                <select class="form-control" name="person_id" id="person_id" required>
                    <option value="">اختر <?= esc($party_label) ?></option>
                    <?php foreach ($parties as $party): ?>
                        <option value="<?= (int) $party['person_id'] ?>" <?= $person_id === (int) $party['person_id'] ? 'selected' : '' ?>>
                            <?= esc($party['display_name']) ?><?= !empty($party['phone_number']) ? ' - ' . esc($party['phone_number']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">عرض كشف الحساب</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($selected): ?>
    <div class="panel panel-info">
        <div class="panel-heading"><strong>كشف حساب: <?= esc($selected['display_name']) ?></strong></div>
        <div class="panel-body">
            <h4><?= esc($balanceLabel) ?>: <strong><?= to_currency(abs($balance)) ?></strong></h4>
            <p class="text-muted">الرصيد يشمل ما قبل الفترة حتى تاريخ النهاية. السلفة وصرف الراتب يخرجان من الصندوق، أما الاستحقاق والخصم فلا يحركان النقد. لا تسجل الفاتورة أو المرتجع مرتين.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>التاريخ</th><th>البيان</th><th>المرجع</th><th>مدين</th><th>دائن</th><th>الرصيد الجاري</th><th>أدخلها</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entries)): ?>
                        <tr><td colspan="7" class="text-center">لا توجد حركات مسجلة لهذا الحساب.</td></tr>
                    <?php else: ?>
                        <?php foreach ($entries as $entry): ?>
                            <tr>
                                <td><?= esc($entry['transaction_date']) ?></td>
                                <td><?= esc($entry['description'] ?? '') ?></td>
                                <td><?= esc($entry['reference'] ?? '') ?></td>
                                <td><?= in_array($entry['entry_type'], ['debit', 'opening_debit'], true) ? to_currency($entry['amount']) : '' ?></td>
                                <td><?= in_array($entry['entry_type'], ['credit', 'opening_credit'], true) ? to_currency($entry['amount']) : '' ?></td>
                                <td><?= to_currency(abs($entry['running_balance'])) ?> <?= ($type === 'supplier' ? ($entry['running_balance'] >= 0 ? '(دائن)' : '(مدين)') : ($entry['running_balance'] < 0 ? '(دائن)' : '(مدين)')) ?></td>
                                <td><?= esc($entry['entered_by'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel panel-default hidden-print">
        <div class="panel-heading"><strong>إضافة حركة جديدة</strong></div>
        <div class="panel-body">
            <form method="post" action="<?= site_url('account_ledger/save') ?>">
                <?= csrf_field() ?><input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="type" value="<?= esc($type) ?>">
                <input type="hidden" name="person_id" value="<?= (int) $person_id ?>">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>نوع الحركة</label>
                        <select class="form-control" name="entry_type" required>
                            <option value="" selected disabled>اختر نوع الحركة</option>
                        <?php foreach (\App\Libraries\MarketBook::TYPES as $key=>$choice): if($choice[1]!==$type || ($type==="employee" && !$manager)) continue; ?><option value="<?= esc($key) ?>"><?= esc($choice[0]) ?></option><?php endforeach ?>
                        <option value="opening_debit">رصيد افتتاحي مدين</option>
                            <option value="opening_credit">رصيد افتتاحي دائن</option>
                            <option value="debit">مدين يدوي دون نقد</option>
                            <option value="credit">دائن يدوي دون نقد</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>المبلغ</label>
                        <input class="form-control" type="number" name="amount" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>التاريخ</label>
                        <input class="form-control" type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>رقم المرجع</label>
                        <input class="form-control" type="text" name="reference" maxlength="100">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>البيان</label>
                        <input class="form-control" type="text" name="description" maxlength="500">
                    </div>
                </div>
                <button type="submit" class="btn btn-success">حفظ الحركة</button>
                <a class="btn btn-default" href="<?= site_url('account_ledger') ?>?type=<?= esc($type) ?>">رجوع إلى الحسابات</a>
            </form>
        </div>
    </div>
<?php elseif (!empty($parties)): ?>
    <div class="alert alert-info">اختر نوع الحساب والاسم لعرض كشف الحساب وإضافة الحركات.</div>
<?php endif; ?>

<?= view('partial/footer') ?>
