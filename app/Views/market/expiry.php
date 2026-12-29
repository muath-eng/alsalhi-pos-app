<?php

$showDates=!$front || in_array('items',array_column($allowed_modules,'module_id'),true);
if($showDates):
$db=db_connect();
$today=date('Y-m-d');
$locs=array_map('intval',array_keys(model(\App\Models\Stock_location::class)->get_allowed_locations('items')));
if($locs):
$prefix=$db->getPrefix();
$ids=implode(',',$locs);
$records=$db->query("SELECT d.item_id,d.expires,d.lead_days,i.name,i.item_number,DATEDIFF(d.expires,?) AS days_left
FROM {$prefix}product_dates d JOIN {$prefix}items i ON i.item_id=d.item_id AND i.deleted=0
WHERE EXISTS(SELECT 1 FROM {$prefix}item_quantities q WHERE q.item_id=d.item_id AND q.location_id IN ($ids) AND q.quantity>0)
ORDER BY d.expires,i.name",[$today])->getResultArray();
$due=array_values(array_filter($records,fn($r)=>$r['days_left']<=$r['lead_days']));
$display=$front?array_slice($due,0,5):$records;
if(!$front||$due):
?>
<details dir="rtl" id="expiry-alerts" style="text-align:right;margin:14px auto;border:1px solid #ddd;border-right:5px solid <?= $due?'#cb6017':'#1b8070' ?>;border-radius:7px;padding:12px 16px;background:white" <?= $due?'open':'' ?>>
<summary style="cursor:pointer;font-weight:bold;color:#253e51">صلاحية الأصناف المتوفرة · <?= count($due) ?> تنبيهات من <?= count($records) ?> تواريخ مسجلة</summary>
<?php if(!$front): ?><p>سجّل التواريخ ومهلة التنبيه من تعديل الصنف. احذف تاريخ الدفعة عند نفادها.</p><?php endif ?>
<?php if($display): ?>
<div style="max-height:290px;overflow:auto"><table class="table table-condensed" style="margin:6px 0;text-align:right">
<thead><tr><?php foreach(['الصنف','الباركود','تاريخ الانتهاء','التنبيه قبل','الحالة'] as $label): ?><th style="text-align:right"><?= $label ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($display as $r): $n=(int)$r['days_left']; ?>
<tr data-days="<?= $n ?>"><td><?= esc($r['name']) ?></td><td><?= esc($r['item_number']??'') ?></td><td><?= esc($r['expires']) ?></td><td><?= (int)$r['lead_days'] ?> يوم</td>
<td style="color:<?= $n<=0?'#ac201d':($n<=$r['lead_days']?'#a34c00':'#13614f') ?>;font-weight:bold"><?= $n<0?'منتهي منذ '.abs($n).' يوم':($n===0?'ينتهي اليوم':'متبقي '.$n.' يوم') ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
<?php if($front): ?><a href="<?= site_url('items') ?>#expiry-alerts">عرض جميع التواريخ في الأصناف</a><?php endif ?>
</details>
<?php endif;endif;endif ?>
