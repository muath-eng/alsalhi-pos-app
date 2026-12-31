<div id="pick7" dir="rtl">
<style>
#add_item_form .r7-search{float:none!important;display:block!important;width:100%!important;max-width:100%!important;clear:both;margin:0!important}
#add_item_form #item{width:100%!important;max-width:100%;height:41px;font-size:16px}
#pick7{font:14px/1.6 Tahoma,Arial;color:#1c3447;text-align:right;white-space:normal;margin-top:6px}
#pick7 [hidden]{display:none!important}
#pick7 .p-panel{padding:12px;border:1px solid #badad5;background:#f1f9f7;border-radius:11px;margin-block:7px}
#pick7 .p-row{display:flex;gap:7px;align-items:center;justify-content:flex-start;flex-wrap:wrap}
#pick7 .p-end{justify-content:space-between}
#pick7 strong{font-size:16px;overflow-wrap:anywhere}
#pick7 button,#pick7 select,#pick7 input:not([type=checkbox]){font:inherit;min-height:39px;color:#12344c;border:1px solid #a1bfcb;background:white;border-radius:7px;padding:6px 10px;max-width:100%}
#pick7 button:hover,#pick7 button:focus-visible,#pick7 input:focus-visible{outline:2px solid #0c8274;outline-offset:1px}
#pick7 button[aria-pressed=true],#pick7 #p-add{background:#066957;border-color:#066957;color:white;font-weight:bold}
#pick7 label{font-weight:normal;margin:0;float:none;width:auto;text-align:right;white-space:normal}
#pick7 button:disabled{opacity:.6}#pick7 input:not([type=checkbox]){width:120px;direction:ltr;text-align:center}
#pick7 #p-msg{font-size:13px;color:#355367;min-height:19px}#pick7 #p-msg.bad{color:#9f2917;font-weight:bold}
#pick7 .choice-group{margin:8px 0}
#pick7 .p-title{font-size:13px;color:#365e70;font-weight:bold;min-width:48px}
#pick7 .choice-group button{min-height:38px;padding:5px 10px;cursor:pointer}
#pick7 #p-presets button{color:#07574e;background:#fff;border-color:#8cbab2}
#pick7 #p-options{margin:9px 0;padding:9px;border-radius:7px;background:#e2f0ef}
#pick7 #p-options label{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
#pick7 #p-note{display:block;font-size:12px;color:#355367}
#pick7 #p-options select{padding:4px;min-width:145px}
#pick7 .choice-group button:focus-visible{outline:3px solid #0c8274}#pick7 #p-preview{font-weight:bold;margin:7px 0}
#pick7 .p-summary{border-top:1px solid #c0dbd7;padding-top:8px;margin-top:10px}
#pick7 .p-fast{display:flex;align-items:center;gap:6px;font-size:13px}
#pick7 .p-fast input{margin:0}
#pick7 #p-preview.bad{color:#a53412}
#pick7 #p-budget{margin-inline-start:5px;border-color:#087768;font-weight:bold}
#pick7 #p-money{padding:10px;margin:8px 0;background:#e0f1ec;border-radius:8px}
#pick7 #p-money input[name=sale_amount]{font-size:18px;font-weight:bold;width:132px}
#pick7 #p-kg-label{display:block;margin-top:7px;font-weight:bold}
#pick7 #p-money-info{color:#245368;margin-bottom:6px}
#pick7 #p-preview{flex:1 1 220px;overflow-wrap:anywhere}
#pick7 #p-preview.rounded{color:#874808}
@media(max-width:560px){#pick7 .p-panel{padding:8px}#pick7 #p-add{width:100%}#pick7 .p-row{gap:6px}}
</style>
<div class="p-row p-end"><span id="p-msg" role="status" aria-live="polite">اختر الصنف أو امسح الباركود، ثم اختر الوحدة.</span>
<label class="p-fast"><input type="checkbox" id="p-fast"> مسح سريع بوحدة الباركود</label></div>
<div class="p-panel" id="p-editor" hidden>
<div class="p-row p-end"><strong id="p-product"></strong><button type="button" id="p-cancel">تغيير الصنف · Esc</button></div>
<div id="p-info"></div>
<div class="p-row choice-group" role="group" aria-label="وحدات العدد"><span class="p-title">بالعدد</span><div class="p-row" id="p-units"></div></div>
<div id="p-mass" class="p-row choice-group" role="group" aria-label="وحدات الوزن"><span class="p-title">بالوزن</span><div class="p-row" id="p-weights"></div>
<?php if(!$pBuy&&($mode??'sale')==='sale'): ?>
<button type="button" id="p-budget" aria-pressed="false" aria-controls="p-money">البيع بالمبلغ</button>
<?php endif ?>
</div>
<?php if(!$pBuy&&($mode??'sale')==='sale'): ?>
<div id="p-money" hidden>
<div id="p-money-info"></div>
<div class="p-row">
<label>المبلغ <input type="text" inputmode="decimal" autocomplete="off" maxlength="13" name="sale_amount" placeholder="100" aria-describedby="p-preview" disabled> <span id="p-currency"></span></label>
<button type="button" data-budget="100">١٠٠</button>
<button type="button" data-budget="200">٢٠٠</button>
<button type="button" data-budget="500">٥٠٠</button>
<button type="button" data-budget="1000">١٠٠٠</button>
</div>
<label id="p-kg-label" hidden><input type="checkbox" name="kg_confirm" value="1" disabled> أؤكد أن السعر والرصيد لهذا الصنف بالكيلو</label>
</div>
<?php endif ?>
<div id="p-presets" class="p-row choice-group" role="group" aria-label="أوزان سريعة"><span class="p-title">سريع</span><button type="button" data-kg="0.125">ثمن كيلو</button><button type="button" data-kg="0.25">ربع كيلو</button>
<button type="button" data-kg="0.5">نصف كيلو</button><button type="button" data-kg="0.75">ثلاثة أرباع كيلو</button>
<button type="button" data-kg="1">كيلو كامل</button>
</div>
<div id="p-options" hidden>
<div class="p-row">
<label><span id="p-how">التحويل</span><select name="conversion" disabled></select></label>
<label id="p-inner-label"><span>حبات الباكت</span><input type="text" name="pack_size_line" inputmode="numeric" maxlength="6" disabled autocomplete="off"></label>
<label id="p-size-label"><span id="p-size-name"></span><input type="text" name="unit_size" inputmode="numeric" maxlength="6" disabled autocomplete="off"></label>
</div>
<small id="p-note"></small>
</div>
<input type="hidden" name="market_unit" value="auto"><input type="hidden" name="picked_id"><input type="hidden" name="picked_version">
<div class="p-row">
<label id="p-n-label">العدد <input type="text" inputmode="numeric" name="unit_count" value="1" autocomplete="off"></label>
<?php if($pBuy): ?><label hidden id="p-c-label">تكلفة العبوة الواحدة <input type="text" inputmode="decimal" name="package_cost" placeholder="اختياري"></label><?php endif ?>
<div hidden id="p-scale" class="p-row">
<label>الوزن <input name="weight" type="text" inputmode="decimal" autocomplete="off"></label>
<button type="button" id="scale-read">قراءة الميزان</button>
<select id="scale-speed" aria-label="سرعة المنفذ"><option>9600</option><option>4800</option><option>2400</option><option>19200</option><option>115200</option></select>
</div></div>
<div class="p-row p-end p-summary"><span id="p-preview" role="status"></span><button type="button" id="p-add">إضافة للفاتورة · Enter</button></div>
</div></div>
<script>
(()=>{
 const box=document.getElementById('pick7'), form=box.closest('form'), input=form.querySelector('#item');
 const get=k=>document.getElementById('p-'+k), field=k=>form.elements.namedItem(k);
 const unit=field('market_unit'), weight=field('weight'), count=field('unit_count'), cost=field('package_cost'), message=get('msg');
 const budget=get('budget'), money=field('sale_amount'), confirmKg=field('kg_confirm');
 const buy=!!cost, editor=get('editor'), preview=get('preview'), add=get('add'), fast=get('fast');
 const endpoint=<?= json_encode(site_url(($pBuy?'receivings':'sales').'/unitinfo'),JSON_HEX_TAG) ?>;
 const csrf=<?= json_encode(csrf_token()) ?>, fingerprint=<?= json_encode(csrf_hash()) ?>;
 const currency=<?= json_encode($config['currency_symbol']??'ر.ي',JSON_HEX_TAG) ?>;
 const basis=field('conversion'), size=field('unit_size'), inner=field('pack_size_line');
 const digits=v=>/^[1-9]\d{0,5}$/.test(v);
 const remember='r7-fast-'+(buy?'buy':'sale')+'-'+<?= (int)session('person_id') ?>;
 const clean=v=>v.trim().replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-1632)).replace(/[٫,]/g,'.');
 const fmt=(v,d=3)=>Number(v).toLocaleString('en-US',{maximumFractionDigits:d});
 const grams={kg:1000,gram:1,mg:.001,ton:1000000}, weights=()=>unit.value in grams;
 let row=null, serial=0, sending=false, waiting=false;
 input.closest('li')?.classList.add('r7-search');input.setAttribute('autocomplete','off');
 try{fast.checked=localStorage.getItem(remember)==='on'}catch{}
 fast.onchange=()=>{try{localStorage.setItem(remember,fast.checked?'on':'off')}catch{}};
 const tell=(t,err=false)=>{message.textContent=t;message.classList.toggle('bad',err)};
 function clear(focus=false){
   if(sending)return;
   resetBudget();
   serial++;row=null;waiting=false;editor.hidden=true;unit.value='auto';count.value='1';count.disabled=false;weight.value='';weight.disabled=true;
   basis.disabled=size.disabled=inner.disabled=true;basis.value=size.value=inner.value='';
   field('picked_id').value='';field('picked_version').value='';
   if(cost){cost.value='';cost.disabled=true}
   tell('اختر الصنف أو امسح الباركود، ثم اختر الوحدة.');
   if(focus){input.value='';input.focus()}
 }
 function select(k,focus=true){
   if(!row||!row.units[k])return;
   resetBudget();
   const preserve=weights()&&row.units[k].mass, lastMode=preserve?basis.value:'', lastSize=preserve?size.value:'';
   unit.value=k;
   for(const b of box.querySelectorAll('[data-key]'))b.setAttribute('aria-pressed',String(b.dataset.key===k));
   const byWeight=weights(),custom=!byWeight&&!row.units[k].factor;
   count.disabled=byWeight;get('n-label').hidden=byWeight;
   weight.disabled=!byWeight;get('scale').hidden=!byWeight;
   weight.value='';weight.placeholder=({kg:'0.25',gram:'250',mg:'125000',ton:'0.25'})[k]||'';
   count.value='1';if(cost){cost.value='';cost.placeholder=row.units[k].cost||'اختياري'}
   basis.replaceChildren();size.value=lastSize;inner.value='';
   get('options').hidden=basis.disabled=!(byWeight||custom);
   if(byWeight){
     get('how').textContent='أساس المخزون والسعر';
     if(row.packed&&!row.weighed)basis.add(new Option('اختر أساس التحويل',''));
     basis.add(new Option('بالكيلو','kg'));basis.add(new Option('بالحبة','pieces'));
     if(lastMode)basis.value=lastMode;
   }else if(custom){
     get('how').textContent='محتوى '+row.units[k].label;
     basis.add(new Option('عدد الحبات','pieces'));
     if(k==='carton')basis.add(new Option('عدد الباكتات','packs'));
     basis.add(new Option('الوزن بالجرام','grams'));
     if(row.weighed)basis.value='grams';
     else if(k==='carton'&&row.units.pack?.registered)basis.value='packs';
   }
   refresh();
   if(focus){const dest=byWeight?weight:(!inner.disabled?inner:(!size.disabled?size:count));dest.focus();dest.select()}
 }
 basis.onchange=()=>{inner.value=size.value='';refresh();if(!inner.disabled)inner.focus();else if(!size.disabled)size.focus()};
 function setKG(v){if(!row?.units.kg)return;select('kg',false);weight.value=v;refresh();weight.focus();weight.select()}
 function resetBudget(){
   if(!budget)return;
   budget.setAttribute('aria-pressed','false');
   get('money').hidden=money.disabled=confirmKg.disabled=true;
   money.value='';confirmKg.checked=false;if(row)get('presets').hidden=!!row.serial;
   preview.classList.remove('rounded');
 }
 if(budget){
   get('currency').textContent=currency;
   budget.onclick=()=>{
     if(!row?.units.kg||row.serial||sending)return;
     if(unit.value!=='amount'){
       select('kg',false);
       unit.value='amount';basis.value='kg';
       get('scale').hidden=get('options').hidden=get('presets').hidden=true;
       inner.disabled=size.disabled=true;inner.value=size.value='';
       box.querySelectorAll('[data-key]').forEach(b=>b.setAttribute('aria-pressed','false'));
       budget.setAttribute('aria-pressed','true');
       get('money-info').textContent='سعر الكيلو '+fmt(row.price,8)+' '+currency+' · دقة الوزن جرام واحد';
       get('money').hidden=money.disabled=false;
       get('kg-label').hidden=confirmKg.disabled=!!row.weighed;
     }
     refresh();money.focus();money.select();
   };
   box.querySelectorAll('[data-budget]').forEach(b=>b.onclick=()=>{
      money.value=b.dataset.budget;refresh();money.focus();money.select();
   });
 }
 // Keep exact decimal arithmetic in step with the server's bcdiv(..., 3).
 function quote(){
   weight.value='';add.disabled=true;
   preview.classList.remove('rounded');
   const fail=(t,bad=true)=>{preview.textContent=t;preview.classList.toggle('bad',bad);return false};
   const amount=clean(money.value), price=String(row.price);
   if(!/^\d{1,15}(?:\.\d{1,8})?$/.test(price)||Number(price)<=0)
     return fail('حدّد سعر بيع موجبًا للكيلو في بطاقة الصنف.');
   if(!amount)return fail('أدخل المبلغ لحساب الوزن تلقائيًا.',false);
   if(!/^\d{1,10}(?:\.\d{1,2})?$/.test(amount)||Number(amount)<=0)
     return fail('أدخل مبلغًا موجبًا بمنزلتين عشريتين على الأكثر.');
   const scaled=(v,n)=>{const [whole,part='']=v.split('.');return BigInt(whole+part.padEnd(n,'0'))};
   const rate=scaled(price,8),limit=scaled(amount,8)*1000n;
   const grams=limit/rate;
   if(grams<1n)return fail('المبلغ أقل من ثمن جرام واحد. زد المبلغ.');
   if(grams>999999000n)return fail('الوزن يتجاوز الحد المدعوم.');
   const actual=grams*rate;
   if(actual<500000000n)return fail('قيمة الوزن صغيرة جدًا للتسجيل. زد المبلغ.');
   const kg=String(grams/1000n)+'.'+String(grams%1000n).padStart(3,'0');
   const cents=(actual+500000000n)/1000000000n;
   const label=fmt(grams)+' جرام ('+kg+' كجم) · '+fmt(Number(cents)/100,2)+' '+currency;
   if(row.tracked&&Number(kg)>Number(row.stock))return fail('الرصيد غير كافٍ · المطلوب '+label+' · المتاح '+fmt(row.stock)+' كجم');
   if(!confirmKg.disabled&&!confirmKg.checked)return fail('أكّد أولًا أن سعر الصنف ورصيده بالكيلو.',false);
   weight.value=kg;
   const rounded=actual!==limit;
   preview.textContent=(rounded?'بعد التقريب لأسفل · ':'')+label+' قبل الخصم والضريبة';
   preview.classList.toggle('rounded',rounded);preview.classList.remove('bad');
   add.disabled=sending;
   return true;
 }


 function refresh(){
   if(!row)return false;
   if(unit.value==='amount')return quote();
   const k=unit.value, u=row.units[k], n=clean(count.value), w=clean(weight.value);
   const foreign=field('buy_code')?.value, fx=foreign?Number(field('buy_rate_'+foreign)?.value):0;
   const byWeight=weights(), mode=basis.disabled?'':basis.value;
   const g=byWeight?Number(w)*grams[k]:0;
   const kg=byWeight?mode==='kg':mode==='grams';
   const knownPack=row.units.pack?.factor;
   const nested=mode==='packs';
   get('size-label').hidden=size.disabled=basis.disabled||byWeight&&mode!=='pieces';
   get('inner-label').hidden=inner.disabled=!nested||!!knownPack;
   get('size-name').textContent=byWeight?'وزن الحبة بالجرام':nested?'باكتات الكرتون':kg?'جرام لكل '+u.label:'حبات لكل '+u.label;
   const sub=clean(inner.value), factor=clean(size.value), pack=knownPack||Number(sub);
   let err='', mult=u.factor||1, base;
   if(byWeight){
     get('note').textContent=mode==='pieces'?'يجب أن يساوي الوزن عددًا صحيحًا من الحبات.':'اختر الكيلو فقط إذا كان السعر والرصيد في بطاقة الصنف بالكيلو.';
     if(!mode)err='حدّد أساس السعر والمخزون قبل إضافة الوزن.';
     else if(!/^\d+(\.\d+)?$/.test(w)||!(g>0)||Math.abs(g-Math.round(g))>0.000001||g>999999000||(['mg','gram'].includes(k)&&w.includes('.'))||(w.split('.')[1]?.length||0)>(k==='ton'?6:3)||(k==='ton'&&w.split('.')[0].length>3))
       err='أدخل وزنًا موجبًا بدقة جرام واحد على الأقل.';
     else if(!kg&&(!digits(factor)||Math.round(g)%Number(factor)))err='أدخل وزن الحبة بحيث تكون الكمية عددًا صحيحًا من الحبات.';
     base=Math.round(g)/(kg?1000:Number(factor));
   }else{
     get('note').textContent=(nested&&knownPack?'الباكت = '+knownPack+' حبة. ':'')+(kg?'سعر البطاقة والرصيد بالكيلو. ':'')+'يسري التحويل على هذا السطر فقط.';
     if(!u.factor){
       if(nested&&!knownPack&&(!digits(sub)||Number(sub)<2))err='أدخل عدد الحبات في الباكت، حبتين على الأقل.';
       else if(!digits(factor))err='أدخل '+get('size-name').textContent+'.';
       mult=Number(factor)*(nested?pack:1);
       if(!err&&!kg&&['carton','pack'].includes(k)&&mult<2)err='أدخل حبتين على الأقل في الباكت أو الكرتون.';
     }
     base=Number(n)*mult/(kg?1000:1);
     if(!digits(n)||base>(kg?999999:999999999)||(row.serial&&n!=='1'))err='راجع عدد الوحدات. الصنف التسلسلي يضاف منفردًا.';
   }
   let price=Number(row.price);
   if(cost){cost.disabled=!!foreign||byWeight||kg||!(mult>1);get('c-label').hidden=cost.disabled}
   if(foreign){price=Math.round(Number(clean(field('buy_price').value))*fx*100)/100;if(!(price>0))err='أدخل تكلفة الحبة أو الكيلو بعملة المورد.'}
   else if(cost&&!cost.disabled){
      const value=clean(cost.value);
      if(value&&!/^\d{1,10}(\.\d{1,2})?$/.test(value))err='راجع تكلفة العبوة.';
      else if(value&&(Number(value)<=0||Math.round(Number(value)*100)%mult))err='تكلفة الحبة تتطلب أكثر من منزلتين. راجع تكلفة العبوة.';
      else if(value||u.cost!=null)price=Number(value||u.cost)/mult;
   }
   const shortage=!buy&&row.tracked&&base>Number(row.stock);
   const packPrice=!byWeight&&k!=='piece'?' · '+(buy?'تكلفة ':'سعر ')+u.label+' '+fmt(price*mult/(kg?1000:1),2):'';
   preview.textContent=err||((shortage?'الرصيد غير كافٍ · ':'')+fmt(base)+(kg?' كجم':' حبة')+' × '+fmt(price,4)+' ≈ '+fmt(base*price,2)+' '+currency+packPrice+' قبل الخصم والضريبة');
   preview.classList.toggle('bad',!!err||shortage);
   add.disabled=!!err||sending;
   return !err;
 }
 function submit(legacy=false){
    if(sending||waiting)return;
    if(!legacy){
       if(!row||!refresh())return;
       if(unit.value==='amount')money.value=clean(money.value);
       input.value=row.code;count.value=clean(count.value);weight.value=clean(weight.value);
       size.value=clean(size.value);inner.value=clean(inner.value);if(cost)cost.value=clean(cost.value);
    }
    if(!form.reportValidity())return;
    sending=true;add.disabled=true;tell('جارٍ إضافة الصنف…');
    HTMLFormElement.prototype.submit.call(form);
 }
 async function choose(value,byId=false){
   if(sending)return;
   const key=String(value??'').trim();clear();input.value=key;
   if(!key){tell('اختر صنفًا أولًا.',true);return}
   const ticket=serial;waiting=true;tell('جارٍ تحميل وحدات الصنف…');
   try{
     const r=await fetch(endpoint,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new URLSearchParams({[csrf]:fingerprint,q:key,by_id:byId?'1':'0'}),cache:'no-store',credentials:'same-origin'});
     if(ticket!==serial)return;
     if(r.redirected||[401,403].includes(r.status))throw Error('انتهت الجلسة أو لا توجد صلاحية. سجّل الدخول مجددًا.');
     if(!r.ok)throw Error('تعذر تحميل الوحدة. راجع اتصال جهاز المتجر.');
     const data=await r.json();if(ticket!==serial)return;
     waiting=false;if(!data.ok)throw Error(data.message||'اختر الصنف مجددًا.');
     if(data.item.legacy){submit(true);return}
     row=data.item;input.value=row.name;
     field('picked_id').value=row.id;field('picked_version').value=row.version;
     get('product').textContent=row.name+' · '+row.code;
     get('info').textContent=(row.tracked?'المتوفر بالمخزن '+fmt(row.stock)+' · ':'')+(buy?'تكلفة الوحدة الأساسية ':'سعر الوحدة الأساسية ')+fmt(row.price,4)+' '+currency;
     get('units').replaceChildren();get('weights').replaceChildren();
     get('mass').hidden=get('presets').hidden=!!row.serial;
     if(row.serial)tell('يُضاف الصنف التسلسلي حبة واحدة في كل مرة.');
     for(const [k,u] of Object.entries(row.units)){
       const b=document.createElement('button');b.type='button';b.dataset.key=k;
       b.textContent=u.label+(u.factor>1?' × '+fmt(u.factor):'');b.onclick=()=>select(k);
       get(u.mass?'weights':'units').append(b);
     }
     editor.hidden=false;tell('اختر الوحدة والكمية ثم اضغط إضافة.');
     select(row.auto);
     if(fast.checked&&row.scan&&!weights()&&row.units[row.auto].factor&&!row.serial&&!field('buy_code')?.value)submit();
   }catch(e){if(ticket!==serial)return;clear();tell(e instanceof TypeError||e instanceof SyntaxError?'تعذر الاتصال بالنظام. لم يُضف الصنف. أعد المحاولة.':e.message,true);input.focus();input.select()}
 }
 window.posSelectItem=choose;
 input.addEventListener('input',()=>clear());
 input.addEventListener('focus',()=>{if(row)input.select()});
 get('cancel').onclick=()=>clear(true);add.onclick=()=>submit();
 box.querySelectorAll('[data-kg]').forEach(b=>b.onclick=()=>setKG(b.dataset.kg));
 form.addEventListener('input',e=>{if(e.target!==input)refresh()});
 form.addEventListener('change',refresh);
 form.addEventListener('keydown',e=>{
   if(e.key==='Escape'&&(row||waiting)){e.preventDefault();e.stopPropagation();clear(true)}
   else if(e.key==='Enter'&&e.target.matches('input')&&e.target!==input&&row){e.preventDefault();e.stopPropagation();submit()}
 });
 form.addEventListener('submit',e=>{e.preventDefault();if(row)submit();else if(!waiting)choose(input.value)});
 window.addEventListener('pageshow',e=>{if(e.persisted){sending=false;clear(true)}});
 clear();
 const button=box.querySelector('#scale-read');
 button.onclick=async()=>{
  if(!navigator.serial){message.textContent='المنفذ التسلسلي غير متاح. استخدم قارئ الباركود أو أدخل الوزن يدويًا.';return}
  let port, reader, timer;
  try{
    button.disabled=true;
    port=await navigator.serial.requestPort();
    await port.open({baudRate:Number(box.querySelector('#scale-speed').value)});
    reader=port.readable.getReader();timer=setTimeout(()=>reader.cancel().catch(()=>{}),8500);
    const decoder=new TextDecoder();let buffer='',last=0;
    message.textContent='انتظر استقرار الوزن على الميزان…';
    for(;;){
      const {done,value}=await reader.read();if(done)throw Error();
      buffer+=decoder.decode(value,{stream:true});if(buffer.length>4096)throw Error();
      const lines=buffer.split(/[\r\n]+/);buffer=lines.pop();
      for(const line of lines){
        const hit=line.trim().match(/^(?:(?:ST|S)[ ,]+)?(?:(?:GS|NT|G|N)[ ,]+)?\+?\s*(\d{1,7}(?:[.,]\d{1,3})?)\s*(kg|g)$/i);
        if(!hit){if(line.trim())last=0;continue}
        const grams=Number(hit[1].replace(',','.'))*(hit[2].toLowerCase()==='kg'?1000:1);
        if(grams<=0||Math.abs(Math.round(grams)-grams)>1e-6){last=0;continue}
        if(last===grams){
          const kg=Math.round(grams)/1000;
          if(confirm('اعتماد قراءة الميزان '+kg+' كجم؟')){setKG(kg);message.textContent='تم اختيار '+kg+' كجم. اضغط إضافة للفاتورة.'}
          else message.textContent='لم يتم اعتماد القراءة.';
          return
        }
        last=grams;
      }
    }
  }catch{message.textContent='تعذرت القراءة. اختر منفذ ميزان يرسل الوزن مع kg أو g تلقائيًا، أو أدخل الوزن يدويًا.'}
  finally{clearTimeout(timer);if(reader){try{await reader.cancel()}catch{}reader.releaseLock()}if(port)try{await port.close()}catch{}button.disabled=false}
 };

})();
</script>
