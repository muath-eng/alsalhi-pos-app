<?= view('partial/header') ?>

<?php
$typeLabels = ['customer' => 'العملاء', 'supplier' => 'الموردون', 'employee' => 'الموظفون'];
$balanceLabel = $type === 'supplier' ? ($balance >= 0 ? 'مستحق للمورد' : 'لنا لدى المورد') : ($type === 'employee' ? ($balance >= 0 ? 'مستحق على الموظف' : 'مستحق للموظف') : ($balance >= 0 ? 'مستحق لنا' : 'رصيد دائن'));
?>

<div class="page-header">
    <h3>دفاتر الحسابات وكشوف الحساب</h3>
</div>

<?php if (session()->getFlashdata('message')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('message')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong>اختيار نوع الحساب</strong></div>
    <div class="panel-body">
        <form method="get" action="<?= site_url('account_ledger') ?>" class="form-inline">
            <div class="form-group">
                <label for="type">نوع الحساب</label>
                <select class="form-control" name="type" id="type" onchange="this.form.submit()">
                    <?php foreach ($typeLabels as $key => $label): ?>
                        <option value="<?= esc($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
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
    </div>
</div>

<?php if ($selected): ?>
    <div class="panel panel-info">
        <div class="panel-heading"><strong>كشف حساب: <?= esc($selected['display_name']) ?></strong></div>
        <div class="panel-body">
            <h4><?= esc($balanceLabel) ?>: <strong><?= to_currency(abs($balance)) ?></strong></h4>
            <p class="text-muted">الرصيد محسوب من الحركات المسجلة في دفتر الحسابات هذا. لا تُرحّل فواتير البيع أو الشراء تلقائياً إلى الدفتر في هذه المرحلة.</p>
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

    <div class="panel panel-default">
        <div class="panel-heading"><strong>إضافة حركة جديدة</strong></div>
        <div class="panel-body">
            <form method="post" action="<?= site_url('account_ledger/save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= esc($type) ?>">
                <input type="hidden" name="person_id" value="<?= (int) $person_id ?>">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>نوع الحركة</label>
                        <select class="form-control" name="entry_type" required>
                            <option value="opening_debit">رصيد افتتاحي مدين</option>
                            <option value="opening_credit">رصيد افتتاحي دائن</option>
                            <option value="debit">مدين (إضافة مبلغ على الحساب)</option>
                            <option value="credit">دائن (سداد أو تخفيض الرصيد)</option>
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
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">اختر نوع الحساب والاسم لعرض كشف الحساب وإضافة الحركات.</div>
<?php endif; ?>

<?= view('partial/footer') ?>
