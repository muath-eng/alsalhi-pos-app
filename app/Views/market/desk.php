<?php
use App\Libraries\StoreOps as Ops;
use App\Libraries\MarketBook;
$all=fn($sql,$params=[])=>Ops::all($sql,$params);
$money=fn($v)=>to_currency((string)($v??0));
$scope=$admin?'':' AND employee='.(int)$actor;
$range=[$from.' 00:00:00',date('Y-m-d',strtotime($to.' +1 day')).' 00:00:00'];
$tabs=['cash'=>'الصندوق والورديات','staff'=>'الحضور'];
if($admin)$tabs+=['plans'=>'المبيعات والشراء','lots'=>'المخزون والدفعات','accounts'=>'الحسابات','controls'=>'السياسات والأسعار','audit'=>'سجل العمليات'];
if($admin||Ops::permit($actor,'move'))$tabs['moves']='الفروع والتحويلات';if($admin)$tabs['period']='الميزانية والإقفال';
$form=static function($op,$tab) {
    echo form_open('home/desk',['class'=>'opform'],['op'=>$op,'tab'=>$tab,'nonce'=>bin2hex(random_bytes(16))]);
};
$end=static function($label='حفظ'){echo '<button class="btn btn-primary" type="submit">'.$label.'</button></form>';};
$table=static function($headers,$data){
    echo '<div class="opscroll"><table><thead><tr>';
    foreach($headers as $h)echo '<th>'.esc($h).'</th>';
    echo '</tr></thead><tbody>';
    foreach($data as $row){echo '<tr>';foreach($row as $v)echo '<td>'.esc((string)($v??'—')).'</td>';echo '</tr>';}
    if(!$data)echo '<tr><td colspan="'.count($headers).'">لا توجد سجلات</td></tr>';
    echo '</tbody></table></div>';
};
$options=static function($rows){foreach($rows as $k=>$v)echo '<option value="'.esc((string)$k,'attr').'">'.esc($v).'</option>';};
?>
<?= view('partial/header') ?>
<style>
#store-desk{font:15px/1.7 Tahoma,Arial;color:#163848;text-align:right;max-width:1240px;margin:10px auto 60px;direction:rtl}
#store-desk .dhead{background:#133649;color:white;border-radius:14px;padding:17px 21px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
#store-desk h2{font-size:23px;font-weight:bold;margin:0 0 8px}#store-desk h3{font-size:18px;font-weight:bold;margin:14px 0}
#store-desk .tabs{display:flex;gap:7px;flex-wrap:wrap;margin:16px 0}
#store-desk .tabs a{padding:8px 12px;border-radius:8px;background:#eaf0f3;color:#194059;font-weight:bold;text-decoration:none}
#store-desk .tabs a.active,#store-desk .btn-primary{color:#fff;background:#087669;border-color:#087669}
#store-desk section{display:none;border:1px solid #d6e3e8;border-radius:13px;padding:16px;background:white}
#store-desk section.active{display:block}
#store-desk form,#store-desk .tools{display:flex;align-items:end;flex-wrap:wrap;gap:9px;margin:12px 0}
#store-desk .opform{padding:13px;background:#f2f7f7;border-radius:9px}
#store-desk label{font-size:13px;margin:0}
#store-desk input:not([type=checkbox]):not([type=hidden]),#store-desk select{display:block;border:1px solid #bad1d8;border-radius:6px;background:white;color:#163848;min-height:35px;padding:4px 8px;max-width:235px}
#store-desk input[type=number]{width:128px}
#store-desk table{width:100%;font-size:14px}
#store-desk .opscroll{overflow:auto;max-height:450px;margin-bottom:15px}
#store-desk td,#store-desk th{text-align:right;border-bottom:1px solid #dce6eb;padding:9px;vertical-align:top}
#store-desk th{background:#e4eff2;position:sticky;top:0}#store-desk tr:nth-child(even){background:#f8fbfb}
#store-desk .metric{display:inline-block;padding:10px 16px;background:#e2f5ef;border-radius:8px;margin:5px;font-weight:bold}
#store-desk .trend{display:flex;align-items:end;gap:6px;height:110px;border-bottom:1px solid #aaa}
#store-desk .trend i{background:#138577;flex:1;border-radius:5px 5px 0 0}
@media print{#store-desk form,#store-desk .tabs,#store-desk .tools,#store-desk .btn,.pos-nav,.topbar,#footer{display:none!important}#store-desk .opscroll{overflow:visible;max-height:none}#store-desk tr{break-inside:avoid}#store-desk th{position:static}#store-desk .dhead{background:white;color:black}#store-desk section{padding:0}}
</style>
<main id="store-desk">
<div class="dhead"><div><h2>مركز الإدارة والورديات</h2><?= esc($from) ?> — <?= esc($to) ?> · <?= $admin?'المدير':'الموظف' ?> #<?= $actor ?></div>
<form method="get" id="op-range"><?php if($admin&&is_string(service('request')->getGet('gl'))): ?><input type="hidden" name="gl" value="<?= esc(service('request')->getGet('gl'),'attr') ?>"><?php endif ?><label>من<input name="from" type="date" required value="<?= esc($from) ?>"></label><label>إلى<input name="to" type="date" required value="<?= esc($to) ?>"></label><button class="btn btn-default">عرض</button><button type="button" class="btn btn-primary" onclick="window.print()">طباعة</button></form></div>
<nav class="tabs"><?php foreach($tabs as $key=>$label): ?><a href="#<?= $key ?>"><?= $label ?></a><?php endforeach ?></nav>
<?php foreach(['deskOk'=>'success','deskError'=>'danger'] as $key=>$style): if($msg=session()->getFlashdata($key)): ?><div class="alert alert-<?= $style ?>"><?= esc($msg) ?></div><?php endif;endforeach ?>
<section id="cash" class="active">
<h3>ورديتي</h3>
<p>تخص الوردية حركات المستخدم المسجلة منذ فتحها. لا تشمل حركات موظف آخر أو الرصيد العام للمتجر.</p>
<?php if(!$shift): $form('start','cash'); ?>
<label>عهدة بداية الوردية<input name="amount" type="number" min="0" step="0.01" required></label>
<?php $end('فتح وردية');else:
$net=Ops::one('SELECT SUM(cash) net FROM @pops_events WHERE shift_id=?',[$shift['id']])['net']??0;
$expected=bcadd($shift['opening'],(string)$net,2);
foreach(['العهدة'=>$shift['opening'],'صافي الحركات'=>$net,'النقد المتوقع'=>$expected] as $label=>$num): ?><span class="metric"><?= $label ?> · <?= esc($money($num)) ?></span><?php endforeach ?>
<?php $form('end','cash'); ?><input type="hidden" name="ref" value="<?= (int)$shift['id'] ?>">
<label>النقد الفعلي<input name="amount" type="number" required min="0" step="0.01"></label><label>ملاحظات التسليم<input name="note" maxlength="160"></label>
<?php $end('إغلاق الوردية');endif ?>
<div class="tools"><a class="btn btn-primary" href="<?= site_url('sales') ?>">فتح الكاشير</a><?php if($admin): ?><a class="btn btn-default" href="<?= site_url('account_ledger') ?>?panel=finance&from=<?= $from ?>&to=<?= $to ?>">كشف الصندوق التفصيلي</a><?php endif ?></div>
<h3>سجل الورديات</h3>
<?php $table(['رقم','الموظف','البداية','النهاية','العهدة','المتوقع','الفعلي','الفرق','ملاحظات'],$all("SELECT id,employee,opened,closed,opening,expected,counted,counted-expected diff,note FROM @pops_shifts WHERE opened>=? AND opened<? $scope ORDER BY id DESC",$range)); ?>
</section>
<section id="staff"><h3>الحضور والانصراف</h3>
<?php $present=Ops::one('SELECT started FROM @pops_attendance WHERE active=?',[$actor]);$form($present?'leave':'arrive','staff');$end($present?'انصراف':'تسجيل حضور');
$table(['الموظف','الحضور','الانصراف','الساعات'],$all("SELECT employee,started,ended,ROUND(TIMESTAMPDIFF(MINUTE,started,ended)/60,2) hours_worked FROM @pops_attendance WHERE started>=? AND started<? $scope ORDER BY id DESC",$range));
if($admin): ?>
<a href="<?= site_url('account_ledger') ?>?type=employee">الرواتب والسلف والخصومات</a>
<h3>أداء الكاشير</h3>
<?php $table(['الموظف','عمليات بيع','مرتجعات','صافي النقد'],$all("SELECT actor,SUM(kind='بيع'),SUM(kind='مرتجع مبيعات'),SUM(cash) FROM @pops_events WHERE moment>=? AND moment<? AND kind IN ('بيع','مرتجع مبيعات') GROUP BY actor",$range));endif ?>
</section>
<?php if($admin||Ops::permit($actor,'move')):
$sites=model(\App\Models\Stock_location::class)->get_allowed_locations('items');
?>
<section id="moves">
<h3>تحويل المخزون بين المواقع</h3>
<p>يُنقل الرصيد فوراً مع تواريخ الدفعات الصالحة من الأقرب انتهاءً. المواقع المشتركة تستخدم قاعدة واحدة.</p>
<?php $form('move','moves'); ?>
<label>الصنف<select name="ref"><?php $options(array_column($all('SELECT item_id,CONCAT(name," · ",COALESCE(item_number,"")) title FROM @pitems WHERE deleted=0 AND stock_type=0 AND is_serialized=0 ORDER BY name'),'title','item_id')) ?></select></label>
<label>من<select name="src"><?php $options($sites) ?></select></label>
<label>إلى<select name="dest"><?php $options($sites) ?></select></label>
<label>الكمية<input type="number" name="qty" min=".001" step=".001" required></label>
<label>البيان<input name="note" maxlength="130" required></label>
<?php $end('تنفيذ النقل');if($admin):
$table(['رقم','التاريخ','الصنف','من','إلى','كمية','الموظف','البيان'],$all('SELECT m.id,m.moment,i.name,a.location_name,b.location_name,m.qty,m.actor,m.note FROM @ppro_moves m JOIN @pitems i ON i.item_id=m.item JOIN @pstock_locations a ON a.location_id=m.src JOIN @pstock_locations b ON b.location_id=m.dest WHERE m.moment>=? AND m.moment<? ORDER BY m.id DESC',$range)); ?>
<h3>الفروع على قاعدة مشتركة</h3>
<?php $form('branch','moves'); ?>
<label>رمز الفرع<input name="code" required maxlength="16" pattern="[a-zA-Z0-9_-]+"></label>
<label>الاسم<input name="note" maxlength="100" required></label>
<label>الموقع الرئيسي<select name="ref"><?php $options($sites) ?></select></label>
<?php $end('ربط الموقع');
$table(['الرمز','الفرع','المخزن','إجمالي الوحدات','تكلفة المخزون'],$all('SELECT b.code,b.title,s.location_name,COALESCE(SUM(q.quantity),0),COALESCE(SUM(q.quantity*i.cost_price),0) FROM @ppro_branches b JOIN @pstock_locations s ON s.location_id=b.loc LEFT JOIN @pitem_quantities q ON q.location_id=b.loc LEFT JOIN @pitems i ON i.item_id=q.item_id GROUP BY b.code,b.title,s.location_name'));
endif; ?>
</section>
<?php endif ?>
<?php if($admin): ?>
<section id="period">
<h3>المركز المالي حتى <?= esc($to) ?></h3>
<p>من قيود اليومية المرحّلة فقط. راجع أرصدة البداية والحركات السابقة قبل الاعتماد.</p>
<?php
$positions=array_fill_keys(array_keys(Ops::ACCOUNTS),'0.00');
$groups=['1'=>'0','2'=>'0','3'=>'0','4'=>'0','5'=>'0'];
foreach($all('SELECT dr,cr,SUM(amount) val FROM @pops_journal WHERE posted<=? GROUP BY dr,cr',[$to]) as $x){
    $positions[$x['dr']]=bcadd($positions[$x['dr']],$x['val'],2);
    $positions[$x['cr']]=bcsub($positions[$x['cr']],$x['val'],2);
}
$rows=[];
foreach($positions as $id=>$value){
    $k=(string)$id;$k=$k[0];
    $groups[$k]=bcadd($groups[$k],$value,2);
    if($k<4)$rows[]=[$id,Ops::ACCOUNTS[$id],$k==='1'?$value:bcsub('0',$value,2)];
}
$table(['الرقم','الحساب','الرصيد'],$rows);
$profit=bcsub(bcsub('0',$groups[4],2),$groups[5],2);
$right=bcsub(bcsub($profit,$groups[2],2),$groups[3],2);
$table(['البند','المبلغ'],[['الأصول',$groups[1]],['الالتزامات',bcsub('0',$groups[2],2)],['حقوق الملكية قبل النتيجة',bcsub('0',$groups[3],2)],['نتيجة متراكمة',$profit],['الالتزامات وحقوق الملكية',$right],['فرق الميزان',bcsub($groups[1],$right,2)]]);
?>
<h3>التدفقات النقدية من <?= esc($from) ?> إلى <?= esc($to) ?></h3>
<p>يشمل الصندوق والبنك ومحفظة العملات بقيمتها الدفترية. التحويلات الداخلية مستبعدة.</p>
<?php
$flow=['افتتاحي'=>'0','تشغيلي'=>'0','استثماري'=>'0','تمويلي'=>'0','فروق صرف'=>'0','أرصدة افتتاحية مسجلة خلال الفترة'=>'0'];
foreach($all('SELECT posted<? prior,dr,cr,SUM(amount) val FROM @pops_journal WHERE posted<=? GROUP BY prior,dr,cr',[$from,$to]) as $x){
    $a=in_array($x['dr'],['101','102','107']);$b=in_array($x['cr'],['101','102','107']);if($a===$b)continue;
    $contra=$a?$x['cr']:$x['dr'];
    $kind=$x['prior']?'افتتاحي':match((int)$contra){106=>'استثماري',301,302=>'تمويلي',303=>'أرصدة افتتاحية مسجلة خلال الفترة',404,506=>'فروق صرف',default=>'تشغيلي'};
    $flow[$kind]=bcadd($flow[$kind],$a?$x['val']:'-'.$x['val'],2);
}
$finalCash='0';$flowRows=[];foreach($flow as $name=>$value){$flowRows[]=[$name,$value];$finalCash=bcadd($finalCash,$value,2);}
$flowRows[]=['رصيد آخر الفترة',$finalCash];$table(['الحركة','الصافي'],$flowRows);
?>
<h3>تحويل رصيد العملات إلى البنك</h3>
<?php $table(['فاتورة','عملة','المبلغ','سعر البيع','بالعملة الأساسية','سعر التحويل','فرق الصرف'],$all('SELECT sale_id,code,units,rate,base,settled,difference FROM @ppro_fx ORDER BY sale_id DESC LIMIT 500'));
$form('settlefx','period'); ?>
<label>رقم الفاتورة<input required type="number" min="1" name="ref"></label>
<label>العملة<select name="code"><option>USD</option><option>SAR</option></select></label>
<label>سعر التحويل الفعلي<input type="number" step=".000001" min=".000001" name="rate" required></label>
<?php $end('تسجيل التحويل وفرق الصرف'); ?>
<h3>فواتير الموردين بالعملات الأجنبية</h3>
<?php $table(['الفاتورة','المورد','العملة','المبلغ','سعر الشراء','المقابل','المتبقي بالأساسية','سعر السداد','تاريخ السداد','فرق التكلفة'],$all('SELECT f.receiving_id,s.company_name,f.code,f.units,f.rate,f.base_total,f.due_base,f.paid_rate,f.paid_on,f.difference FROM @pbuy_fx f JOIN @psuppliers s ON s.person_id=f.supplier_id ORDER BY f.receiving_id DESC LIMIT 500')); ?>
<p>السداد هنا تحويل بنكي كامل. لا تسجّل الدفعة مرة أخرى في الدفتر. راجع أي مرتجعات أو دفعات يدوية قبل التأكيد. فرق التكلفة الموجب خسارة والسالب ربح.</p>
<?php $form('vendorfx','period'); ?>
<label>فاتورة آجلة<select name="ref" required><option value="">اختر الفاتورة</option>
<?php foreach($all('SELECT f.*,s.company_name FROM @pbuy_fx f JOIN @psuppliers s ON f.supplier_id=s.person_id WHERE due_base>0 ORDER BY receiving_id DESC') as $invoice): ?><option value="<?= (int)$invoice['receiving_id'] ?>"><?= esc('#'.$invoice['receiving_id'].' · '.$invoice['company_name'].' · '.$invoice['units'].' '.$invoice['code']) ?></option><?php endforeach ?></select></label>
<label>سعر الصرف عند السداد<input name="rate" type="number" min="0.000001" step="0.000001" required></label>
<label><input type="checkbox" name="confirm" value="yes" required> راجعت الرصيد ولم أسدد هذه الفاتورة سابقًا</label>
<?php $end('تسجيل السداد البنكي'); ?>
<h3>قفل الفترات السابقة</h3>
<p>يمنع تعديل الحركات المالية حتى آخر يوم في الشهر المختار شاملاً كل ما سبقه. اختر ديسمبر للإقفال السنوي. لا يوجد زر تراجع. راجع الأرصدة وخذ نسخة احتياطية قبل القفل.</p>
<?php $form('lock','period'); ?>
<label>الشهر<input type="month" name="period" required></label>
<label>اكتب الشهر للتأكيد<input name="confirm" placeholder="2025-12" required></label>
<label>بيان المراجعة<input name="note" required maxlength="160"></label>
<?php $end('تأكيد القفل النهائي');
$table(['مقفل حتى','الموظف','وقت الإقفال','البيان'],$all('SELECT until_day,actor,moment,note FROM @ppro_locks ORDER BY until_day DESC')); ?>
</section>
<?php endif ?>
<?php if($admin):
$products=array_column($all("SELECT item_id,CONCAT(name,' · ',COALESCE(item_number,'')) label FROM @pitems WHERE deleted=0 ORDER BY name"),'label','item_id');
$rules=Ops::rules();
$book=MarketBook::report($from,$to);
?>
<section id="plans"><h3>ملخص الفترة</h3>
<?php foreach(['صافي المبيعات'=>$book['sold']['revenue'],'الربح التقديري'=>$book['profit'],'المشتريات'=>$book['purchase'],'المصروفات'=>$book['spend']] as $label=>$num): ?><span class="metric"><?= $label ?> · <?= esc($money($num)) ?></span><?php endforeach ?>
<?php
$days=$all('SELECT DATE(s.sale_time) d, ROUND(SUM(i.quantity_purchased*(i.item_unit_price-IF(i.discount_type=?,i.item_unit_price*i.discount/100,i.discount))),2) v FROM @psales s JOIN @psales_items i ON i.sale_id=s.sale_id WHERE s.sale_status=? AND s.sale_time>=? AND s.sale_time<? GROUP BY DATE(s.sale_time) ORDER BY d',[PERCENT,COMPLETED,...$range]);
$high=max([1,...array_column($days,'v')]);
?>
<h3>اتجاه المبيعات بعد الخصم</h3><div class="trend"><?php foreach($days as $r): ?><i title="<?= esc($r['d'].' · '.$r['v']) ?>" style="height:<?= max(1,round($r['v']*100/$high)) ?>%"></i><?php endforeach ?></div>
<?php $table(['اليوم','صافي قيمة الأصناف قبل الضريبة المضافة'],$days); ?>
<h3>اقتراح الشراء للأيام الـ ١٤ القادمة</h3>
<p>التقدير من صافي الكميات المبيعة في آخر ٣٠ يومًا، مع مراعاة حد الطلب والرصيد الحالي. لا ينشئ طلب شراء تلقائيًا.</p>
<?php
$plan=$all("SELECT i.name,COALESCE(q.qty,0) stock,ROUND(GREATEST(0,COALESCE(v.units,0))/30,2) daily,IF(v.units>0,ROUND(COALESCE(q.qty,0)*30/v.units,1),NULL) cover,CEIL(GREATEST(0,GREATEST(i.reorder_level,COALESCE(v.units,0)*14/30)-COALESCE(q.qty,0))) needed, v.last_sale FROM @pitems i LEFT JOIN (SELECT item_id,SUM(quantity) qty FROM @pitem_quantities GROUP BY item_id) q ON q.item_id=i.item_id LEFT JOIN (SELECT t.item_id,SUM(IF(s.sale_time>=?,t.quantity_purchased,0)) units,MAX(IF(t.quantity_purchased>0,s.sale_time,NULL)) last_sale FROM @psales_items t JOIN @psales s ON s.sale_id=t.sale_id WHERE s.sale_status=? GROUP BY t.item_id) v ON v.item_id=i.item_id WHERE i.deleted=0 AND i.stock_type=0 ORDER BY needed DESC,i.name",[date('Y-m-d',strtotime('-29 days')),COMPLETED]);
$table(['الصنف','المتوفر','متوسط يومي','يكفي لأيام','المقترح','آخر بيع'],$plan);
?>
<h3>أسعار التوريد خلال الفترة</h3>
<?php $table(['الصنف','المورد','أقل سعر مسجل','أعلى سعر','آخر تاريخ'],$all("SELECT i.name,v.company_name,MIN(t.item_unit_price),MAX(t.item_unit_price),MAX(r.receiving_time) FROM @preceivings_items t JOIN @preceivings r ON r.receiving_id=t.receiving_id JOIN @pitems i ON i.item_id=t.item_id LEFT JOIN @psuppliers v ON v.person_id=r.supplier_id WHERE r.receiving_time>=? AND r.receiving_time<? AND t.quantity_purchased>0 GROUP BY t.item_id,i.name,r.supplier_id,v.company_name ORDER BY i.name,MIN(t.item_unit_price)",$range)); ?>
<h3>مساعد المتجر المحلي</h3><div class="tools"><input id="ask-store" placeholder="كم ربحت؟ ماذا أشتري؟"><button type="button" id="ask-go" class="btn btn-primary">اسأل</button></div><p id="answer" role="status"></p>
<script>
document.getElementById('ask-go').onclick=()=>{
 const q=document.getElementById('ask-store').value;
 document.getElementById('answer').textContent=/ربح|أرباح/.test(q)?<?= json_encode('ربح الفترة التقديري '.$money($book['profit'])) ?>:/بيع|مبيعات/.test(q)?<?= json_encode('صافي مبيعات الفترة '.$money($book['sold']['revenue'])) ?>:/مصروف|صرف/.test(q)?<?= json_encode('مصروفات الفترة '.$money($book['spend'])) ?>:/اشتري|أشتري|شراء/.test(q)?<?= json_encode('الأولوية حسب العجز المتوقع · '.implode('، ',array_map(fn($row)=>$row['name'].' × '.$row['needed'],array_slice(array_filter($plan,fn($row)=>$row['needed']>0),0,5))),JSON_HEX_TAG) ?>:'جرّب سؤالاً عن ربح الفترة أو المبيعات أو المصروفات أو الشراء.';
};
</script></section>

<section id="lots"><h3>جرد الدفعات حسب المخزن</h3>
<p>سجّل إجمالي الكمية الفعلية لكل تاريخ على حدة. يبدأ تتبع الصنف في المخزن عند تسجيل أول دفعة. يتوقف البيع حتى يطابق مجموع الدفعات رصيد المخزون، ويُصرف من الأقرب انتهاءً أولًا. بعد مرتجع عميل أو تسوية، راجع الدفعات قبل البيع مجددًا.</p>
<?php $form('lot','lots'); ?>
<label>الصنف<select name="ref"><?php $options($products) ?></select></label>
<label>المخزن<select name="loc"><?php $options(model(\App\Models\Stock_location::class)->get_allowed_locations('items')) ?></select></label>
<label>تاريخ الانتهاء<input type="date" name="expiry" required></label>
<label>الكمية الفعلية<input type="number" name="qty" min="0" step="0.001" required></label>
<label>السبب<input name="note" required></label>
<?php $end('تثبيت الجرد');
$table(['الصنف','المخزن','الصلاحية','الكمية','المصدر أو رقم الشراء'],$all("SELECT i.name,l.location_name,b.expiry,b.qty,IF(b.source_id=0,'جرد',b.source_id) ref FROM @pops_lots b JOIN @pitems i ON i.item_id=b.item JOIN @pstock_locations l ON l.location_id=b.loc WHERE b.qty>0 ORDER BY b.expiry"));
?>
<h3>الكميات غير الموزعة على دفعات</h3>
<?php $table(['الصنف','المخزن','الرصيد','مجموع الدفعات','الفرق'],$all("SELECT i.name,l.location_name,q.quantity,SUM(b.qty),q.quantity-SUM(b.qty) diff FROM @pops_lots b JOIN @pitems i ON i.item_id=b.item JOIN @pstock_locations l ON l.location_id=b.loc JOIN @pitem_quantities q ON q.item_id=b.item AND q.location_id=b.loc GROUP BY b.item,b.loc,i.name,l.location_name,q.quantity HAVING diff<>0")); ?>
</section>
<section id="accounts"><h3>دفتر اليومية وميزان المراجعة</h3>
<p>يعرض القيود المسجلة منذ تشغيل التحديث. لا يشمل أرصدة ما قبل التحديث أو الحركات غير المرحلة. راجع القيود قبل اعتماد النتائج.</p>
<?php
$selector=service('request')->getGet('gl');
$pageNumber=service('request')->getGet('pg');
$book=\App\Libraries\AuditBook::read($from,$to,is_string($selector)?$selector:'',is_numeric($pageNumber)?(int)$pageNumber:1);
$balances=$book['b'];$which=$book['account'];
$linkFor=static fn($account,$page=1)=>esc(site_url('home/desk').'?'.http_build_query(['from'=>$from,'to'=>$to,'gl'=>$account,'pg'=>$page]).'#accounts','attr');
?>
<div class="alert <?= $book['ok']?'alert-success':'alert-danger' ?>" role="status">
<?= $book['ok']?'تساوى إجمالي المدين والدائن للقيود المسجّلة.':'يوجد فرق في الميزان أو قيود بحسابات غير معروفة أو مبالغ غير صالحة. راجع اليومية قبل الإقفال.' ?>
المدين <?= $money($book['debits']) ?> · الدائن <?= $money($book['credits']) ?>
</div>
<?php if(date_default_timezone_get()==='America/New_York'): ?>
<div role="alert" class="alert alert-warning">توقيت النظام هو نيويورك. إذا كان المتجر في اليمن، اختر Asia/Aden من <a href="<?= esc(site_url('config'),'attr') ?>">إعدادات النظام</a> قبل بدء الوردية، ثم تحقّق من وقت الفاتورة. لن تتغيّر تواريخ الفواتير السابقة.</div>
<?php endif ?>
<h3>ميزان المراجعة</h3>
<p>الرصيد الموجب مدين والسالب دائن. الرصيد السابق يشمل القيود قبل بداية الفترة.</p>
<?php $table(['الرمز','الحساب','السابق','مدين','دائن','الختامي'],$book['trial']); ?>
<h3>مطابقة الأرصدة</h3>
<?php $table(['المقارنة','الأستاذ','السجل المقابل','الفرق'],$book['checks']); ?>
<p>راجع الفروق مع مستندات الافتتاح والحركات القديمة وغير المرحّلة. قد تختلف تواريخ الصندوق عند ترحيل حركة بأثر رجعي. قيمة المخزون بتكلفة بطاقة الصنف الحالية تقديرية وتظهر عند اختيار تاريخ اليوم نهايةً للفترة. لا تنشئ هذه الشاشة قيود تسوية.</p>
<h3><?= $which===''?'دفتر اليومية':'دفتر الأستاذ · '.esc(Ops::ACCOUNTS[$which]) ?></h3>
<form method="get" action="<?= site_url('home/desk') ?>#accounts" class="opform hidden-print">
<input type="hidden" name="from" value="<?= esc($from) ?>"><input type="hidden" name="to" value="<?= esc($to) ?>">
<label>عرض حركة الحساب<select name="gl"><option value="">كل القيود</option>
<?php foreach(Ops::ACCOUNTS as $number=>$name): ?><option value="<?= (int)$number ?>" <?= $which===(string)$number?'selected':'' ?>><?= $number.' · '.esc($name) ?></option><?php endforeach ?>
</select></label><button type="submit" class="btn btn-primary">عرض</button>
<a href="<?= $linkFor('') ?>" class="btn btn-default">كل القيود</a>
<button type="button" class="btn btn-default" onclick="window.print()">طباعة الصفحة</button>
</form>
<?php if($which!==''): $bal=$balances[$which]; ?>
<div class="metric">السابق <?= $money($bal[5]) ?> · مدين <?= $money($bal[2]) ?> · دائن <?= $money($bal[3]) ?> · الختامي <?= $money($bal[6]) ?></div>
<?php endif ?>
<p>الصفحة <?= $book['page'] ?> من <?= $book['pages'] ?> · عدد القيود <?= $book['count'] ?> · الأرصدة والمجاميع لكامل الفترة</p>
<?php $table(array_merge(['القيد','التاريخ','المرجع','رقم الموظف','البيان'],$which===''?['مدين','دائن','المبلغ']:['الحساب المقابل','مدين','دائن','الرصيد']),$book['rows']); ?>
<div class="hidden-print">
<?php if($book['page']>1): ?><a class="btn btn-default" href="<?= $linkFor($which,$book['page']-1) ?>">السابق</a><?php endif ?>
<?php if($book['page']<$book['pages']): ?><a class="btn btn-primary" href="<?= $linkFor($which,$book['page']+1) ?>">التالي</a><?php endif ?>
</div>


<h3>نتيجة أعمال الفترة</h3>
<p>من <?= esc($from) ?> إلى <?= esc($to) ?> · من القيود المسجلة فقط. لا تشمل الحركات السابقة غير المرحّلة.</p>
<?php
$income=[];$net='0.00';
foreach([401,501,402,403,502,503,504,505,404,506] as $code){
    $impact=bcsub('0',$balances[$code][4],2);
    $net=bcadd($net,$impact,2);
    $income[]=[Ops::ACCOUNTS[$code],$impact];
    if($code===501)$income[]=['مجمل الربح',$net];
}
$income[]=['صافي النتيجة',$net];
$table(['البند','الأثر على الربح'],$income);
?>
<h3>مستحقات الموظفين</h3>
<p>الموجب مستحق للموظف والسالب مستحق عليه. يشمل الرصيد الختامي جميع حركات دفتر الموظف حتى نهاية الفترة.</p>
<?php
$staffRows=$all("SELECT l.person_id, CONCAT_WS(' ',p.first_name,p.last_name) employee_name,
 SUM(IF(l.transaction_date < ?,IF(l.entry_type IN ('debit','open_dr','opening_debit'),-l.amount,l.amount),0)) prior_due,
 SUM(IF(l.transaction_date >= ? AND l.source_type='salary',l.amount,0)) wages,
 SUM(IF(l.transaction_date >= ? AND l.source_type='bonus',l.amount,0)) bonus,
 SUM(IF(l.transaction_date >= ? AND l.source_type='advance',l.amount,0)) advances,
 SUM(IF(l.transaction_date >= ? AND l.source_type='deduction',l.amount,0)) deducted,
 SUM(IF(l.transaction_date >= ? AND l.source_type='salary_paid',l.amount,0)) paid,
 SUM(IF(l.transaction_date >= ? AND l.source_type='repay',l.amount,0)) repaid,
 SUM(IF(l.entry_type IN ('debit','open_dr','opening_debit'),-l.amount,l.amount)) net_due
 FROM @paccount_ledger l LEFT JOIN @ppeople p ON p.person_id=l.person_id
 WHERE l.party_type='employee' AND l.transaction_date < ?
 GROUP BY l.person_id,p.first_name,p.last_name ORDER BY employee_name",
 array_merge(array_fill(0,7,$from),[$range[1]]));
$table(['الرقم','الموظف','السابق','رواتب','مكافآت','سلف','خصومات','مدفوع','سداد سلفة','الرصيد الختامي'],$staffRows);
?>

<h3>إضافة قيد غير نقدي</h3>
<?php $form('journal','accounts');foreach(['dr'=>'مدين','cr'=>'دائن'] as $key=>$label): ?>
<label><?= $label ?><select name="<?= $key ?>"><?php $options(array_diff_key(Ops::ACCOUNTS,[101=>1])) ?></select></label><?php endforeach ?>
<label>المبلغ<input name="amount" type="number" min="0.01" step="0.01" required></label><label>البيان<input name="note" required></label>
<?php $end('ترحيل القيد'); ?>
<h3>سقوف العملاء ومراجعة التحصيل</h3>
<?php $form('credit','accounts'); ?>
<label>العميل<select name="ref" required><?php $options(array_column($all("SELECT c.person_id,CONCAT_WS(' ',p.first_name,p.last_name) label FROM @pcustomers c JOIN @ppeople p ON c.person_id=p.person_id WHERE c.deleted=0 ORDER BY label"),'label','person_id')) ?></select></label>
<label>سقف الدين<input type="number" name="amount" min="0" step="0.01" required></label><label>مهلة بالأيام<input type="number" name="days" min="1" max="3650" value="30"></label>
<?php $end();$table(['العميل','السقف','المهلة','الرصيد','تاريخ آخر قيد'],$all("SELECT CONCAT_WS(' ',p.first_name,p.last_name) label,l.ceiling,l.days,COALESCE(b.balance,0),b.recent FROM @pops_limits l JOIN @ppeople p ON l.person_id=p.person_id LEFT JOIN (SELECT person_id,SUM(IF(entry_type IN ('debit','opening_debit','open_dr'),amount,-amount)) balance,MAX(transaction_date) recent FROM @paccount_ledger WHERE party_type='customer' GROUP BY person_id) b ON b.person_id=l.person_id")); ?>
</section>
<section id="controls"><h3>صلاحيات التشغيل</h3>
<p>تُطبّق فوق صلاحيات الوحدات الحالية. التحويل والتحصيل الأجنبي للمدير افتراضيًا. تبقى قيود المدير العامة سارية.</p>
<?php $form('permission','controls'); ?>
<label>الموظف<select name="ref"><?php $options(array_column($all("SELECT e.person_id,CONCAT_WS(' ',p.first_name,p.last_name,e.username) title FROM @pemployees e JOIN @ppeople p ON p.person_id=e.person_id WHERE e.deleted=0"),'title','person_id')) ?></select></label>
<label>العملية<select name="perm"><?php $options(Ops::PERMS) ?></select></label>
<label>القرار<select name="allow"><option value="0">منع</option><option value="1">سماح</option></select></label>
<?php $end('حفظ القرار');
$decisions=[];foreach($all('SELECT e.username,a.action_name,a.allowed FROM @ppro_acl a JOIN @pemployees e ON e.person_id=a.employee ORDER BY e.username') as $d)$decisions[]=[$d['username'],Ops::PERMS[$d['action_name']],$d['allowed']?'سماح':'منع'];
$table(['المستخدم','العملية','القرار'],$decisions);?>
<h3>ضوابط البيع</h3>
<?php $form('rules','controls');foreach(['shift'=>'اشتراط فتح وردية','receipt'=>'اشتراط فاتورة أصلية للمرتجع','margin'=>'منع البيع بأقل من التكلفة','approval'=>'التسوية السريعة للمدير فقط'] as $key=>$label): ?>
<label><input type="checkbox" name="<?= $key ?>" value="1" <?= $rules[$key]?'checked':'' ?>> <?= $label ?></label>
<?php endforeach;$end('حفظ السياسات'); ?>
<h3>عرض أو سعر جملة محدد المدة</h3>
<p>يسري سعر الوحدة عند إضافة الصنف للفاتورة ووصول الكمية للحد المحدد. لا يُجمع مع خصم العميل. احذف الصنف وأعد إضافته عند تغيير كمية العرض.</p>
<?php $form('offer','controls'); ?>
<label>الصنف<select name="ref"><?php $options($products) ?></select></label>
<label>سعر الحبة<input type="number" name="amount" step=".01" min=".01" required></label>
<label>من كمية<input type="number" name="min" min="1" value="1"></label>
<label>من<input type="date" name="start" value="<?= $today ?>" required></label>
<label>إلى<input type="date" name="end" value="<?= $today ?>" required></label>
<?php $end('حفظ العرض');$table(['الصنف','السعر','الحد الأدنى','من','إلى'],$all('SELECT i.name,o.price,o.minimum,o.starts,o.ends FROM @pops_offers o JOIN @pitems i ON i.item_id=o.item ORDER BY o.ends DESC')); ?>
<h3>أسعار الصرف والحاسبة</h3><p>السعر بالعملة الأساسية للوحدة الأجنبية. يسري على الدفعات الجديدة في شاشة البيع.</p>
<?php $form('rate','controls'); ?>
<label>العملة<select name="code"><option>USD</option><option>SAR</option></select></label><label>السعر<input type="number" min="0.000001" step="0.000001" name="rate" required></label>
<?php $end();$rates=$all('SELECT code,rate,moment FROM @pops_rates ORDER BY id DESC LIMIT 50');$table(['العملة','السعر','التوقيت'],$rates);if($rates): ?>
<div class="tools"><select id="fx-rate"><?php foreach($rates as $r): ?><option value="<?= esc($r['rate']) ?>"><?= esc(implode(' · ',$r)) ?></option><?php endforeach ?></select><input type="number" min="0" id="fx-sum" value="1"><output id="fx-result"></output></div>
<script>
(()=>{const fx=()=>document.getElementById('fx-result').textContent=(document.getElementById('fx-sum').value*document.getElementById('fx-rate').value).toFixed(2)+' ر.ي';document.getElementById('fx-sum').oninput=fx;document.getElementById('fx-rate').onchange=fx;fx()})();
</script><?php endif ?></section>
<section id="audit"><h3>سجل العمليات · آخر ٥٠٠ حركة للفترة</h3>
<?php $table(['الوقت','المستخدم','الحركة','المرجع','البيان','النقد','الوردية'],$all("SELECT e.moment,CONCAT_WS(' ',p.first_name,p.last_name),e.kind,e.ref_id,e.detail,e.cash,e.shift_id FROM @pops_events e LEFT JOIN @ppeople p ON p.person_id=e.actor WHERE e.moment>=? AND e.moment<? ORDER BY e.id DESC LIMIT 500",$range)); ?>
<h3>تفاصيل المرتجعات المرتبطة بفاتورة</h3>
<?php $table(['مرتجع','الأصل','الصنف','الكمية','السبب'],$all("SELECT r.refund,r.original,i.name,r.qty,r.reason FROM @pops_returns r JOIN @psales s ON s.sale_id=r.refund JOIN @pitems i ON i.item_id=r.item WHERE s.sale_time>=? AND s.sale_time<? ORDER BY r.refund DESC",$range)); ?>
</section>
<?php endif ?>
</main>
<script>
(()=>{
 const desk=document.getElementById('store-desk');

 const safeCell=value=>{
   let s=String(value).trim();
   if(/^[=+@-]/.test(s)&&!/^[-+]?\d+(\.\d+)?$/.test(s))s="'"+s;
   return '"'+s.replace(/"/g,'""')+'"';
 };
 desk.querySelectorAll('.opscroll table').forEach((table,i)=>{
   const panel=document.createElement('div');
   panel.className='tools';
   const q=document.createElement('input');
   q.type='search';q.placeholder='بحث داخل الجدول';q.setAttribute('aria-label',q.placeholder);
   const rows=Array.from(table.tBodies[0].rows);
   const count=document.createElement('span');
   q.oninput=()=>{
     const key=q.value.trim().toLowerCase();
     rows.forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(key));
     count.textContent=key?'الصفوف الظاهرة '+rows.filter(r=>!r.hidden).length+' من '+rows.length+' · الإجماليات الأصلية لا تتغير':'';
   };
   const button=document.createElement('button');
   button.type='button';button.className='btn btn-default';button.textContent='تصدير الصفوف الظاهرة CSV';
   button.onclick=()=>{
     const csv=Array.from(table.rows).filter(r=>!r.hidden).map(r=>Array.from(r.cells,c=>safeCell(c.textContent)).join(',')).join('\r\n');
     const link=document.createElement('a');
     link.href=URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}));
     link.download='Alsalhi-'+table.closest('section').id+'-'+(i+1)+'-<?= $from ?>-<?= $to ?>.csv';
     link.click();setTimeout(()=>URL.revokeObjectURL(link.href),5000);
   };
   panel.append(q,button,count);table.parentElement.before(panel);
 });

 function select(){
 const pages=[...desk.querySelectorAll('section')],page=pages.find(x=>x.id===location.hash.slice(1))||pages[0];
 pages.forEach(x=>x.classList.toggle('active',x===page));
 desk.querySelectorAll('.tabs a').forEach(x=>x.classList.toggle('active',x.hash==='#'+page.id));
 document.getElementById('op-range').action=location.pathname+'#'+page.id;
 }
 window.addEventListener('hashchange',select);select();
 desk.querySelectorAll('.opform').forEach(f=>f.onsubmit=()=>{f.querySelector('button').disabled=true});
})();
</script>
<?= view('partial/footer') ?>
