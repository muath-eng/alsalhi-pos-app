<?php
use App\Libraries\PurchaseCosts;
$draft = $costDraft['freight'] ?? [];
$field = static fn($v) => esc(is_scalar($v)?(string)$v:'','attr');
?>
<style>
#buy-costs{padding:10px;background:#eff8f6;border:1px solid #a5d3cb;border-radius:6px;margin:8px 0;text-align:right;white-space:normal}
#buy-costs summary{font-weight:700;color:#075f59;cursor:pointer}
#buy-costs .fee-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px}
#buy-costs input:not([type=checkbox]),#buy-costs select{width:100%;min-width:0;background:white;border:1px solid #97b5b0;border-radius:4px;padding:5px}
#buy-costs section{border-top:1px solid #b3d7d2;padding:7px 0}
#buy-costs label{display:block}
</style>
<details id="buy-costs" dir="rtl" <?= isset($costPlan) || !empty($costDraft['review_costs']) || array_filter(array_intersect_key((array)$draft,PurchaseCosts::TYPES))?'open':'' ?>>
<summary>مصاريف المشتريات والتوزيع</summary>
<p>بعد إكمال الأصناف، أدخل تكاليف النقل بالعملة الأساسية. تُسجّل مستحقة في حساب النقل والمواصلات دون تغيير الصندوق أو دين المورد. للسداد استخدم سند صرف النقل فقط.</p>
<div class="fee-grid">
<?php foreach (PurchaseCosts::TYPES as $key=>$label): ?>
<label><?= $label ?><input inputmode="decimal" placeholder="0" name="freight[<?= $key ?>]" value="<?= $field($draft[$key]??'') ?>"></label>
<?php endforeach ?>
</div>
<label>طريقة التوزيع
<select name="freight[method]" id="fee-method">
<?php foreach (PurchaseCosts::METHODS as $key=>$label): ?>
<option value="<?= $key ?>" <?= ($draft['method']??'value')===$key?'selected':'' ?>><?= $label ?></option>
<?php endforeach ?>
</select></label>
<?php foreach ($cart as $key=>$r):
    $k=(int)$key;
    $row=$costPlan['rows'][$key]??null;
    $kg=!empty($r['by_weight'])?bcmul((string)$r['quantity'],(string)$r['receiving_quantity'],3):'';
?>
<section>
<strong><?= esc($r['name']) ?> · سطر <?= (int)$r['line'] ?></strong>
<label data-basis="weight">وزن السطر كاملًا بالكيلو
<input inputmode="decimal" name="freight[kg][<?= $k ?>]" value="<?= $field($draft['kg'][$key]??$kg) ?>"></label>
<label data-basis="manual">حصة السطر
<input inputmode="decimal" placeholder="0" name="freight[amount][<?= $k ?>]" value="<?= $field($draft['amount'][$key]??'') ?>"></label>
<?php if ($row): ?>
<div data-result>الصافي <?= $row['net'] ?> + المصاريف <?= $row['fee'] ?><br>
التكلفة <?= $row['value'] ?> · لكل <?= !empty($r['by_weight'])?'كيلو':'وحدة مخزون' ?> <b><?= $row['unit'] ?></b></div>
<?php endif ?>
</section>
<?php endforeach ?>
<button type="submit" name="review_costs" value="1" class="btn btn-default btn-sm">معاينة التوزيع دون حفظ</button>
<?php if (!empty($costPlan)): ?>
<div data-result>
<p>إجمالي المصاريف <?= $costPlan['total'] ?><br>تكلفة الشحنة <?= $costPlan['grand'] ?></p>
<label><input type="checkbox" name="confirm_costs" value="<?= esc($costStamp,'attr') ?>"> أؤكد توزيع التكاليف وتسجيلها مستحقة دون صرف نقدي</label>
</div>
<?php endif ?>
</details>
<script>
(function(){
 const box=document.getElementById('buy-costs'), method=document.getElementById('fee-method');
 function toggle(){
   box.querySelectorAll('[data-basis]').forEach(el=>{
     const active=el.dataset.basis===method.value;
     el.style.display=active?'block':'none';
     el.querySelector('input').disabled=!active;
   });
   box.querySelectorAll('section').forEach(el=>el.hidden=!['weight','manual'].includes(method.value)&&!el.querySelector('[data-result]'));
 }
 toggle();
 box.addEventListener('input',function(e){
   if(e.target.type==='checkbox')return;
   box.querySelectorAll('[data-result]').forEach(el=>el.remove());
   toggle();
 });
})();
</script>
