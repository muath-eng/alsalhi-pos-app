<?php $bp=$purchaseReturn; ?>
<dialog id="rx-return" dir="rtl" aria-labelledby="rx-title" class="<?= $bp?'rx-purchase':'rx-sale' ?>">
<style>
#rx-return{--ink:#193548;--tone:#00695a;--weak:#e9f7f2;--line:#dce6ea;box-sizing:border-box;width:min(1050px,96vw);max-width:96vw;max-height:94vh;overflow:auto;padding:0;border:0;border-radius:14px;margin:auto;background:white;color:var(--ink);font:15px/1.6 Tahoma,Arial,sans-serif;text-align:right;box-shadow:0 26px 80px #0320364f}
#rx-return.rx-sale{--tone:#964219;--weak:#fff3e6;width:min(850px,96vw)}
#rx-return::backdrop{background:#0c2439a8}
#rx-return *{box-sizing:border-box}
#rx-return [hidden]{display:none!important}
#rx-return h2,#rx-return h3,#rx-return p{font:inherit;color:inherit;margin:0}
#rx-return h2{font-size:21px;font-weight:bold}
#rx-return h3{font-size:17px;font-weight:bold}
#rx-return input,#rx-return select,#rx-return button{font:inherit;color:var(--ink);border:1px solid #afc6cd;border-radius:7px;padding:7px 11px;min-height:41px;max-width:100%;background:white}
#rx-return input:focus,#rx-return select:focus,#rx-return button:focus-visible{outline:3px solid #57b9c9;outline-offset:2px}
#rx-return button{cursor:pointer;font-weight:600;line-height:1.5}
#rx-return button:hover:not(:disabled){background:var(--weak);border-color:var(--tone);color:var(--tone)}
#rx-return button:disabled{opacity:.48;cursor:default}
#rx-return button.rx-go{background:var(--tone);border-color:var(--tone);color:white}
#rx-return .rx-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
#rx-return .rx-head{background:var(--weak);color:var(--tone);padding:17px 22px;border-bottom:1px solid var(--line)}
#rx-return .rx-content{padding:18px 22px}
#rx-return .rx-sub{color:#526b7a;font-size:13px;display:block;overflow-wrap:anywhere}
#rx-return #rx-search{flex:1;min-width:220px}
#rx-return #rx-note{padding:10px 14px;border-radius:7px;background:#fff1eb;color:#913717;margin:10px 0}
#rx-return #rx-wait{color:var(--tone);font-size:14px}
#rx-return .rx-scroll{overflow:auto;border:1px solid var(--line);border-radius:9px;margin:14px 0;max-height:49vh}
#rx-return table{border-collapse:separate;border-spacing:0;width:100%;margin:0;font-size:14px}
#rx-return th,#rx-return td{padding:10px 9px;vertical-align:middle;text-align:right;border-bottom:1px solid var(--line);line-height:1.6}
#rx-return th{background:#eff5f7;color:#415c6c;position:sticky;top:0;z-index:1;white-space:nowrap}
#rx-return tr:last-child td{border-bottom:none}
#rx-return tr.rx-open{cursor:pointer}
#rx-return tr.rx-open:hover,#rx-return tr.rx-on{background:var(--weak)}
#rx-return .rx-name{font-weight:600;min-width:145px;overflow-wrap:anywhere}
#rx-return input[type=checkbox]{accent-color:var(--tone);width:21px;height:21px;min-height:20px;margin:0;cursor:pointer}
#rx-return .rx-qty{width:90px;text-align:center;direction:ltr;font-weight:bold}
#rx-return .rx-pick{display:flex;align-items:center;flex-wrap:wrap;gap:6px}
#rx-return .rx-foot{padding:14px 22px;background:#f7fafb;border-top:1px solid var(--line);position:sticky;bottom:0;z-index:2}
#rx-return .rx-total{font-size:21px;font-weight:bold;color:var(--tone)}
#rx-return .rx-box{background:var(--weak);padding:13px 15px;border-radius:9px;margin:12px 0}
#rx-return .rx-box label{display:inline-flex;align-items:center;gap:8px;margin:5px 0 5px 16px}
#rx-return .rx-choice{width:100%}
#rx-return .rx-date{margin-top:6px;display:block}
#rx-return #rx-count{margin-left:auto}
#rx-return .rx-done{padding:12px 16px;background:#e4f6ef;color:#075c46;border-radius:8px;font-weight:bold}
#rx-return .rx-num{font-variant-numeric:tabular-nums;white-space:nowrap}
@media(max-width:700px){#rx-return .rx-content,#rx-return .rx-foot,#rx-return .rx-head{padding:11px}#rx-return td,#rx-return th{padding:8px 6px}#rx-return .rx-sub{font-size:12px}#rx-return .rx-qty{width:78px}}
@media print{body:has(#rx-return[open]) *{visibility:hidden}#rx-return[open],#rx-return[open] *{visibility:visible!important}#rx-return[open]{position:absolute;inset:0;width:100%;max-width:none;max-height:none;overflow:visible;box-shadow:none}#rx-return .rx-scroll{max-height:none;overflow:visible}#rx-return .rx-foot,#rx-return button,#rx-return .rx-head .rx-sub{display:none!important}#rx-return::backdrop{background:white}}
</style>
<div class="rx-head rx-bar">
<div><h2 id="rx-title"><?= $bp?'مرتجع مشتريات':'مرتجع مبيعات سريع' ?></h2><span class="rx-sub" id="rx-step"></span></div>
<button type="button" id="rx-close">إغلاق ×</button>
</div>
<div class="rx-content">
<div class="rx-bar" id="rx-filter">
<input id="rx-search" autocomplete="off" aria-label="بحث" placeholder="<?= $bp?'اسم المورد، رقم الفاتورة، المرجع أو التاريخ':'امسح الباركود أو اكتب اسم الصنف أو رقمه' ?>">
<button type="button" class="rx-go" id="rx-find">بحث</button>
</div>
<div id="rx-note" role="alert" hidden></div><div id="rx-wait" role="status"></div>
<div id="rx-body"></div>
</div>
<div class="rx-foot rx-bar"><span id="rx-count"></span><button type="button" id="rx-back">رجوع</button><button type="button" class="rx-go" id="rx-ok"></button></div>
</dialog>
<script>
(()=>{
const buy=<?= $bp?'true':'false' ?>,url=<?= json_encode(site_url(($bp?'receivings':'sales').'/returnsdesk'),JSON_HEX_TAG) ?>;
const csrf=<?= json_encode(csrf_token()) ?>,hash=<?= json_encode(csrf_hash()) ?>,currency=<?= json_encode(config(\Config\OSPOS::class)->settings['currency_symbol']??'ر.ي',JSON_HEX_TAG) ?>;
const $=s=>document.getElementById('rx-'+s),dlg=$('return'),body=$('body'),search=$('search'),ok=$('ok'),back=$('back');
const fmt=(v,n=3)=>Number(v).toLocaleString('en-US',{maximumFractionDigits:n});
const cash=v=>fmt(v,2)+' '+currency;
const el=(t,v,c)=>{const n=document.createElement(t);if(v!==undefined)n.textContent=v;if(c)n.className=c;return n};
const sub=v=>el('span',v,'rx-sub'),btn=(text,fn,cls)=>{let b=el('button',text,cls);b.type='button';b.onclick=fn;return b};
const box=(a,b)=>{let x=el('div',a,'rx-name');if(b)x.append(sub(b));return x};
const option=(s,v,t)=>{let x=el('option',t);x.value=v;s.append(x)};
const msg=t=>{$('note').hidden=!t;$('note').textContent=t;if(t)$('note').scrollIntoView({block:'nearest'})};
const code=r=>(buy?'RECV ':'POS ')+r.id;
let stage,id,detail,edits=[],review,method,seq=0,posting=false,timer,lastSearch='',results=[],offset=0;
function controls(label,go,previous,count=''){
 ok.textContent=label;ok.hidden=!label;ok.disabled=false;ok.onclick=go;back.hidden=!previous;back.onclick=previous;$('count').textContent=count;
}
function page(name,title){
 stage=name;body.replaceChildren();msg('');$('step').textContent=title;$('filter').hidden=name!=='list';dlg.scrollTop=0;
}
async function run(op,vals,fn){
 if(posting)return;
 const n=++seq;clearTimeout(timer);msg('');$('wait').textContent=op==='confirm'?'جارٍ اعتماد المرتجع…':'جارٍ قراءة البيانات…';
 posting=op==='confirm';ok.disabled=true;
 if(posting)dlg.querySelectorAll('button,input,select').forEach(x=>x.disabled=true);
 try{
  const res=await fetch(url,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin',cache:'no-store',body:new URLSearchParams({[csrf]:hash,op,...vals})});
  if(n!==seq)return;
  if(res.redirected||res.status===401||res.status===403)throw Error('سجّل الدخول مجددًا وتحقق من الصلاحية.');
  const r=await res.json();if(n!==seq)return;
  if(!r.ok)throw Error(r.message||'تعذّرت العملية.');
  fn(r.data);
 }catch(e){if(n===seq)msg(e instanceof SyntaxError||e instanceof TypeError?(posting?'تعذّر تأكيد النتيجة. راجع سجل المرتجعات قبل إعادة المحاولة.':'تعذّر الاتصال. افتح الشاشة مجددًا.'):e.message);}
 finally{if(n===seq){$('wait').textContent='';posting=false;$('close').disabled=back.disabled=false;ok.disabled=stage==='sale'&&!review;if(method)method.disabled=!!review?.openFX;}}
}
function table(headers){
 const wrap=el('div',undefined,'rx-scroll'),t=el('table'),tr=t.createTHead().insertRow();
 headers.forEach(h=>tr.append(el('th',h)));wrap.append(t);body.append(wrap);
 const b=t.createTBody();
 return cells=>{const row=b.insertRow();cells.forEach(x=>row.insertCell().append(x??''));return row};
}
function main(reset=false){
 if(posting)return;
 ++seq;clearTimeout(timer);$('wait').textContent='';review=method=null;
 back.textContent='رجوع';page('list',buy?'١  اختر الفاتورة     /     ٢  حدّد الأصناف     /     ٣  راجع واعتمد':'ابحث عن الصنف ثم حدّد الكمية واعتمد المرتجع.');
 if(reset){search.value='';results=[];lastSearch='';offset=0}
 controls('',null,null);search.focus();search.select();
 if(!reset&&results.length){renderList();return}
 if(buy)list();else body.append(el('p','يُعرض آخر بيع متاح للصنف تلقائيًا. يمكنك اختيار بيع سابق إذا اختلف السعر أو العميل.','rx-box'));
}
function list(more=false,enter=false){
 const q=search.value.trim();if(!buy&&!q){main(true);return}
 if(!more){offset=0;results=[];body.replaceChildren();lastSearch=q}
 run('list',{q,offset},d=>{
   if(search.value.trim()!==q)return;
   results=results.concat(d.rows);offset+=buy?25:30;
   results.more=d.more;
   if(!buy&&!more&&d.rows.length&&(d.exact||enter&&d.rows.every(r=>r.item_id==d.rows[0].item_id))){chooseSale(0);return}
   renderList();
 });
}
function renderList(){
 body.replaceChildren();
 if(!results.length)body.append(el('p',buy?'لا توجد فواتير مشتريات مطابقة في هذا المخزن.':'لا توجد كمية مبيعة متاحة لهذا البحث في هذه الصفحة.','rx-box'));
 else{
  const add=table(buy?['الفاتورة','التاريخ والوقت','المورد','الأصناف','']:['الصنف','العميل والفاتورة','المتاح','سعر الوحدة','']);
  results.forEach((r,i)=>{
   const action=()=>buy?run('detail',{id:r.id},showItems):chooseSale(i);
   let row=add(buy?[box(code(r),r.reference),el('bdi',r.stamp),r.party,r.line_count,btn('فتح الفاتورة',null)]:[box(r.name,r.item_number),box(r.party,code(r)+' · '+r.stamp),fmt(r.available),fmt(r.price,4),btn('اختيار',null)]);
   row.className='rx-open';row.onclick=action;
  });
 }
 if(results.more)body.append(btn('عرض المزيد',()=>list(true)));
 controls('',null,null,results.length?'عدد النتائج المعروضة '+results.length:'');
}
function lineEditor(r,chosen=false){
 const c=el('input');c.type='checkbox';c.checked=chosen;c.disabled=!(r.available>0);c.setAttribute('aria-label','اختيار '+r.name);
 const group=el('div'),tools=el('div',undefined,'rx-pick'),qty=el('input',undefined,'rx-qty'),unit=el('select'),date=el('select',undefined,'rx-date');
 qty.inputMode='decimal';qty.autocomplete='off';qty.setAttribute('aria-label','كمية '+r.name);unit.setAttribute('aria-label','وحدة '+r.name);
 for(const [k,[label,m]] of Object.entries(r.units))option(unit,k,label+(m>1?' × '+fmt(m):''));
 unit.value=r.preferred&&r.units[r.preferred]?r.preferred:r.defaultUnit;
 if(!r.preferred&&Number(r.available)<Number(r.units[unit.value][1])&&Number(r.units[unit.value][1])>1)unit.value=Object.keys(r.units)[0];
 const setQty=()=>{const max=Number(r.available)/Number(r.units[unit.value][1]);qty.value=unit.value==='kg'?String(Math.min(1,Math.round(max*1000)/1000)):'1'};
 setQty();qty.onfocus=()=>qty.select();
 const label=sub('');const hint=()=>{label.textContent='سعر '+r.units[unit.value][0]+' قبل الخصم '+fmt(Number(r.price)*Number(r.units[unit.value][1]),4)};
 tools.append(qty,unit);group.append(tools,label);hint();
 if(r.dateRequired){
   date.setAttribute('aria-label','تاريخ انتهاء الدفعة');
   if(Object.keys(r.lots).length!==1)option(date,'','اختر تاريخ الدفعة');
   for(const [d,n] of Object.entries(r.lots))option(date,d,d+(n!==''?' · متاح '+fmt(n):''));
   group.append(date);
 }
 const update=()=>{if(!c.disabled)c.checked=true;if(buy)mark();else salePreview()};
 qty.oninput=update;unit.onchange=()=>{hint();setQty();update()};date.onchange=update;
 if(c.disabled){qty.disabled=unit.disabled=date.disabled=true;group.replaceChildren(sub(r.dateRequired&&!Object.keys(r.lots).length?'لا توجد دفعة متاحة من هذه الفاتورة':'لا توجد كمية متاحة'))}
 return {c,qty,group,read:()=>({item:r.item_id,line:r.line,qty:qty.value,unit:unit.value,date:date.value})};
}

function mark(){
 for(const x of edits)x.tr.classList.toggle('rx-on',x.c.checked);
 $('count').textContent='الأصناف المحددة  '+edits.filter(x=>x.c.checked).length;
}
function showItems(d){
 id=d.id;detail=d;edits=[];page('items','٢ من ٣  ·  حدّد الأصناف والكميات');
 body.append(box(d.party,code(d)+'   ·   '+d.stamp+'   '+(d.reference||'')));
 const add=table(['اختيار','الصنف','الشراء الأصلي','المخزون','المتاح للإرجاع','كمية المرتجع ووحدته']);
 for(const r of d.rows){
  const x=lineEditor(r);edits.push(x);
  const tr=add([x.c,box(r.name,[r.item_number,r.serialnumber].filter(Boolean).join(' · ')),box(fmt(r.soldUnit[0])+' '+r.soldUnit[1],Number(r.soldUnit[2])>1?'× '+fmt(r.soldUnit[2])+' حبة':''),fmt(r.stock),box(fmt(r.available)+(r.weighted?' كجم':' حبة'),r.used>0?'أعيد سابقًا '+fmt(r.used):''),x.group]);x.tr=tr;
  x.c.onchange=mark;tr.onclick=e=>{if(!e.target.closest('input,select,option,button')&&!x.c.disabled){x.c.checked=!x.c.checked;mark()}};
 }
 controls('موافق، مراجعة المرتجع',()=>{
    const rows=edits.filter(x=>x.c.checked).map(x=>x.read());
    if(!rows.length){msg('حدّد صنفًا واحدًا على الأقل.');return}
    run('review',{id,rows:JSON.stringify(rows)},showReview);
 },()=>main());
 mark();
}
function chooseSale(i){
 const r=results[i];id=r.id;page('sale','راجع سعر البيع والكمية قبل إعادة المبلغ.');
 body.append(box(r.name,[r.item_number,r.serialnumber].filter(Boolean).join(' · ')));
 const wrap=el('div',undefined,'rx-box');wrap.append(sub('البيع الأصلي · اختر عملية مختلفة إذا اختلف السعر أو العميل'));
 const sale=el('select',undefined,'rx-choice');sale.setAttribute('aria-label','اختيار البيع الأصلي');
 results.forEach((v,j)=>{if(v.item_id==r.item_id)option(sale,j,code(v)+'  ·  '+v.stamp+'  ·  '+v.party+'  ·  '+fmt(v.price,4)+'  ·  متاح '+fmt(v.available))});
 sale.value=String(i);sale.onchange=()=>{++seq;clearTimeout(timer);chooseSale(Number(sale.value))};
 wrap.append(sale);body.append(wrap);
 const x=lineEditor(r,true);edits=[x];
 const form=el('div',undefined,'rx-bar');form.append(box('الكمية المرتجعة','المتاح '+fmt(r.available)+(r.weighted?' كجم':' بالوحدة الأساسية')),x.group);body.append(form);
 if(r.dateRequired)body.append(sub('حدّد تاريخ الانتهاء المطبوع على القطعة المرتجعة لمطابقته مع دفعتها.'));
 body.append(el('div',undefined,'rx-sale-quote'));
 controls('اعتماد مرتجع المبيعات',commit,()=>main());ok.disabled=true;
 salePreview(true);
}
function salePreview(immediate=false){
 ++seq;clearTimeout(timer);ok.disabled=true;review=null;method=null;
 body.querySelector('.rx-sale-quote').replaceChildren();
 const r=edits[0].read();
 if(!r.qty)return;
 const get=()=>run('review',{id,rows:JSON.stringify([r])},d=>{
   review=d;const into=body.querySelector('.rx-sale-quote');into.replaceChildren();totals(into,d);ok.disabled=false;
 });
 if(immediate)get();else timer=setTimeout(get,220);
}
function totals(root,d,done=false){
 const total=el('div',undefined,'rx-box'),line=el('div',undefined,'rx-bar');
 line.append(el('strong','إجمالي المرتجع'),el('bdi',cash(d.total),'rx-total'));total.append(line);
 if(!buy)total.append(sub('قيمة المرتجع محسوبة من البيع الأصلي بعد الخصم والضريبة المسجّلة.'));
 if(!done){
   method=el('select');method.setAttribute('aria-label','تسوية المرتجع');
   if(d.hasParty)option(method,'due',buy?'خصم من حساب المورد':'خصم من حساب العميل');
   option(method,'cash',buy?'استلمت نقدًا من المورد':'رد نقدي للعميل');
   method.value=d.default;method.disabled=d.openFX;
   const info=sub(''),explain=()=>{info.textContent=method.value==='due'?(buy?'تُخصم القيمة من مستحقات المورد دون إدخال نقد للصندوق. إذا سُدّدت الفاتورة تصبح القيمة رصيدًا لك لدى المورد.':'تُسجّل القيمة لصالح العميل دون صرف نقد من الصندوق.'):(buy?'ستُضاف القيمة إلى الصندوق مقابل البضاعة المردودة.':'ستُخصم القيمة من الصندوق وتعود الكمية إلى المخزون.')};
   method.onchange=explain;explain();let label=el('label','التسوية');label.append(method);total.append(label,info);
 }else total.append(sub(done.method==='due'?(buy?'خُصم المبلغ من حساب المورد':'قُيّد المبلغ لصالح العميل'):(buy?'استرداد نقدي من المورد':'رد نقدي للعميل')));
 root.append(total);
}
function summary(d){
 body.append(box(d.header.party,code(d.header)+'  ·  '+d.header.stamp));
 const add=table(['الصنف','الكمية','سعر الوحدة','الخصم أو الضريبة','الصافي']);
 for(const r of d.lines)add([box(r.name,[r.date,r.serial].filter(Boolean).join(' · ')),r.qty+' '+r.unit,fmt(r.price,5),el('bdi',fmt(r.adjustment,2)),el('b',fmt(r.net,2))]);
}
function showReview(d){
 const old=Array.from(body.childNodes);review=d;page('review','٣ من ٣  ·  مراجعة مرتجع المشتريات');
 summary(d);totals(body,d);
 controls('موافق، اعتماد الإرجاع',commit,()=>{
   page('items','٢ من ٣  ·  حدّد الأصناف والكميات');body.replaceChildren(...old);review=method=null;
   controls('موافق، مراجعة المرتجع',()=>{
    const rows=edits.filter(x=>x.c.checked).map(x=>x.read());
    if(!rows.length)return msg('حدّد صنفًا واحدًا على الأقل.');
    run('review',{id,rows:JSON.stringify(rows)},showReview);
   },()=>main());mark();
 },d.lines.length+' من الأصناف');
}
function commit(){
 if(!review||!method||posting)return;
 const copy=review;
 run('confirm',{id,token:copy.token,method:method.value},result=>{
    page('done','تم اعتماد المرتجع');
    body.append(el('div','تم تسجيل '+(buy?'مرتجع المشتريات RECV ':'مرتجع المبيعات POS ')+result.id+'   ·   '+result.time,'rx-done'));
    summary(copy);totals(body,copy,result);review=method=null;
    controls('مرتجع جديد',()=>main(true),()=>window.print(),'');
    back.textContent='طباعة السند';
 });
}
function open(){
 if(dlg.open)return;
 dlg.showModal();main(true);
}
window.openReturnDesk=open;
$('find').onclick=()=>list();$('close').onclick=()=>{if(!posting)dlg.close()};
dlg.oncancel=e=>{if(posting)e.preventDefault()};
dlg.onclose=()=>{++seq;clearTimeout(timer);$('wait').textContent='';search.value='';body.replaceChildren();back.textContent='رجوع'};
search.oninput=()=>{++seq;clearTimeout(timer);$('wait').textContent='';body.replaceChildren();timer=setTimeout(()=>list(),320)};
dlg.addEventListener('keydown',e=>{
 e.stopPropagation();
 if(e.key==='Enter'&&e.target===search){e.preventDefault();list(false,true)}
});
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('[data-open-returns]').forEach(b=>b.addEventListener('click',open));
 const u=new URL(location.href),doc=u.searchParams.get('deskReturn');
 if(doc&&/^[1-9]\d{0,9}$/.test(doc)){
   let line=u.searchParams.get('deskLine'),item=u.searchParams.get('deskItem');
   for(const k of ['deskReturn','deskLine','deskItem'])u.searchParams.delete(k);
   history.replaceState(history.state,'',u.href);
   dlg.showModal();page('list','الرجوع إلى الفاتورة الأصلية');controls('',null,null);
   if(buy)run('detail',{id:doc},showItems);
   else if(/^\d+$/.test(item||''))run('list',{q:item,id:doc},data=>{
      results=data.rows;
      let i=results.findIndex(r=>String(r.line)===line&&String(r.item_id)===item&&String(r.id)===doc);
      if(i===-1){msg('لا توجد كمية متاحة من هذا السطر في المخزن المحدد. تحقق من المخزن والمرتجعات السابقة.');return}
      chooseSale(i);
   });
 }
});
})();
</script>
