<?= view('partial/header') ?>
<section id="rec6" dir="rtl">
<style>
#rec6{--ink:#163448;--soft:#536a78;--sea:#00695c;--light:#e4f4ed;--line:#d5e2e6;color:var(--ink);font:15px/1.65 Tahoma,Arial,sans-serif;padding:0 12px 32px;text-align:right}
#rec6 *{box-sizing:border-box}
#rec6 [hidden]{display:none!important}
#rec6 .r-flex{display:flex;align-items:center;flex-wrap:wrap;gap:9px}
#rec6 .r-between{justify-content:space-between}
#rec6 h2,#rec6 h3,#rec6 p{margin:0;color:inherit;font:inherit}
#rec6 h2{font-size:22px;font-weight:bold}#rec6 h3{font-size:17px;font-weight:bold}
#rec6 .r-muted,#rec6 small{display:block;color:var(--soft);font-size:13px;font-weight:normal;overflow-wrap:anywhere}
#rec6 button,#rec6 select,#rec6 input,#rec6 .r-a{min-height:39px;outline-offset:3px;font:inherit;line-height:1.5;font-size:14px;border:1px solid #b4c8cf;border-radius:7px;padding:7px 11px;background:white;color:var(--ink);max-width:100%;margin:0}
#rec6 button,#rec6 .r-a{cursor:pointer;font-weight:bold;text-decoration:none}
#rec6 button:hover:not(:disabled),#rec6 .r-a:hover{background:var(--light);border-color:var(--sea);color:#094438}
#rec6 button:disabled{opacity:.48;cursor:default}
#rec6 .r-main,#rec6 .r-main:hover{background:var(--sea);color:white;border-color:var(--sea)}
#rec6 #rec-tabs{display:flex;gap:5px;overflow:auto;padding:4px 3px 7px;border-bottom:1px solid var(--line);margin-bottom:17px}
#rec6 #rec-tabs button{border:none;white-space:nowrap;font-size:15px;background:#f0f5f7;padding:9px 18px}
#rec6 #rec-tabs [aria-pressed=true]{background:#13394a;color:#fff}
#rec6 #rec-form{background:#f3f7f8;border-radius:11px;margin:14px 0;padding:13px;display:flex;gap:10px;flex-wrap:wrap;align-items:end;border:1px solid #dfe9ed}
#rec6 label{font-size:13px;font-weight:normal;margin:0;max-width:100%}
#rec6 label span{display:block;padding-bottom:4px;font-weight:bold}
#rec6 label input,#rec6 label select{width:100%}
#rec6 #rec-times{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#rec6 #rec-times button{border-color:transparent;color:#076457;padding:4px 9px;min-height:30px}
#rec6 #rec-times button.active{background:#e1f4ed}
#rec6 .r-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin:14px 0}
#rec6 .r-card{padding:13px 15px;border-radius:9px;background:#fff;border:1px solid var(--line);font-size:13px;color:var(--soft)}
#rec6 .r-card bdi{display:block;font-weight:bold;font-size:19px;color:var(--ink);font-variant-numeric:tabular-nums}
#rec6 .r-card:last-child{background:#e8f6f1;border-color:#c3e6d9;color:#075b4e}
#rec6 .r-card:last-child bdi{color:#075b4e}
#rec6 .r-scroll{overflow:auto;border-radius:10px;border:1px solid var(--line);margin:14px 0}
#rec6 table{border-collapse:separate;border-spacing:0;width:100%;font-size:14px;line-height:1.65;margin:0;color:var(--ink)}
#rec6 th,#rec6 td{padding:10px 9px;vertical-align:middle;text-align:right;border-bottom:1px solid #e5edef}
#rec6 th{background:#edf4f6;color:#395667;font-weight:bold;white-space:nowrap}
#rec6 tr:last-child td{border-bottom:none}
#rec6 tr.r-link{cursor:pointer}
#rec6 tbody tr:hover{background:#f4faf8}
#rec6 .r-ref{color:#006456;font-weight:bold;white-space:nowrap;direction:ltr;unicode-bidi:isolate}
#rec6 bdi{font-variant-numeric:tabular-nums;white-space:nowrap}
#rec6 .r-chip{display:inline-block;padding:4px 8px;border-radius:6px;font-size:13px;background:#e7f4ef;color:#075f4c;white-space:nowrap}
#rec6 .r-warn{background:#fff2da;color:#804915}#rec6 .r-refund{color:#93391f;background:#fceee7}
#rec6 .r-detail{border-top:4px solid #007a66;border-radius:9px;padding:18px;background:#f4f9f9;margin:16px 0}
#rec6 .r-notice{background:#fff6e6;color:#814312;border-radius:8px;padding:12px 16px;margin:12px 0}
#rec6 .r-explain{margin:11px 0;color:#486274;font-size:14px}
#rec6 .r-none{text-align:center;padding:32px 15px;border:1px dashed #a8c3cc;border-radius:10px;margin:16px auto}
#rec6 .r-price{font-weight:bold}
#rec6 .r-tail{display:grid;gap:3px;margin-right:auto;max-width:440px;padding:12px 0}
#rec6 .r-sum{display:flex;justify-content:space-between;gap:20px;padding:5px 10px}
#rec6 .r-sum.important{font-size:18px;color:#00594d;background:var(--light);border-radius:8px;font-weight:bold}
#rec6 .r-paper,#rec6 .r-onpaper{display:none}
#rec6 .r-printname{font-weight:bold;white-space:pre-line}
#rec6 .r-product{min-width:130px;overflow-wrap:anywhere}
#rec6 td button{min-height:33px;font-size:13px;padding:5px 8px}
#rec6 .r-qty{width:88px;direction:ltr;text-align:center}
#rec6 #rec-busy{color:var(--sea);font-weight:bold;padding-top:9px}
@media (max-width:760px){#rec6 .r-cards{grid-template-columns:1fr 1fr}#rec6 #rec-form label{flex:1 1 120px}#rec6 .r-card bdi{font-size:16px}#rec6 .r-card{padding:8px}#rec6 h2{font-size:19px}#rec6 th,#rec6 td{padding:9px 6px}}
@media print{
 html,body{background:white!important;margin:0!important;padding:0!important;height:auto!important}
 .navbar,.topbar,#footer,.pos-nav,.hidden-print,dialog,#rec6 .r-hide,#rec6 #rec-tabs,#rec6 #rec-form,#rec6 button,#rec6 a,#rec6 #rec-times,#rec6 #rec-busy,#rec6 #rec-alert,#rec6 #rec-pager,#rec6 select,#rec6 input{display:none!important}
 body .container,body .container .row,#rec6{width:100%!important;max-width:none!important;padding:0!important;margin:0!important;float:none!important}
 #rec6 .r-paper,#rec6 .r-onpaper{display:block;text-align:center}
 #rec6 .r-scroll{overflow:visible;border-radius:0}
 #rec6 table{font-size:10pt;table-layout:auto}#rec6 thead{display:table-header-group}
 #rec6 td,#rec6 th{padding:4px;white-space:normal;border-bottom:1px solid #aaa}
 #rec6 tr,#rec6 .r-tail{break-inside:avoid}
 #rec6 .r-card{padding:4px}#rec6 .r-card bdi{font-size:13px}
 #rec6 .r-detail{margin:6px 0;padding:6px}
 #rec6.narrow{font-size:10pt}#rec6.narrow .r-wide{display:none!important}
 #rec6.narrow table{font-size:9pt}#rec6.narrow th,#rec6.narrow td{padding:3px 1px}
 #rec6.narrow bdi{white-space:normal;overflow-wrap:anywhere}
 #rec6.narrow .r-product{min-width:0}
 #rec6.narrow .r-card,#rec6.narrow .r-tail,#rec6.narrow .r-sum.important,#rec6.narrow h2,#rec6.narrow h3{font-size:10pt}
 #rec6.narrow .r-sum{padding:3px 0;gap:2px}#rec6.narrow small{font-size:8pt}
 #rec6.tiny table,#rec6.tiny small{font-size:8pt}
 #rec6.tiny .r-smallhide{display:none!important}
}
</style>
<div class="r-paper"><h2><?= esc($config['company']??'') ?></h2><div><?= esc(implode(' · ',array_filter([$config['address']??'',$config['phone']??'']))) ?></div></div>
<div id="rec-tabs" role="group" aria-label="السجلات"></div>
<div class="r-flex r-between"><div><h2 id="rec-heading"></h2><p id="rec-subhead" class="r-muted"></p></div><div class="r-flex r-hide" id="rec-actions"></div></div>
<div id="rec-tools" class="r-hide"></div>
<div id="rec-busy" role="status" hidden>جارٍ قراءة السجل…</div>
<div id="rec-alert" class="r-notice" role="alert" hidden></div>
<div id="rec-view"></div>
<div id="rec-pager" class="r-flex r-between"></div>
</section>
<script>
(()=>{
const tabs=<?= json_encode($areas,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) ?>;
const endpoint=<?= json_encode(site_url('home/journaldata'),JSON_HEX_TAG) ?>, register=<?= json_encode([site_url('receivings'),site_url('sales')],JSON_HEX_TAG) ?>;
const token=<?= json_encode(csrf_token()) ?>,hash=<?= json_encode(csrf_hash()) ?>;
const today=<?= json_encode(date('Y-m-d')) ?>,currency=<?= json_encode($config['currency_symbol']??'ر.ي',JSON_HEX_TAG) ?>;
const person=<?= (int)session('person_id') ?>,key='pos-records-6-'+person;
const $=id=>document.getElementById('rec-'+id),root=document.getElementById('rec6');
const V=$('view'),A=$('actions'),T=$('tools'),P=$('pager');
const el=(tag,t='',css='')=>{let o=document.createElement(tag);if(t!==null)o.textContent=t;if(css)o.className=css;return o};
const box=(t,sub='',css='')=>{let d=el('div',t,css);if(sub)d.append(el('small',sub));return d};
const btn=(label,fn,css='')=>{let b=el('button',label,css);b.type='button';b.onclick=fn;return b};
const link=(label,url)=>{let a=el('a',label,'r-a');a.href=url;return a};
const num=(v,n=3)=>Number(v||0).toLocaleString('en-US',{maximumFractionDigits:n});
const money=v=>num(v,2)+' '+currency;
const ncell=(v,n=2,c='')=>el('bdi',num(v,n),c);
const chip=(t,c='')=>el('span',t,'r-chip '+c);
const notice=(m='')=>{$('alert').hidden=!m;$('alert').textContent=m};
const option=(s,v,t)=>{let o=el('option',t);o.value=v;s.append(o)};
const date=(days=0)=>{let t=new Date(today+'T12:00:00Z');t.setUTCDate(t.getUTCDate()+days);return t.toISOString().slice(0,10)};
const first=Object.keys(tabs)[0],start=new URLSearchParams(location.search).get('area');
const init=a=>({area:a,loc:'',kind:'',q:'',from:'',to:'',sort:'',days:'14',span:'30',round:'',item:'',id:'',offset:0});
let state=init(Object.hasOwn(tabs,start)?start:first),steps=[],requestId=0,last=null,fields={},printing=false;
const edits=new Map();
const docs=()=>['buys','sales'].includes(state.area),buy=()=>state.area==='buys';
const ref=(id,b=buy())=>(b?'RECV ':'POS ')+id;
const stamp=v=>box(String(v).slice(0,10),String(v).slice(11,19));
const paper=el('style');document.head.append(paper);
const store=()=>{try{sessionStorage.setItem(key,JSON.stringify({area:state.area,state,steps:steps.slice(-14)}))}catch{}};
try{const saved=JSON.parse(sessionStorage.getItem(key));if(saved?.area===state.area&&Object.hasOwn(tabs,saved.area)&&new URLSearchParams(location.search).has('resume')){state=saved.state;steps=saved.steps.filter(s=>Object.hasOwn(tabs,s.area))}}catch{}
function visit(next,keep=true){if(keep)steps.push({...state,y:scrollY});if(steps.length>24)steps.shift();state=next;load();window.scrollTo(0,0)}
function goBack(){if(!steps.length)return false;const prev=steps.pop();state=prev;load(prev.y||0);return true}
window.shopBack=goBack;
function jump(area,more={}){visit({...init(area),...more})}
function invoice(id,area=state.area){visit({...init(area),id})}
function product(a,r){jump(a,{item:r.item_id})}
function label(name,field){const l=el('label');l.append(el('span',name),field);return l}
function field(name,type,title,opts,ph=''){
 let f=el(type==='select'?'select':'input');if(type==='select')Object.entries(opts).forEach(([v,t])=>option(f,v,t));else{f.type=type;f.placeholder=ph;f.autocomplete='off';if(type==='search')f.maxLength=95}
 f.name=name;f.value=state[name]||'';fields[name]=f;
 const l=label(title,f);if(name==='q')l.style.flex='1 1 230px';return l
}
function read(){for(const [k,f] of Object.entries(fields))state[k]=f.value;state.offset=0;load()}
function filters(locations){
 T.replaceChildren();fields={};
 const f=el('form');f.id='rec-form';f.onsubmit=e=>{e.preventDefault();read()};
 const order=state.area==='order',moves=state.area==='moves';
 const ph=docs()?'رقم الفاتورة، المرجع، الطرف، الموظف أو الصنف':order?'الصنف، القسم، الباركود أو المورد':moves?'الصنف، الباركود، الموظف أو البيان':'الصنف، باركود العبوة أو المورد';
 f.append(field('q','search','بحث',null,ph));
 if(!order)f.append(field('from','date','من تاريخ'),field('to','date','إلى تاريخ'));
 f.append(field('loc','select','المخزن',{'':'كل المتاح',...locations}));
 if(docs())f.append(field('kind','select','الحالة عند الإصدار',{'':'الكل',invoice:'الفواتير فقط',return:'المرتجعات',paid:'مسدّدة',due:'آجلة بالكامل',partial:'سداد جزئي',open:'غير مسدّدة بالكامل'}),field('sort','select','الترتيب',{'':'الأحدث',asc:'الأقدم',amount:'الأعلى قيمة'}));
 if(moves)f.append(field('kind','select','الحركة',{'':'كل الحركات',in:'وارد',out:'صادر',purchase:'مشتريات',sale:'مبيعات',return:'مرتجعات',other:'تسويات وحركات أخرى'}));
 if(state.area==='prices')f.append(field('sort','select','الترتيب',{'':'الأحدث',cheap:'الأقل تكلفة',expensive:'الأعلى تكلفة'}));
 if(order){
  const days=a=>Object.fromEntries(a.map(n=>[n,n+' يومًا']));
  f.append(field('kind','select','الأصناف',{'':'تحتاج إلى شراء',out:'نفدت',low:'عند حد الطلب أو أقل',slow:'بلا مبيعات خلال الفترة',all:'كل الأصناف'}),field('span','select','تحليل آخر',days([7,30,60,90])),field('days','select','تغطية قادمة',days([7,14,21,30,45,60])),field('round','select','تقريب الطلب',{'':'وحدة أساسية',pack:'باكت كامل',carton:'كرتون كامل'}));
 }
 const submit=el('button','عرض','r-main');submit.type='submit';f.append(submit,btn('مسح الفلاتر',()=>visit(init(state.area),false)));T.append(f);
 if(!order){
  const times=el('div');times.id='rec-times';
  for(const [name,from,to] of [['اليوم',today,today],['أمس',date(-1),date(-1)],['آخر ٧ أيام',date(-6),today],['هذا الشهر',today.slice(0,8)+'01',today],['كل التواريخ','','']]){
    times.append(btn(name,()=>{fields.from.value=from;fields.to.value=to;read()},from===state.from&&to===state.to?'active':''));
  }
  T.append(times);
 }
}
async function query(p){
 const r=await fetch(endpoint,{method:'POST',cache:'no-store',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json'},body:new URLSearchParams({[token]:hash,...p})});
 if(r.redirected||[401,403].includes(r.status))throw Error('راجع صلاحياتك أو سجّل الدخول مجددًا.');
 const res=await r.json();if(!res.ok)throw Error(res.message||'تعذّر فتح السجل.');return res.data
}

function cards(values){
 const group=el('div',null,'r-cards');
 values.forEach(([t,v])=>{const b=el('div',t,'r-card');b.append(el('bdi',v));group.append(b)});V.append(group)
}
function table(titles){
 const wrap=el('div',null,'r-scroll'),t=el('table'),h=t.createTHead().insertRow();const b=t.createTBody();
 titles.forEach(([name,c])=>h.append(el('th',name,c)));
 wrap.append(t);V.append(wrap);
 return (cells,click)=>{
  const tr=b.insertRow();cells.forEach((x,i)=>{const td=tr.insertCell();td.className=titles[i]?.[1]||'';td.append(x??'')});
  if(click){tr.className='r-link';tr.onclick=e=>{if(!e.target.closest('button,a,input,select'))click()}}
  return tr;
 }
}
function labelState(r){
 if(Number(r.net)<0)return Number(r.paid)>0?'مرتجع بمبلغ مردود':'مرتجع حساب';
 if(Number(r.net)===0)return 'صفرية';
 return Number(r.paid)>=Number(r.net)-.004?'مسدّدة':Number(r.paid)>0?'جزئية':'آجلة'
}
function methods(r){
 return String(r.method||'').split(',').map(v=>({'Cash':'نقدًا','Due':'آجل','Debit Card':'بطاقة خصم','Credit Card':'بطاقة ائتمان','Check':'شيك'}[v]||v)).filter(Boolean).join('، ')
}
const owed=r=>Math.max(0,Math.abs(Number(r.net))-Number(r.paid));
function actionGroup(r,skip=''){
 const bar=el('div',null,'r-flex');
 for(const [a,title] of [['moves','الحركة'],['prices','الأسعار'],['buys','مشتريات'],['sales','مبيعات']]){
   if(a!==skip&&tabs[a]&&r.item_id)bar.append(btn(title,()=>product(a,r)));
 }
 return bar
}
function drawDocs(d){
 const m=d.summary;
 if(m)cards([['عدد المستندات',num(m.cnt)],['إجمالي الفواتير',money(m.gross)],['المرتجعات',money(m.refunds)],['صافي الفترة',money(m.net)]]);
 if(!d.rows.length)return;
 const add=table([['الفاتورة'],['التاريخ'],[buy()?'المورد':'العميل'],['الموظف'],['الحالة عند الإصدار'],['الإجمالي'],['المدفوع أو المردود'],['','r-hide']]);
 for(const r of d.rows){
  const show=()=>invoice(r.id),badge=chip(labelState(r),r.net<0?'r-refund':owed(r)>.004?'r-warn':'');
  const status=el('div');status.append(badge,el('small',methods(r)));
  add([box(ref(r.id),r.reference,'r-ref'),stamp(r.stamp),box(r.party,r.line_count+' سطر'),r.clerk,status,ncell(r.net,2,'r-price'),ncell(r.paid),btn('عرض',show)],show)
 }
 V.append(el('p','تظهر المبالغ وقت تسجيل الفاتورة. راجع كشف الحساب لمعرفة الرصيد بعد الدفعات اللاحقة.','r-explain'));
}
function returnLink(d,line=null){
 const b=buy();const u=new URL(register[b?0:1],location.href);u.searchParams.set('deskReturn',d.doc.id);
 if(line){u.searchParams.set('deskLine',line.line);u.searchParams.set('deskItem',line.item_id)}
 const a=link(b?'إضافة مرتجع مشتريات':'إرجاع الصنف',u.href);a.classList.add('r-main');
 a.onclick=()=>{store();try{sessionStorage.setItem(key+'-return',state.area)}catch{}};return a
}
function drawDetail(d){
 const r=d.doc,refund=Number(r.net)<0;
 $('heading').textContent=(refund?'مرتجع ':'فاتورة ')+(buy()?'مشتريات':'مبيعات')+'  ·  '+ref(r.id);
 $('subhead').textContent=r.stamp+'   |   '+(r.reference?'المرجع '+r.reference+'   |   ':'')+'الموظف '+(r.clerk||'—');
 const meta=el('div',null,'r-flex r-between r-detail');
 meta.append(box((buy()?'المورد   ':'العميل   ')+r.party,methods(r)),chip(labelState(r),refund?'r-refund':owed(r)>.004?'r-warn':''));
 if(buy()&&d.canReturn)meta.append(returnLink(d));
 V.append(meta);
 if(d.duplicates?.length){
  const warn=el('div','يوجد مرجع مطابق لهذا المورد. راجع الفواتير قبل تسجيل أي حركة أخرى. ','r-notice');
  d.duplicates.forEach(x=>warn.append(btn(ref(x.id),()=>invoice(x.id))));V.append(warn)
 }
 const add=table([['الصنف'],['المخزن','r-wide'],['الكمية'],['سعر الوحدة'],['الخصم','r-wide'],['الصافي'],['خيارات','r-hide']]);
 for(const l of d.rows){
   const many=Number(l.factor)>1,base=Math.abs(l.base_qty),unit=l.weighed==1?'كجم':many?'عبوة':'حبة';
   const sub=[l.item_number,l.serialnumber,many?'العبوة '+num(l.factor)+' حبة':'',Number(l.returned)>0?'أعيد '+num(l.returned)+(l.weighed==1?' كجم':' حبة'):''].filter(Boolean).join(' · ');
   const actions=actionGroup(l,state.area);
   if(!buy()&&d.canReturn&&Number(l.returned)<base)actions.prepend(returnLink(d,l));
   add([box(l.name||'صنف '+l.item_id,sub,'r-product'),l.place,box(num(Math.abs(l.qty))+' '+unit,many?num(base)+' حبة':''),ncell(Number(l.price)*Number(l.factor),5),ncell(Math.abs(Number(l.price)*l.base_qty-Number(l.line_net))),ncell(Math.abs(l.line_net),2,'r-price'),actions]);
 }
 const tail=el('div',null,'r-tail');
 function total(t,v,imp=false){let row=el('div',null,'r-sum'+(imp?' important':''));row.append(el('span',t),el('bdi',money(v)));tail.append(row)}
 total('الإجمالي قبل الخصم',Math.abs(d.gross));
 const reduction=Math.abs(d.gross)-Math.abs(d.itemsNet);
 if(reduction>.004)total('إجمالي الخصم',reduction);
 const delta=Math.abs(r.net)-Math.abs(d.itemsNet);
 if(Math.abs(Number(d.tax))>.004)total(Math.abs(delta)<.005?'الضريبة المشمولة':'الضريبة',Math.abs(d.tax));
 const other=Math.abs(delta)>.004?delta-Math.abs(d.tax):0;
 if(Math.abs(other)>.004)total('فرق التقريب أو التسوية',other);
 total(refund?'إجمالي المرتجع':'صافي الفاتورة',Math.abs(r.net),true);
 total(refund?'قيمة المبلغ المردود':'المدفوع عند الإصدار',r.paid);
 if(owed(r)>.004)total(refund?'قيمة التسوية على الحساب':'المتبقي عند الإصدار',owed(r));
 if(Number(d.returned)>0){total('المرتجعات المرتبطة',d.returned);total('الصافي بعد المرتجعات',Number(r.net)-Number(d.returned),true)}
 V.append(tail);
 if(d.fx?.code)V.append(el('p','عملة المورد '+d.fx.code+' · سعر الصرف عند الشراء '+num(d.fx.rate,6)+' · إجمالي الفاتورة بالعملة الأساسية '+money(d.fx.base_total),'r-explain'));
 if(d.payments?.length>1)V.append(el('p','تفصيل التسوية   '+d.payments.map(p=>methods({method:p.method})+' '+money(Math.abs(p.amount-p.change_out))).join('   |   '),'r-explain'));
 if(d.links.length){const links=el('div',null,'r-flex r-hide');links.append(el('strong','مستندات مرتبطة'));d.links.forEach(x=>links.append(btn(x.relation+' '+ref(x.id)+' · '+money(x.total),()=>invoice(x.id))));V.append(links)}
 V.append(el('p','مبالغ السداد تخص وقت الإصدار. تظهر هنا المرتجعات التي حُفظ ارتباطها بالفاتورة فقط.','r-explain'));
}
function drawMoves(d){
 const m=d.summary;
 if(m)cards(state.item?[['الحركات',num(m.cnt)],['الوارد',num(m.plus_qty)],['الصادر',num(m.minus_qty)],['الرصيد الحالي',num(d.item?.stock)]]:[['عدد الحركات',num(m.cnt)],['عدد الأصناف',num(m.products)],['عدد الموظفين',num(m.employees)]]);
 if(!d.rows.length)return;
 const add=table([['التاريخ'],['الصنف'],['المخزن'],['البيان'],['وارد'],['صادر'],['الموظف'],['','r-hide']]);
 for(const r of d.rows){
  const match=/^(RECV|POS)\s+(\d+)$/i.exec(r.memo),area=match?.[1]?.toUpperCase()==='RECV'?'buys':'sales';
  const memo=match&&tabs[area]?btn(r.memo,()=>invoice(match[2],area)):el('span',r.memo);
  if(match&&tabs[area]){memo.className='r-hide';const wrap=el('div');wrap.append(memo,el('span',r.memo,'r-onpaper'));add([stamp(r.stamp),box(r.name,r.item_number),r.place,wrap,r.delta>0?ncell(r.delta,3):'—',r.delta<0?ncell(-r.delta,3):'—',r.clerk,actionGroup(r,state.item?'moves':'')]);continue}
  add([stamp(r.stamp),box(r.name,r.item_number),r.place,memo,r.delta>0?ncell(r.delta,3):'—',r.delta<0?ncell(-r.delta,3):'—',r.clerk,actionGroup(r,state.item?'moves':'')]);
 }
}
function drawPrices(d){
 const m=d.summary;
 if(m)cards(Number(m.products)===1?[['مرات الشراء',num(m.cnt)],['الموردون',num(m.suppliers)],['أدنى تكلفة',num(m.lowest,5)],['أعلى تكلفة',num(m.highest,5)]]:[['سطور الشراء',num(m.cnt)],['أصناف مختلفة',num(m.products)],['الموردون',num(m.suppliers)]]);
 if(!d.rows.length)return;
 const add=table([['الصنف'],['المورد'],['الفاتورة'],['المخزن'],['الكمية الأساسية'],['السعر قبل الخصم'],['تكلفة الوحدة بعد الخصم'],['','r-hide']]);
 for(const r of d.rows){
  const view=()=>invoice(r.id,'buys'),acts=el('div',null,'r-flex');
  if(!state.item)acts.append(btn('مقارنة الصنف',()=>product('prices',r)));
  acts.append(btn('عرض الفاتورة',view));
  add([box(r.name,r.item_number,'r-product'),r.party,box(ref(r.id,true),r.stamp),r.place,num(r.qty)+(r.weighed==1?' كجم':' حبة'),ncell(r.price,5),box(num(r.cost,5),m&&Number(m.products)===1&&Number(m.lowest)===Number(r.cost)?'أدنى تكلفة':'','r-price'),acts],view)
 }
}
function orderKey(r){return [state.loc,state.span,state.days,state.round,r.item_id].join('|')}
function planned(r){return edits.has(orderKey(r))?edits.get(orderKey(r)):Number(r.suggested)}
function drawOrder(d){
 const m=d.summary;
 if(m)cards([['عدد الأصناف',num(m.cnt)],['نفد المخزون',num(m.empty_count)],['عدد الموردين',num(m.suppliers)],[state.kind==='slow'?'قيمة المخزون الراكد':'تكلفة المقترح قبل التعديل',money(state.kind==='slow'?m.worth:m.budget)]]);
 V.append(el('p','يعتمد الاقتراح على صافي مبيعات آخر '+state.span+' يومًا وحدّ الطلب والرصيد الحالي. تُقرّب الكميات حسب العبوات المعرّفة. السعر تقديري من بطاقة الصنف. تعديل الطلب مؤقت للطباعة أو التصدير ولا يغيّر المخزون أو حساب المورد.','r-explain'));
 if(!d.rows.length)return;
 const add=table([['المورد'],['الصنف'],['المتوفر'],['حد الطلب'],['صافي البيع'],['يكفي لأيام'],['المقترح'],['المطلوب'],['تكلفة الطلب']]);
 const budget=el('div',null,'r-sum important');
 const refresh=()=>{budget.textContent='تكلفة الطلب في هذه القائمة  ·  '+money(d.rows.reduce((n,r)=>n+planned(r)*Number(r.cost_price),0))};
 for(const r of d.rows){
   const unit=r.weighed==1?' كجم':' حبة',step=Number(r.step_qty),qty=el('input',null,'r-qty'),display=el('bdi',num(planned(r)),'r-onpaper');
   qty.type='number';qty.min='0';qty.max='999999999';qty.step=r.weighed==1?'0.001':'1';qty.value=planned(r);qty.setAttribute('aria-label','الكمية المطلوبة من '+r.name);
   const field=el('div');field.append(qty,display);const cost=ncell(planned(r)*r.cost_price);
   qty.onchange=()=>{
    if(!qty.value||!qty.checkValidity()){qty.value=planned(r);notice('أدخل كمية غير سالبة، وبحد أقصى ثلاث منازل عشرية للأوزان.');return}
    notice();edits.set(orderKey(r),Number(qty.value));cost.textContent=num(planned(r)*r.cost_price,2);display.textContent=num(planned(r));refresh()
   };
   add([r.party,box(r.name,r.item_number,'r-product'),box(num(r.stock)+unit,r.stock<=0?'نفد المخزون':''),ncell(r.minimum,3),ncell(r.sold,3),r.cover==null?'—':num(r.cover,1),box(num(r.suggested)+unit,step>1?num(r.suggested/step)+' × '+num(step):''),field,cost])
 }
 refresh();V.append(budget);
}

function csvRows(d){
 const rows=d.rows;
 if(d.doc)return [['الفاتورة','الصنف','الباركود','المخزن','الكمية','معامل العبوة','الكمية الأساسية','سعر الوحدة الأساسية','الخصم','ضريبة','صافي السطر','مرتجع مرتبط'],...rows.map(r=>[ref(d.doc.id),r.name,r.item_number,r.place,r.qty,r.factor,r.base_qty,r.price,Math.abs(Number(r.price)*r.base_qty-r.line_net).toFixed(2),r.tax,r.line_net,r.returned])];
 if(docs())return [['الفاتورة','التاريخ',buy()?'المورد':'العميل','المرجع','الموظف','الحالة','طريقة الدفع','الإجمالي','المدفوع أو المردود','على الحساب عند الإصدار'],...rows.map(r=>[ref(r.id),r.stamp,r.party,r.reference,r.clerk,labelState(r),methods(r),r.net,r.paid,owed(r).toFixed(2)])];
 if(state.area==='prices')return [['الفاتورة','التاريخ','المورد','الصنف','الباركود','المخزن','الكمية','السعر','التكلفة بعد الخصم'],...rows.map(r=>[ref(r.id,true),r.stamp,r.party,r.name,r.item_number,r.place,r.qty,r.price,r.cost])];
 if(state.area==='moves')return [['الرقم','التاريخ','الصنف','الباركود','المخزن','التغير','البيان','الموظف'],...rows.map(r=>[r.id,r.stamp,r.name,r.item_number,r.place,r.delta,r.memo,r.clerk])];
 return [['المورد','الصنف','الباركود','الوحدة','المخزون','صافي البيع','حد الطلب','المقترح','المطلوب','سعر التكلفة','تكلفة الطلب'],...rows.map(r=>[r.party,r.name,r.item_number,r.weighed==1?'كجم':'حبة',r.stock,r.sold,r.minimum,r.suggested,planned(r),r.cost_price,(r.cost_price*planned(r)).toFixed(2)])];
}
function csv(d){
 const escape=v=>{let s=String(v??'').replace(/[\x00-\x1f]/g,' ');if(/^\s*[=+\-@＝＋－＠]/.test(s)&&!/^-\d+(\.\d+)?$/.test(s)||/^0\d{3,}$/.test(s))s="'"+s;return '"'+s.replaceAll('"','""')+'"'};
 const content=csvRows(d).map(r=>r.map(escape).join(',')).join('\r\n');
 const blob=URL.createObjectURL(new Blob(['\uFEFF'+content],{type:'text/csv;charset=utf-8;'}));
 const a=el('a');a.href=blob;a.download='Alsalhi-'+state.area+'-'+(state.id||today)+'.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(blob),30000)
}
function draw(d,print=false){
 V.replaceChildren();P.replaceChildren();A.replaceChildren();T.replaceChildren();
 $('heading').textContent=docs()?'سجل فواتير '+tabs[state.area]:state.area==='prices'?'مقارنة أسعار الموردين':tabs[state.area];
 $('subhead').textContent=[d.item?.name||'',state.loc?d.locations[state.loc]:'المخازن المتاحة',state.area!=='order'?(state.from||'البداية')+' – '+(state.to||'كل التواريخ'):'تغطية '+state.days+' يومًا',currency].filter(Boolean).join('  ·  ');
 if(steps.length)A.append(btn(state.id&&!steps.at(-1).id?'الرجوع للقائمة':'رجوع',goBack));
 if(!state.id&&!print)filters(d.locations);
 if(!print){
  A.append(btn('تحديث',()=>load(scrollY)));
  if(d.rows.length){
   A.append(btn('تصدير CSV',()=>output('csv')));
   if(d.doc){const paperSize=el('select');paperSize.id='rec-width';paperSize.setAttribute('aria-label','مقاس الطباعة');for(const v of ['A4','80','58'])option(paperSize,v,v==='A4'?v:v+' ملم');try{paperSize.value=localStorage.getItem('pos-journal-paper')||'A4'}catch{}A.append(paperSize)}
   A.append(btn(d.doc?'طباعة نسخة':'طباعة النتائج',()=>output('print'),'r-main'));
  }
 }
 if(d.doc)drawDetail(d);
 else if(docs())drawDocs(d);
 else if(state.area==='moves')drawMoves(d);
 else if(state.area==='prices')drawPrices(d);
 else drawOrder(d);
 if(!d.rows.length){const none=box('لا توجد نتائج مطابقة','جرّب توسيع الفترة أو مسح الفلاتر.','r-none');none.append(btn('عرض الكل',()=>visit({...init(state.area),kind:state.area==='order'?'all':''},false)));V.append(none)}
 if(!d.doc&&!print&&(d.more||d.offset)){
  const step=(sign)=>{state.offset=Math.max(0,d.offset+sign*d.limit);load();window.scrollTo(0,0)};
  const prev=btn('السابق',()=>step(-1)),next=btn('التالي',()=>step(1));prev.disabled=!d.offset;next.disabled=!d.more;
  P.append(prev,el('span','صفحة '+(Math.floor(d.offset/d.limit)+1)+' · '+d.rows.length+' من '+num(d.summary?.cnt)),next)
 }
}
async function output(mode){
 const n=++requestId;$('busy').hidden=false;notice();
 try{
   let d=last.doc?last:await query({...state,offset:0,export:'1'});
   if(n!==requestId)return;
   if(!d.rows.length){notice('تغيّرت النتائج. اضغط تحديث.');return}
   if(mode==='csv'){csv(d);return}
   const width=$('width')?.value||'A4';
   if(d.doc){try{localStorage.setItem('pos-journal-paper',width)}catch{}}
   const y=scrollY;printing=true;
   try{
     if(!d.doc)draw({...d,summary:null},true);
     if(width!=='A4'){root.classList.add('narrow');if(width==='58')root.classList.add('tiny')}
     paper.textContent=width==='A4'?'@page{size:A4;margin:10mm}':'@page{margin:1.5mm}@media print{body #rec6{max-width:'+(width==='58'?53:74)+'mm!important;margin:auto!important}}';
     window.print();
   }finally{paper.textContent='';root.classList.remove('narrow','tiny');printing=false;if(!d.doc)draw(last);window.scrollTo(0,y)}
 }catch(e){notice(e instanceof SyntaxError||e instanceof TypeError?'تعذّر تجهيز النتائج. أعد فتح السجل.':e.message)}
 finally{if(n===requestId)$('busy').hidden=true}
}
async function load(y=0){
 const n=++requestId;store();notice();last=null;V.replaceChildren();A.replaceChildren();P.replaceChildren();T.replaceChildren();$('tabs').replaceChildren();
 for(const [k,title] of Object.entries(tabs)){
   const b=btn(title,()=>{if(state.area!==k||state.id||state.item)jump(k)});b.setAttribute('aria-pressed',String(k===state.area));$('tabs').append(b);
 }
 $('heading').textContent=tabs[state.area];$('subhead').textContent='';$('busy').hidden=false;
 try{
  const d=await query(state);if(n!==requestId)return;
  last=d;draw(d);if(y)requestAnimationFrame(()=>window.scrollTo(0,y));
 }catch(e){
  if(n!==requestId)return;
  notice(e instanceof SyntaxError||e instanceof TypeError?'تعذر فتح النتائج. تأكد من اتصالك بجهاز المتجر وأعد المحاولة.':e.message);
  if(steps.length)A.append(btn('رجوع',goBack));A.append(btn('إعادة المحاولة',()=>load()),btn('بدء بحث جديد',()=>visit(init(state.area),false)));
 }finally{if(n===requestId)$('busy').hidden=true}
}
addEventListener('keydown',e=>{
 if(printing||document.querySelector('dialog[open],.modal.in'))return;
 if(e.key==='Escape'&&steps.length){e.preventDefault();goBack()}
 if(e.key==='F2'&&!state.id&&fields.q){e.preventDefault();fields.q.focus();fields.q.select()}
 if(e.ctrlKey&&e.code==='KeyP'&&last?.rows.length){e.preventDefault();output('print')}
});
load();
})();
</script>
<?= view('partial/footer') ?>
