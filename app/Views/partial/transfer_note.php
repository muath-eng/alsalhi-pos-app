<?= view('partial/header') ?>
<section dir="rtl" class="container" style="max-width:780px;text-align:right">
<h2>تم نقل المخزون بنجاح</h2>
<p><?= esc(date('Y-m-d H:i:s')) ?> · من <?= esc((string)$source) ?> إلى <?= esc((string)$target) ?></p>
<table class="table table-bordered"><thead><tr><th>مرجع التحويل</th><th>الصنف</th><th>الكمية بالوحدة الأساسية</th></tr></thead>
<tbody><?php foreach($records as [$ref,$name,$q]): ?><tr><td><?= (int)$ref ?></td><td><?= esc($name) ?></td><td><?= esc($q) ?></td></tr><?php endforeach ?></tbody></table>
<p><?= esc($note) ?></p>
<div class="hidden-print"><a class="btn btn-primary" href="<?= site_url('receivings') ?>">رجوع إلى المشتريات</a> <button type="button" class="btn btn-default" onclick="window.print()">طباعة سند النقل</button></div>
</section>
<?= view('partial/footer') ?>
