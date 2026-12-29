<dialog id="stockFix" dir="rtl" style="width:430px;max-width:95%;border:none;border-radius:12px;padding:22px;color:#213748;box-shadow:0 10px 50px #0003">
<style>#stockFix::backdrop{background:#182c4177}#stockFix label{display:block;margin-top:12px}#stockFix input,#stockFix select{margin-top:5px}#stockFix output{padding:12px;background:#ebf8f6;color:#146256;margin:12px 0}#stockFix h4{margin-top:0}</style>
<form id="stockFixForm">
<?= csrf_field() ?>
<h4>تسوية المخزون</h4>
<b id="sfName"></b>
<p>الرصيد الحالي بالحبة أو الوحدة الأساسية <strong id="sfCurrent" dir="ltr"></strong></p>
<label>نوع التسوية<select class="form-control" name="operation"><option value="add">إضافة كمية إلى الرصيد الحالي</option><option value="count">ضبط الرصيد على الكمية الفعلية</option></select></label>
<label><span id="sfLabel">الكمية المضافة</span><input class="form-control" dir="ltr" name="amount" inputmode="decimal" required autocomplete="off"></label>
<label>سبب التسوية<input class="form-control" name="reason" maxlength="100" value="جرد المخزن" required></label>
<output aria-live="polite"></output>
<p class="text-muted"><?= $fromSale ? 'احسب الكمية قبل خصم الفاتورة المفتوحة. سيُخصم المباع عند إتمام البيع فقط.' : 'تُسجّل التسوية في حركة الصنف باسم المستخدم الحالي.' ?></p>
<div role="alert" class="text-danger"></div>
<button type="submit" class="btn btn-success">حفظ التسوية</button>
<button type="button" class="btn btn-default" id="sfClose">إلغاء</button>
</form></dialog>
<script>
(()=>{
const dlg=document.getElementById('stockFix'), f=dlg.querySelector('form'), el=f.elements, save=f.querySelector('[type=submit]'), msg=f.querySelector('[role=alert]');
const sale=<?= $fromSale?'true':'false' ?>, base=<?= json_encode(site_url('items/quickStock')) ?>;
let current, url, key, busy=false;
function val(){return el.amount.value.trim().replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٫,]/g,'.')}
function preview(){
 const count=el.operation.value==='count', n=val(), before=Math.round(Number(current)*1000), units=Math.round(Number(n)*1000);
 const after=count?units:before+units;
 document.getElementById('sfLabel').textContent=count?'الكمية الفعلية كاملة':'الكمية المضافة';
 const valid=/^\d{1,12}(\.\d{1,3})?$/.test(n)&&after!==before&&after<=999999999999999;
 f.querySelector('output').textContent=valid?'الرصيد بعد التسوية  '+(after/1000)+'   |   الفرق  '+((after-before)/1000):'أدخل كمية تغيّر الرصيد، حتى ٣ منازل عشرية.';
 save.disabled=!valid||busy;
}
f.oninput=preview; f.onchange=preview;
dlg.addEventListener('cancel',e=>{if(busy)e.preventDefault()});
document.getElementById('sfClose').onclick=()=>{if(!busy)dlg.close()};
for(const k of ['keydown','keyup','keypress'])dlg.addEventListener(k,e=>e.stopPropagation());
async function openFix(id,loc){
 if(busy||dlg.open)return;
 busy=true;key=id+'-'+loc;url=base+'/'+id+'/'+loc;
 try{
 const d=await (await fetch(url,{cache:'no-store'})).json();
 if(!d.success)return alert(d.message);
 current=d.qty;f.reset();msg.textContent='';
 document.getElementById('sfName').textContent=d.name+' · '+d.location;
 document.getElementById('sfCurrent').textContent=Number(current);
 dlg.showModal();el.amount.focus();
 }catch{alert('تعذر قراءة المخزون. تحقق من تسجيل الدخول وصلاحية الأصناف.')}
 finally{busy=false;preview()}
}
f.onsubmit=async e=>{
 e.preventDefault();preview();if(save.disabled)return;
 const data=new FormData(f);data.set('expected',current);data.set('amount',val());
 busy=true;save.disabled=true;
 try{
 const d=await (await fetch(url,{method:'POST',body:data})).json();
 if(!d.success){msg.textContent=d.message;return}
 dlg.close();
 if(sale){
 document.querySelectorAll('[data-balance="'+key+'"]').forEach(s=>s.textContent=Number(d.qty));
 if(document.getElementById('blocked-stock')){location.assign(<?= json_encode(site_url('sales')) ?>);return} document.getElementById('item')?.focus();
 }else table_support.refresh();
 }catch{msg.textContent='تعذر تأكيد النتيجة. تحقق من الرصيد قبل المحاولة مجدداً.'}
 finally{busy=false;preview()}
};
if(sale){
 document.querySelectorAll('.sf-open').forEach(b=>b.onclick=()=>openFix(b.dataset.id,b.dataset.loc));
}else{
 const t=document.getElementById('table');
 const mark=()=>t.querySelectorAll('a[href*="/items/inventory/"]').forEach(a=>{
 if(!a.hasAttribute('data-adjust')){a.dataset.adjust='1';a.title='تسوية المخزون';a.textContent='تسوية';a.className='btn btn-xs btn-primary'}
 });
 new MutationObserver(mark).observe(t,{childList:true,subtree:true});mark();
 t.addEventListener('click',e=>{
 const a=e.target.closest('a[href*="/items/inventory/"]');if(!a)return;
 e.preventDefault();e.stopImmediatePropagation();
 openFix(a.href.split('/inventory/')[1].split(/[?#/]/)[0],document.getElementById('stock_location')?.value||<?= (int)($stock_location ?? 0) ?>);
 },true)
}
})();
</script>
