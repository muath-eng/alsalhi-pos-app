<?= view('partial/header') ?>

<?php if (ENVIRONMENT == 'development' || get_cookie('debug') == 'true' || request()->getGet('debug') == 'true') : ?>
    <!-- inject:config:debug:css -->
    <link rel="stylesheet" href="resources/css/bootstrap-tagsinput-5a6d46a06c.css">
    <!-- endinject -->
    <!-- inject:config:debug:js -->
    <script src="resources/js/bootstrap-tagsinput-855a7c7670.js"></script>
    <script src="resources/js/clipboard-908af414ab.js"></script>
    <!-- endinject -->
<?php else : ?>
    <!-- inject:config:prod:css -->
    <link rel="stylesheet" href="resources/config-9a2c464101.min.css">
    <!-- endinject -->
    <!-- inject:config:prod:js -->
    <script src="resources/config-a52b2510c2.min.js"></script>
    <!-- endinject -->
<?php endif; ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<ul class="nav nav-tabs" data-tabs="tabs">
    <li class="active" role="presentation">
        <a data-toggle="tab" href="#info_tab" title="<?= lang('Config.info_configuration') ?>"><?= lang('Config.info') ?></a>
    </li>
    <?php if (!empty($canStoreCopies)): ?>
    <li role="presentation"><a href="#vault_tab" data-toggle="tab" style="font-weight:bold"><span class="glyphicon glyphicon-hdd" aria-hidden="true"></span> النسخ الاحتياطي والاستعادة</a></li>
    <?php endif ?>
    <li role="presentation">
        <a data-toggle="tab" href="#general_tab" title="<?= lang('Config.general_configuration') ?>"><?= lang('Config.general') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#tax_tab" title="<?= lang('Config.tax_configuration') ?>"><?= lang('Config.tax') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#locale_tab" title="<?= lang('Config.locale_configuration') ?>"><?= lang('Config.locale') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#barcode_tab" title="<?= lang('Config.barcode_configuration') ?>"><?= lang('Config.barcode') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#stock_tab" title="<?= lang('Config.location_configuration') ?>"><?= lang('Config.location') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#receipt_tab" title="<?= lang('Config.receipt_configuration') ?>"><?= lang('Config.receipt') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#invoice_tab" title="<?= lang('Config.invoice_configuration') ?>"><?= lang('Config.invoice') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#shortcuts_tab" title="<?= lang('Config.shortcuts_configuration') ?>"><?= lang('Config.shortcuts') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#reward_tab" title="<?= lang('Config.reward_configuration') ?>"><?= lang('Config.reward') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#table_tab" title="<?= lang('Config.table_configuration') ?>"><?= lang('Config.table') ?></a>
    </li>
    <li role="presentation">
        <a data-toggle="tab" href="#system_tab" title="<?= lang('Config.system_conf') ?>"><?= lang('Config.system_conf') ?></a>
    </li>
</ul>

<div class="tab-content">
<?php if(!empty($canStoreCopies)): ?>
<div class="tab-pane" id="vault_tab" dir="rtl">
<style>
#vault_tab{--ink:#163446;--sea:#006c60;--line:#d5e3e5;color:var(--ink);font:15px/1.65 Tahoma,Arial,sans-serif;text-align:right;padding:20px 0 28px}
#vault_tab *{box-sizing:border-box}
#vault_tab [hidden]{display:none!important}
#vault_tab h2,#vault_tab h3,#vault_tab p{color:inherit;line-height:1.55;margin:0}
#vault_tab h2{font-weight:bold;font-size:22px}
#vault_tab h3{font-weight:bold;font-size:17px}
#vault_tab button,#vault_tab input{font:inherit}
#vault_tab button{display:inline-flex;justify-content:center;align-items:center;gap:7px;min-height:40px;padding:7px 15px;color:var(--ink);background:#fff;border-radius:7px;border:1px solid #b6cdd1;cursor:pointer;line-height:1.5;transition:background .15s}
#vault_tab button:hover{background:#eef7f6;border-color:#5b9d98}
#vault_tab button:focus-visible,#vault_tab input:focus-visible{outline:3px solid #3da99d;outline-offset:3px}
#vault_tab .v-primary{background:#006c60;color:white;border-color:#006c60;font-weight:bold}
#vault_tab .v-primary:hover{background:#005449}
#vault_tab button:disabled{opacity:.5;cursor:default}
#vault_tab .v-bar,#vault_tab .v-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#vault_tab .v-bar{justify-content:space-between}
#vault_tab .v-summary{display:grid;grid-template-columns:3fr 2fr;gap:16px;margin:16px 0}
#vault_tab .v-place,#vault_tab .v-latest{border-radius:12px;padding:18px 21px;min-width:0;display:flex;align-items:flex-start;flex-direction:column;gap:10px;justify-content:center}
#vault_tab .v-place{border:1px solid var(--line);background:#fff}
#vault_tab .v-latest{color:white;background:#14394a}
#vault_tab .v-latest small{color:#cef0e9}
#vault_tab .v-date{font:bold 21px/1.5 Tahoma,Arial,sans-serif;font-variant-numeric:tabular-nums}
#vault_tab .v-path{display:block;overflow-wrap:anywhere;max-width:100%;font:14px/1.5 Consolas,Tahoma,sans-serif;direction:ltr;unicode-bidi:isolate;text-align:right}
#vault_tab .v-sub{font-size:13px;color:#4a6670}
#vault_tab .v-notice{padding:12px 15px;border-radius:7px;background:#e8f6f2;color:#005f52;margin:12px 0}
#vault_tab .v-notice[data-type=error],#vault_tab .v-alert{background:#fff2df;color:#7d4304}
#vault_tab .v-alert{padding:12px 16px;border-radius:6px}
#vault_tab .v-history{border:1px solid var(--line);border-radius:10px;overflow:hidden;background:white}
#vault_tab .v-row{display:grid;grid-template-columns:minmax(164px,1.2fr) minmax(128px,1fr) minmax(90px,.6fr) minmax(280px,1.65fr);align-items:center;gap:12px;border-bottom:1px solid var(--line);padding:12px 16px}
#vault_tab .v-row>*{min-width:0;overflow-wrap:anywhere}
#vault_tab .v-row:last-child{border-bottom:0}
#vault_tab .v-row .v-actions{gap:6px}
#vault_tab .v-row button{font-size:14px;min-height:36px;padding:6px 11px}
#vault_tab .v-topline{background:#eef5f6;font-size:13px;font-weight:bold}
#vault_tab .v-id{font-size:12px;padding:2px 6px;background:#dff3ed;color:#046553;border-radius:4px;margin-inline-end:5px}
#vault_tab .v-red{background:#a52e24;border-color:#a52e24;color:white;font-weight:bold}
#vault_tab .v-red:hover{background:#782019}
#vault_tab .v-row time{font-weight:bold;font-variant-numeric:tabular-nums}
#vault_tab dialog{padding:0;border:0;max-width:94vw;width:640px;max-height:91vh;overflow:auto;background:#fff;color:var(--ink);box-shadow:0 16px 70px #001e3466;text-align:right;border-radius:13px;margin:auto}
#vault_tab dialog::backdrop{background:#09212ea3}
#vault_tab .v-panel{display:flex;flex-direction:column;gap:13px;padding:22px}
#vault_tab #vc-preview strong{display:block}#vault_tab #vc-preview{margin:0}#vault_tab #vc-fold-note{margin:0}#vault_tab .v-panel footer{flex-wrap:wrap;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;padding-top:7px}
#vault_tab .v-list{display:grid;grid-template-columns:1fr 1fr;gap:7px;max-height:28vh;overflow-y:auto;border:1px solid var(--line);border-radius:6px;padding:9px}
#vault_tab .v-list button{justify-content:flex-start;overflow-wrap:anywhere;text-align:right;min-width:0;border-color:#edf1f1}
#vault_tab .v-list button:before{content:"";display:block;width:16px;height:12px;background:#ce942a;border-radius:2px;flex-shrink:0}
#vault_tab .v-search{border:1px solid #b6cdd1;padding:8px 12px;border-radius:6px;width:100%}
#vault_tab .v-check{font-size:15px;display:flex;gap:8px;align-items:center;cursor:pointer}
#vault_tab .v-check input{width:20px;height:20px;flex-shrink:0}
#vault_tab .v-footnote{margin:14px 0;line-height:1.9}
#vault_tab .v-loading{position:fixed;inset:0;background:#15324399;z-index:2000;display:flex;align-items:center;justify-content:center}
#vault_tab .v-loading b{padding:20px 26px;border-radius:10px;background:white;color:#173344}
#vault_tab .v-loading b:before{content:"";display:inline-block;vertical-align:middle;width:22px;height:22px;margin-left:13px;border:3px solid #ceeae5;border-top-color:#006c60;border-radius:50%;animation:v-seq 1s linear infinite}
@keyframes v-seq{to{transform:rotate(360deg)}}
@media(max-width:900px){#vault_tab .v-summary{grid-template-columns:1fr}#vault_tab .v-topline{display:none}#vault_tab .v-row:not(.v-topline){grid-template-columns:1fr 1fr}#vault_tab .v-row .v-actions{grid-column:1/-1}#vault_tab .v-list{grid-template-columns:1fr}}
</style>
<div class="v-bar">
 <div><h2>النسخ الاحتياطي والاستعادة</h2><p class="v-sub">احفظ بيانات متجرك وصوره على الجهاز أو الفلاش، واستعد نسخة سابقة من هنا.</p></div>
 <button id="vc-refresh" type="button"><span class="glyphicon glyphicon-refresh" aria-hidden="true"></span>تحديث القائمة</button>
</div>
<div id="vc-message" class="v-notice" role="status" hidden></div>
<div class="v-summary">
 <section class="v-place">
  <h3>مكان حفظ النسخة اليدوية</h3>
  <bdi class="v-path" id="vc-place">…</bdi>
  <div class="v-actions">
   <button class="v-primary" id="vc-create" type="button" disabled><span class="glyphicon glyphicon-save" aria-hidden="true"></span>نسخ احتياطي الآن</button>
   <button id="vc-pick" type="button"><span class="glyphicon glyphicon-folder-open" aria-hidden="true"></span>اختيار المكان أو الفلاش</button>
  </div>
 </section>
 <section class="v-latest"><small id="vc-latest-title">آخر نسخة مكتملة مسجّلة</small><bdi class="v-date" id="vc-date" dir="ltr">…</bdi><span id="vc-latest"></span></section>
</div>
<div class="v-bar" style="margin:18px 0 10px"><h3>النسخ المتاحة <span class="v-sub" id="vc-count"></span></h3>
<button type="button" id="vc-find">البحث عن نسخة على الفلاش أو الجهاز</button></div>
<div class="v-history">
 <div class="v-row v-topline"><span>تاريخ النسخة ووقتها</span><span>المكان</span><span>الحجم</span><span>الإجراءات</span></div>
 <div id="vc-rows"></div>
</div>
<div class="v-actions" style="margin-top:8px"><button type="button" id="vc-more" hidden>عرض نسخ أقدم</button></div>
<p class="v-sub v-footnote">يحفظ النظام النسخة اليومية على الجهاز عند أول تشغيل في اليوم. لتأمين نسخة خارجية، اختر الفلاش ثم اضغط «نسخ احتياطي الآن». انتظر رسالة النجاح قبل فصل الفلاش، واحتفظ به في مكان آمن.</p>
<dialog id="vc-folders" aria-labelledby="vc-picker-title"><div class="v-panel">
 <h3 id="vc-picker-title">اختيار مكان الحفظ</h3>
 <div class="v-actions" id="vc-drives"></div>
 <div class="v-bar"><button type="button" id="vc-up">المجلد السابق</button><bdi class="v-path" id="vc-dir"></bdi></div>
 <input id="vc-filter" autocomplete="off" class="v-search" aria-label="بحث في المجلدات" placeholder="بحث في المجلدات">
 <div class="v-list" id="vc-list"></div>
 <div class="v-notice" id="vc-preview" role="status" hidden></div>
 <div class="v-notice" id="vc-fold-note" role="status"></div>
 <footer><button type="button" data-close>إلغاء</button><button type="button" class="v-primary" hidden id="vc-collect">فحص وتجهيز نسخة محلية</button><button type="button" class="v-primary" id="vc-use">اعتماد هذا المكان</button></footer>
</div></dialog>
<dialog id="vc-restore" aria-labelledby="vc-re-title"><div class="v-panel">
 <h3 id="vc-re-title">استعادة نسخة المتجر</h3>
 <bdi class="v-date" id="vc-when"></bdi><bdi class="v-path" id="vc-where"></bdi>
 <p>تطابقت بصمات ملفات النسخة. سيحفظ النظام نسخة أمان محلية من الوضع الحالي قبل استعادة البيانات والصور.</p>
 <div id="vc-origin" class="v-sub" hidden>الوقت المعروض هو وقت تعديل ملف البيانات، وقد يختلف عن تاريخ إنشاء النسخة.</div>
 <div class="v-alert">ستعود الأرصدة والفواتير إلى وقت هذه النسخة، ولن تُدمج معها الحركات اللاحقة. ستحتاج إلى تسجيل الدخول بحساب من النسخة المستعادة.</div>
 <label class="v-check"><input type="checkbox" id="vc-agree">أثق بمصدر النسخة وأوقفت العمل على جميع أجهزة الكاشير.</label>
 <footer><button type="button" data-close>إلغاء</button><button type="button" id="vc-confirm" class="v-red" disabled>استعادة النسخة المحددة</button></footer>
</div></dialog>
<div class="v-loading" id="vc-busy" hidden role="status"><b id="vc-progress"></b></div>
</div>
<script>
(()=>{
const box=document.getElementById("vault_tab"),$id=s=>box.querySelector("#vc-"+s);
const endpoint=<?= json_encode(site_url('config/snapshots'), JSON_HEX_TAG) ?>;
const login=<?= json_encode(site_url('login'), JSON_HEX_TAG) ?>;
const key=<?= json_encode(csrf_token()) ?>,csrf=<?= json_encode(csrf_hash()) ?>;
let state,folder,selected,source={},mode='select',busy=false,limit=8;
const node=(tag,txt,cls)=>{let n=document.createElement(tag);if(txt!==undefined)n.textContent=txt;if(cls)n.className=cls;return n};
const btn=(txt,fn)=>{let b=node('button',txt);b.type='button';b.onclick=fn;return b};
const same=(a,b)=>String(a).toLowerCase()===String(b).toLowerCase();
const size=n=>n<1048576?Math.ceil(n/1024)+' كيلوبايت':(n/1048576).toFixed(1)+' ميجابايت';
function note(msg,error=false,element=$id('message')){
 element.textContent=msg;element.hidden=!msg;element.dataset.type=error?'error':'ok';
}
async function api(op,values={}){
 const body=new URLSearchParams({[key]:csrf,op,...values});
 const r=await fetch(endpoint,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
 if(r.status===401||r.redirected)throw Error('انتهت الجلسة. سجّل الدخول مجددًا.');
 if(r.status===403)throw Error('هذه العملية للمدير على جهاز المتجر. أعد فتح الإعدادات لتحديث الجلسة.');
 if(!r.ok)throw Error('تعذر تأكيد النتيجة. حدّث القائمة قبل تكرار العملية.');
 let data=await r.json();
 if(!data.ok)throw Error(data.message||'تعذّر إكمال العملية.');
 return data.data;
}
async function job(label,fn){
 if(busy)return;
 busy=true;note('');
 $id('progress').textContent=label;$id('busy').hidden=false;
 try{await fn();}
 catch(e){
   const m=e instanceof TypeError||e instanceof SyntaxError?'تعذّر الاتصال بالنظام. أعد فتح الإعدادات وتحقق من القائمة.':e.message;
   note(m,true,$id('folders').open?$id('fold-note'):$id('message'));
   if(!$id('folders').open)$id('message').scrollIntoView({block:'nearest'});
 }finally{busy=false;$id('busy').hidden=true;}
}
function mark(row){return {path:row.path,disk:row.disk,id:row.id,token:row.token};}
function place(row){
 if(same(row.path,state.local))return 'المستندات على الجهاز';
 const drive=state.drives.find(d=>d.disk===row.disk&&same(d.path,row.path.slice(0,3)));
 return drive&&drive.label?drive.label+' ('+row.path.slice(0,2)+')':row.path.slice(0,3);
}
function render(s){
 state=s;
 $id('latest-title').textContent='آخر نسخة مكتملة مسجّلة';
 $id('place').textContent=s.path;
 $id('create').disabled=!s.ready;
 if(!s.ready)note('مكان الحفظ غير متصل. وصّل الفلاش ثم اضغط «تحديث القائمة» أو اختر مكانًا آخر.',true);
 $id('date').textContent=s.latest?s.latest.date:'لا توجد نسخة بعد';
 $id('latest').textContent=s.latest?place(s.latest)+'  ·  '+size(s.latest.bytes):'أنشئ أول نسخة من زر النسخ الاحتياطي.';
 if(s.latest&&s.latest.collected)$id('latest').textContent+=' · وقت تعديل ملف البيانات';
 if(s.absent)$id('latest').textContent+='  ·  غير ظاهرة في القائمة. وصّل القرص أو ابحث في مكان الحفظ.';
 $id('count').textContent='('+s.rows.length+')';
 $id('more').hidden=s.rows.length<=limit;
 let list=$id('rows');list.replaceChildren();
 if(!s.rows.length)list.append(node('p','لا توجد نسخ في الأماكن المتصلة. يمكنك إنشاء نسخة جديدة أو البحث على فلاش آخر.','v-notice'));
 for(const row of s.rows.slice(0,limit)){
   let entry=node('div',undefined,'v-row'),dt=node('div'),time=node('time',row.date);
   time.dir='ltr';dt.append(time);
   dt.append(node('bdi',row.id,'v-path'));
   if(row.collected)dt.append(node('div','وقت تعديل ملف البيانات','v-sub'));
   if(row.safety)dt.append(node('div','نسخة أمان قبل الاستعادة','v-sub'));
   let path=node('div',place(row));path.title=row.path;
   let actions=node('div',undefined,'v-actions');
   if(row.complete){
     actions.append(btn('فحص',()=>check(row,false)),btn('استعادة',()=>check(row,true)));
     if(s.ready&&!same(row.path,s.path))actions.append(btn('نسخ إلى الوجهة',()=>job('جارٍ نقل نسخة مطابقة مع إبقاء الأصل…',async()=>{
       const done=await api('copy',{...mark(row),destination:s.path,volume:s.disk});
       await load();note('تم حفظ نسخة مطابقة في '+done.path+' دون تغيير النسخة الأصلية.');
     })));
   }else actions.append(node('span','نسخة غير مكتملة','v-alert'));
   entry.append(dt,path,node('span',size(row.bytes),'v-sub'),actions);list.append(entry);
 }
}
async function load(){render(await api('status',source));}
function refresh(){source={};limit=8;return job('جارٍ قراءة النسخ والأقراص…',load);}
function check(row,restore){
 job('جارٍ فحص قاعدة البيانات وأرشيف الصور…',async()=>{
   await api('verify',mark(row));
   if(!restore){note('تطابقت بصمات البيانات والصور للنسخة المحفوظة في '+row.date+'.');$id('message').scrollIntoView({block:'nearest'});return;}
   selected=row;
   $id('when').textContent=row.date;
   $id('origin').hidden=!row.collected;
   $id('where').textContent=row.path+'\\'+row.id;
   $id('agree').checked=false;$id('confirm').disabled=true;$id('restore').showModal();
 });
}
$id('agree').onchange=()=>{$id('confirm').disabled=!$id('agree').checked;};
$id('confirm').onclick=()=>{
 if(!selected||!$id('agree').checked||busy)return;
 const chosen=selected;selected=null;$id('restore').close();
 job('جارٍ حفظ نسخة أمان واستعادة المتجر. اترك النافذة مفتوحة…',async()=>{
   const r=await api('restore',{...mark(chosen),confirm:'yes'});
   if(r.restored){box.querySelectorAll('button').forEach(b=>b.disabled=true);note('تمت الاستعادة بنجاح. جارٍ فتح شاشة تسجيل الدخول…');setTimeout(()=>location.replace(login),1600);}
 });
};
$id('create').onclick=()=>job('جارٍ حفظ البيانات والصور والتحقق من النسخة…',async()=>{
 const r=await api('backup',{path:state.path,disk:state.disk});
 source={};limit=8;await load();note('اكتمل النسخ في '+r.date+'  ·  '+r.path);
});
function showMatches(s,where,disk,id){
 const rows=s.rows.filter(r=>same(r.path,where)&&same(r.disk,disk)&&(!id||same(r.id,id)));
 if(!rows.length)throw Error('لم أجد النسخة في المكان المحدد. تأكد من اتصال القرص ثم أعد فتح المجلد.');
 const latest=rows.find(r=>r.complete);
 render({...s,rows,latest,absent:false});
 $id('latest-title').textContent='أحدث نسخة مكتملة في نتائج البحث';
 $id('folders').close();
 note('تظهر نتائج هذا الاختيار فقط. اضغط «تحديث القائمة» للعودة إلى جميع النسخ المحلية.');
 $id('rows').scrollIntoView({block:'nearest'});
}
function resetChoice(){
 folder=null;
 $id('use').disabled=true;
 $id('collect').hidden=true;
 $id('preview').hidden=true;
 $id('preview').replaceChildren();
}
function preview(r){
 const card=$id('preview');
 if(mode!=='find')return;
 if(r.count>0&&r.latest){
   card.append(node('strong','عدد النسخ الموجودة هنا '+r.count+' · '+r.latest.date),
     node('div','اضغط «عرض النسخ هنا» لعرضها في الجدول حتى إذا كانت قائمة المجلدات فارغة.','v-sub'));
 }
 if(r.loose){
   if(r.loose.complete){
     card.append(node('strong','عثرنا على ملفات نسخة خارج مجلدها'),
       node('div','وقت تعديل ملف البيانات '+r.loose.date+'، وقد يختلف عن وقت إنشاء النسخة.','v-sub'),
       node('div','سنفحص الملفات الأربعة ونحفظ نسخة منها في المستندات دون تغيير الأصل أو استعادة البيانات.','v-sub'));
     $id('collect').hidden=false;
   }else{
     card.append(node('strong','ملفات النسخة غير مكتملة أو ملفات التحقق غير صالحة.'),
       node('bdi','store.sql · store.sql.sha256 · images.tar · images.tar.sha256','v-path'));
   }
 }
 card.hidden=!card.childElementCount;
}
$id('collect').onclick=()=>{
 if(busy||mode!=='find'||!folder||!folder.loose||!folder.loose.complete)return;
 const item=folder.loose;
 job('جارٍ التحقق من الملفات الأربعة وتجهيز نسخة محلية…',async()=>{
   const saved=await api('collect',mark(item));
   source={};limit=8;
   const s=await api('status');
   showMatches(s,saved.path,saved.disk,saved.id);
   note('النسخة جاهزة في المستندات. لم تتغيّر بيانات المتجر. راجع النسخة ثم اختر «فحص» قبل الاستعادة.');
 });
};

function children(){
 let term=$id('filter').value.trim().toLowerCase(),list=$id('list');list.replaceChildren();
 for(let f of folder.items.filter(n=>n.toLowerCase().includes(term))){
  list.append(btn(f,()=>browse(folder.path.replace(/\\?$/,'\\')+f,folder.disk)));
 }
 if(!list.childElementCount)list.append(node('span',term?'لا توجد نتائج':(mode==='find'&&folder.count?'النسخ مدرجة أدناه.':'لا توجد مجلدات فرعية.'),'v-sub'));
}
async function browse(path,disk){
 if(!disk){note('هذا القرص غير متصل.',true,$id('fold-note'));return;}
 if(busy)return;
 resetChoice();
 $id('dir').textContent='';$id('filter').value='';$id('list').replaceChildren();$id('up').disabled=true;
 await job('جارٍ قراءة المجلدات…',async()=>{
   const r=await api('browse',{path,disk});folder=r;$id('filter').value='';
   $id('dir').textContent=r.path;$id('up').disabled=!r.parent;
   children();preview(r);
   const hint=mode==='select'?'ستُحفظ النسخ في '+r.where:
     r.count?'مكان النسخ '+r.where:r.loose?'إذا كانت لديك نسخة أخرى، افتح المجلد الذي يحتوي عليها.':
     'لا توجد نسخة هنا. افتح المجلد الذي يحتوي على النسخة بعد فك الضغط إن كانت مضغوطة.';
   note(hint,false,$id('fold-note'));
   $id('use').disabled=mode==='find'&&r.count===0;
 });
}
function picker(action){
 job('جارٍ تحديث قائمة الفلاش والأقراص…',async()=>{
   source={};await load();mode=action;resetChoice();
   const pick=$id('folders'),drives=$id('drives');drives.replaceChildren();
   $id('picker-title').textContent=action==='select'?'اختيار مكان حفظ النسخة':'البحث عن نسخة دون تغيير مكان الحفظ';
   $id('use').textContent=action==='select'?'اعتماد هذا المكان':'عرض النسخ هنا';
   $id('use').disabled=true;$id('up').disabled=true;
   $id('list').replaceChildren();$id('filter').value='';$id('dir').textContent='';
   for(const drive of [...state.drives].sort((a,b)=>Number(b.removable)-Number(a.removable))){
     let label=(drive.removable?'فلاش · ':'')+(drive.label||'قرص')+' ('+drive.path.slice(0,2)+')';
     const b=btn(label,()=>browse(drive.path,drive.disk));b.title='متاح '+size(drive.free);
     if(drive.removable)b.className='v-primary';drives.append(b);
   }
   for(const [lab,path] of [['المستندات',state.docs],['سطح المكتب',state.desktop]]){
     const drive=state.drives.find(x=>same(x.path,path.slice(0,3)));
     if(drive)drives.append(btn(lab,()=>browse(path,drive.disk)));
   }
   note('اختر قرصًا ثم افتح المجلد المطلوب. يمكنك اختيار الفلاش مباشرةً.',false,$id('fold-note'));
   pick.showModal();
 });
}
$id('filter').oninput=()=>{if(folder)children()};
$id('up').onclick=()=>{if(folder&&folder.parent)browse(folder.parent,folder.disk)};
$id('use').onclick=()=>{
 if(!folder||busy)return;
 job('جارٍ قراءة المكان المحدد…',async()=>{
  let s;
  if(mode==='select'){
   source={};s=await api('select',{path:folder.path,disk:folder.disk});
  }else{
   const chosen={destination:folder.path,volume:folder.disk};
   s=await api('status',chosen);source=chosen;limit=8;
   showMatches(s,folder.where,folder.disk);
   return;
  }
  limit=8;$id('folders').close();render(s);
  if(s.ready)note(mode==='select'?'تم اعتماد المكان. اضغط «نسخ احتياطي الآن» لحفظ نسخة جديدة.':'تظهر النسخ المتاحة في الجدول. اختر التاريخ المطلوب ثم «استعادة».');
 });
};
box.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>{if(!busy)b.closest('dialog').close()});
box.querySelectorAll('dialog').forEach(d=>d.oncancel=e=>{if(busy)e.preventDefault()});
$id('pick').onclick=()=>picker('select');$id('find').onclick=()=>picker('find');
$id('more').onclick=()=>{limit+=8;render(state)};
$id('refresh').onclick=refresh;
document.querySelector('a[href="#vault_tab"]').addEventListener('click',()=>{if(!busy)refresh()});
})();

</script>
<?php endif ?>


    <div class="tab-pane fade in active" id="info_tab">
        <?= view('configs/info_config') ?>
    </div>
    <div class="tab-pane" id="general_tab">
        <?= view('configs/general_config') ?>
    </div>
    <div class="tab-pane" id="tax_tab">
        <?= view('configs/tax_config') ?>
    </div>
    <div class="tab-pane" id="locale_tab">
        <?= view('configs/locale_config') ?>
    </div>
    <div class="tab-pane" id="barcode_tab">
        <?= view('configs/barcode_config') ?>
    </div>
    <div class="tab-pane" id="stock_tab">
        <?= view('configs/stock_config') ?>
    </div>
    <div class="tab-pane" id="receipt_tab">
        <?= view('configs/receipt_config') ?>
    </div>
    <div class="tab-pane" id="invoice_tab">
        <?= view('configs/invoice_config') ?>
    </div>
    <div class="tab-pane" id="shortcuts_tab">
        <?= view('configs/shortcuts_config') ?>
    </div>
    <div class="tab-pane" id="reward_tab">
        <?= view('configs/reward_config') ?>
    </div>
    <div class="tab-pane" id="table_tab">
        <?= view('configs/table_config') ?>
    </div>
    <div class="tab-pane" id="system_tab">
        <?= view('configs/system_config') ?>
    </div>
</div>

<?= view('partial/footer') ?>
