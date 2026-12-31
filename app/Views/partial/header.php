<?php
/**
 * @var object $user_info
 * @var array $allowed_modules
 * @var CodeIgniter\HTTP\IncomingRequest $request
 * @var array $config
 */

use Config\Services;
use App\Libraries\StoreBrand;
require_once __DIR__.'/../../Libraries/StoreBrand.php';

$request = Services::request();
?>

<!doctype html>
<html lang="<?= current_language_code() ?>" dir="<?= str_starts_with(current_language_code(), 'ar') ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc(StoreBrand::name($config)) . ' | ' . lang('Common.powered_by', ['app' => 'OSPOS', 'version' => esc(config('App')->application_version)]) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= esc(StoreBrand::image($config), 'attr') ?>">
    <?php $theme = (empty($config['theme']) ? 'flatly' : esc($config['theme'])); ?>
    <link rel="stylesheet" href="resources/bootswatch/<?= "$theme" ?>/bootstrap.min.css">

    <?php if (ENVIRONMENT == 'development' || get_cookie('debug') == 'true' || $request->getGet('debug') == 'true') : ?>
        <!-- inject:debug:css -->
        <link rel="stylesheet" href="resources/css/jquery-ui-49d1c743e3.css">
        <link rel="stylesheet" href="resources/css/bootstrap-dialog-1716ef6e7c.css">
        <link rel="stylesheet" href="resources/css/jasny-bootstrap-40bf85f3ed.css">
        <link rel="stylesheet" href="resources/css/bootstrap-datetimepicker-66374fba71.css">
        <link rel="stylesheet" href="resources/css/daterangepicker-85523b7dfe.css">
        <link rel="stylesheet" href="resources/css/bootstrap-select-66d5473b84.css">
        <link rel="stylesheet" href="resources/css/bootstrap-table-9415887f7f.css">
        <link rel="stylesheet" href="resources/css/bootstrap-table-sticky-header-07d65e7533.css">
        <link rel="stylesheet" href="resources/css/bootstrap-toggle-e12db6c1f3.css">
        <link rel="stylesheet" href="resources/css/bootstrap-4875cf7b0d.autocomplete.css">
        <link rel="stylesheet" href="resources/css/invoice-a99a4dfac3.css">
        <link rel="stylesheet" href="resources/css/ospos-d50d945ab5.css">
        <link rel="stylesheet" href="resources/css/ospos_print-bf10c1438b.css">
        <link rel="stylesheet" href="resources/css/popupbox-57d45cb822.css">
        <link rel="stylesheet" href="resources/css/receipt-600c014410.css">
        <link rel="stylesheet" href="resources/css/register-e88ac141ce.css">
        <link rel="stylesheet" href="resources/css/reports-ace7faf688.css">
        <!-- endinject -->
        <!-- inject:debug:js -->
        <script src="resources/js/jquery-12e87d2f3a.js"></script>
        <script src="resources/js/jquery-ui-c0267985b7.js"></script>
        <script src="resources/js/bootstrap-894d79839f.js"></script>
        <script src="resources/js/bootstrap-table-d4bc308c7c.js"></script>
        <script src="resources/js/bootstrap-table-mobile-e5b76c7e5a.js"></script>
        <script src="resources/js/bootstrap-table-sticky-header-b611d1fab9.js"></script>
        <script src="resources/js/moment-ad3346f890.min.js"></script>
        <script src="resources/js/jquery-4fa896f615.form.js"></script>
        <script src="resources/js/jquery-8416e49527.validate.js"></script>
        <script src="resources/js/bootstrap-dialog-27123abb65.js"></script>
        <script src="resources/js/jasny-bootstrap-7c6d7b8adf.js"></script>
        <script src="resources/js/bootstrap-select-b01896a67b.js"></script>
        <script src="resources/js/bootstrap-toggle-1c7a19a049.js"></script>
        <script src="resources/js/bootstrap-notify-376bc6eb87.js"></script>
        <script src="resources/js/bootstrap-datetimepicker-25e39b7ef8.js"></script>
        <script src="resources/js/purify-671656fa8f.js"></script>
        <script src="resources/js/daterangepicker-048c56a690.js"></script>
        <script src="resources/js/imgpreview-1db063409f.full.jquery.js"></script>
        <script src="resources/js/manage_tables-cc0afa1de6.js"></script>
        <script src="resources/js/nominatim-d187095956.autocomplete.js"></script>
        <!-- endinject -->
        <!-- inject:debug:deferred:js -->
        <script src="resources/js/bootstrap-table-export-9bab513c39.js" defer></script>
        <script src="resources/js/FileSaver-e73b1946e8.js" defer></script>
        <script src="resources/js/html2canvas-e1d3a8d7cd.js" defer></script>
        <script src="resources/js/jspdf-bbbebb610c.umd.js" defer></script>
        <script src="resources/js/jspdf-6221cbe80a.plugin.autotable.js" defer></script>
        <script src="resources/js/xlsx-6b3130af1c.full.min.js" defer></script>
        <script src="resources/js/tableExport-3d506dfa61.min.js" defer></script>
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:prod:css -->
        <link rel="stylesheet" href="resources/opensourcepos-a298d566e7.min.css">
        <!-- endinject -->
        <!-- inject:prod:js -->
        <script src="resources/jquery-2c872dbe60.min.js"></script>
        <script src="resources/opensourcepos-554a349a93.min.js"></script>
        <!-- endinject -->
        <!-- inject:prod:deferred:js -->
        <script src="resources/opensourcepos-deferred-6b9b286248.min.js" defer></script>
        <!-- endinject -->
    <?php endif; ?>

    <?= view('partial/header_js') ?>
    <?= view('partial/lang_lines') ?>

    <style>
        html {
            overflow: auto;
        }
    </style>
<style>
html[dir=rtl] body{font-family:Tahoma,"Segoe UI",Arial,sans-serif;direction:rtl}
html[dir=rtl] :is(input,button,select,textarea,.btn,.modal-title,.dropdown-menu,.popover,.tooltip,.bootstrap-table){font-family:inherit}
html[dir=rtl] :is(.dropdown-menu,.modal-body,.panel-body,.form-control:not([type=number]),th:not([style*="text-align"]),.ui-autocomplete,.list-group-item){text-align:right}
html[dir=rtl] :is(input[type=email],input[type=tel],input[type=number],input[type=date],input[type=time],input[type=url],#barcode,.barcode,code,pre,#liveclock){direction:ltr;unicode-bidi:isolate}
html[dir=rtl] .modal-header .close{float:left}
html[dir=rtl] .modal-footer{text-align:left}
html[dir=rtl] .modal-footer .btn+.btn{margin-right:5px}
html[dir=rtl] :is(.checkbox,.radio) label{padding-left:0;padding-right:22px}
html[dir=rtl] :is(.checkbox,.radio) input{margin-left:0;margin-right:-20px}
html[dir=rtl] .navbar-nav>li>a{padding-inline:8px;white-space:normal}
html[dir=rtl] .input-group{direction:rtl}
html[dir=rtl] .dropdown-menu:not(.dropdown-menu-left){right:0;left:auto}
html[dir=rtl] .table-responsive{overflow-x:auto}
html[dir=rtl] :is(.datepicker,.daterangepicker,.chartist,.ct-chart,.pagination){direction:ltr}
@media(min-width:768px){html[dir=rtl] .navbar-nav>li,html[dir=rtl] .form-group>[class*="col-"],html[dir=rtl] .modal-body .row>[class*="col-"]{float:right}html[dir=rtl] .form-horizontal .control-label{text-align:left}}
@media(max-width:767px){html[dir=rtl] .modal-dialog{max-width:calc(100vw - 20px)}html[dir=rtl] .nav-tabs>li{float:right}}
</style>
<style>.pos-nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px auto 16px}.pos-nav .btn{min-width:92px;padding:8px 14px}.pos-nav .glyphicon{margin-left:5px}.pos-modal-back{margin-inline:6px}</style>
<script>
(()=>{
 let entry=null;
 try{entry=localStorage.getItem('alsalhi-login-screen')}catch(e){}
 addEventListener('pagehide',e=>{if(e.persisted)document.documentElement.style.visibility='hidden'});
 addEventListener('pageshow',e=>{
   if(!e.persisted)return;
   let changed=true;
   try{changed=!entry||localStorage.getItem('alsalhi-login-screen')!==entry}catch(e){}
   if(changed){location.replace("<?= site_url('home') ?>");return}
   document.documentElement.style.visibility='';
 });
})();
</script>
<style>
@media screen{
 .wrapper>.topbar{background:#291911;color:#f5eee3}
 .topbar .dh-store{color:#f5d79e;font-size:13px;font-weight:normal}
 .wrapper>.navbar.navbar-default{background:#422518;border:0;border-bottom:2px solid #c99242}
 .navbar.navbar-default .navbar-header .dh-home{display:flex;align-items:center;justify-content:center;gap:7px;direction:rtl;min-height:56px;height:auto;padding:7px 9px;margin:0;color:#ffdf99;font-size:17px}
 .navbar .dh-home img{width:36px;height:36px;border-radius:50%;background:#fff;filter:sepia(1) saturate(1.6)}
 .navbar.navbar-default .navbar-nav>li>a.menu-icon{color:#fff9ee}
 .navbar.navbar-default .navbar-nav>li>a.menu-icon .glyphicon{color:#edc782;font-size:17px;margin-bottom:3px}
 .navbar.navbar-default .navbar-nav>li.active>a.menu-icon,.navbar.navbar-default .navbar-nav>li>a.menu-icon:hover,.navbar.navbar-default .navbar-nav>li>a.menu-icon:focus{color:#482612;background:#fff6e7}
 .navbar.navbar-default .navbar-nav>li:is(.active,:hover,:focus-within)>a.menu-icon .glyphicon{color:#855020}
 .navbar.navbar-default .navbar-toggle .icon-bar{background:#fff2d0}
 @media(min-width:768px) and (max-width:1199px){.dh-home b{display:none}.navbar.navbar-default .navbar-header .dh-home{padding-inline:2px}html[dir=rtl] .navbar.navbar-default .navbar-nav>li>a.menu-icon{padding-inline:5px;font-size:12px}}
 @media(max-width:767px){.topbar .dh-store{display:none}.navbar.navbar-default .navbar-header .dh-home{min-height:48px}}
}
@media screen and (min-width:768px) and (max-width:991px){
 .wrapper>.navbar>.container{display:flex;direction:ltr;align-items:center;width:100%;padding-inline:10px}
 .wrapper>.navbar .navbar-header{flex:0 0 54px}
 .wrapper>.navbar .navbar-collapse.collapse{flex:1;min-width:0;padding:0}
 .wrapper>.navbar .navbar-collapse .navbar-nav{display:flex;flex-wrap:wrap;direction:rtl;align-items:stretch;justify-content:center;margin:0;float:none!important}
 .wrapper>.navbar .navbar-nav>li{float:none!important;flex:0 0 auto}
 html[dir=rtl] .wrapper>.navbar.navbar-default .navbar-nav>li>a.menu-icon{display:flex;align-items:center;gap:5px;white-space:nowrap;padding:8px 8px;line-height:20px}
 .navbar.navbar-default .navbar-nav>li>a.menu-icon .glyphicon{font-size:14px;margin:0}
 .navbar.navbar-default .navbar-nav>li>a.menu-icon br{display:none}
}

</style>
</head>

<body>
    <div class="wrapper">
        <div class="topbar">
            <div class="container">
                <div class="navbar-left">
                    <div id="liveclock"><?= date($config['dateformat'] . ' ' . $config['timeformat']) ?></div>
                </div>

                <div class="navbar-right" style="margin: 0;">
                    <?= anchor("home/changePassword/{$user_info->person_id}", esc(html_entity_decode("{$user_info->first_name} {$user_info->last_name}", ENT_QUOTES | ENT_HTML5, 'UTF-8')), ['class' => 'modal-dlg', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Employees.change_password')]) ?>
                    <span>&nbsp;|&nbsp;</span>
                    <?= form_open('home/logout', ['id' => 'logout_form', 'style' => 'display: inline;']) ?>
                        <button type="submit" id="logout_button" class="btn-link" style="padding: 0; border: none; background: none; color: inherit;"><?= lang('Login.logout') ?></button>
                    <?= form_close() ?>
                </div>

                <div class="navbar-center" style="text-align: center;">
                    <strong class="dh-store"><?= esc(StoreBrand::name($config)) ?> <?php if (StoreBrand::description() !== ''): ?><span aria-hidden="true">·</span> <?= esc(StoreBrand::description()) ?><?php endif ?></strong>
                </div>
            </div>
        </div>

        <div class="navbar navbar-default" role="navigation">
            <div class="container">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target=".navbar-collapse">
                        <span class="sr-only"><?= str_starts_with(current_language_code(), 'ar') ? 'فتح قائمة التنقل' : 'Toggle navigation' ?></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </button>

                    <a class="navbar-brand dh-home" href="<?= site_url('home') ?>" aria-label="الصفحة الرئيسية · <?= esc(StoreBrand::name($config)) ?>">
                       <img src="<?= esc(StoreBrand::image($config), 'attr') ?>" width="36" height="36" alt=""><b><?= esc(StoreBrand::name($config)) ?></b>
                    </a>
                </div>

                <div class="navbar-collapse collapse">
                    <ul class="nav navbar-nav navbar-right">
                        <?php foreach ($allowed_modules as $module): ?>
                            <li class="<?= $module->module_id == $request->getUri()->getSegment(1) ? 'active' : '' ?>">
                                <a href="<?= base_url($module->module_id) ?>" title="<?= lang("Module.$module->module_id") ?>" class="menu-icon">
                                    <span class="glyphicon glyphicon-<?= StoreBrand::icon((string)$module->module_id) ?>" aria-hidden="true"></span><br>
                                    <?= lang('Module.' . $module->module_id) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>



<?php
$r6root=$request->getUri()->getSegment(1)?:'home';
$r6sub=$request->getUri()->getSegments()[1]??'';
$r6who=(int)session('person_id');
try{$r6areas=\App\Libraries\ShopJournal::rights($r6who);}catch(\Throwable $err){$r6areas=[];}
$r6journal=site_url('home/journal');
$r6home=$r6root==='home'&&empty($r6sub);
$r6here=$r6root==='home'&&$r6sub==='journal';
?>
<style>
.pos-nav{gap:7px;margin:8px auto 15px;align-items:center}
.pos-nav a.btn,.pos-nav button.btn{min-width:0;min-height:35px;padding:7px 13px;font-size:14px;border-radius:7px}
.pos-nav .pos-jump{color:#075b53;background:#e5f5f0;border:1px solid #afdbcf;font-weight:bold}
.pos-nav .pos-jump:hover,.pos-nav .pos-jump:focus{background:#caebdf}
.pos-nav .pos-find{margin-inline-start:auto}
#pos-command{width:min(520px,94vw);max-height:85vh;overflow:auto;border:none;border-radius:13px;padding:19px;text-align:right;font:15px/1.6 Tahoma,Arial;color:#173548;box-shadow:0 20px 85px #00172642;margin:auto}
#pos-command::backdrop{background:#0b253ca8}
#pos-command [hidden]{display:none!important}
#pos-command input{width:100%;padding:10px;border-radius:6px;border:1px solid #9fbbc3;margin:12px 0}
#pos-command a{display:block;color:#16374c;padding:9px 12px;border-bottom:1px solid #e3ebef;text-decoration:none}
#pos-command a:hover,#pos-command a:focus{background:#edf8f4;color:#005f53}
@media print{.pos-nav,#pos-command{display:none!important}}
</style>
<nav class="container hidden-print pos-nav" aria-label="التنقل" dir="rtl">
<?php if(!$r6home): ?>
<a class="btn btn-primary btn-sm" id="pos-return" href="<?= site_url('home') ?>">→ رجوع</a>
<a class="btn btn-default btn-sm" href="<?= site_url('home') ?>">الرئيسية</a>
<?php endif ?>
<?php if($r6root==='account_ledger'&&!empty($person_id)): ?>
<a class="btn btn-default btn-sm" href="<?= site_url('account_ledger') ?>?type=<?= esc($type, 'url') ?>">قائمة الحسابات</a>
<?php endif ?>
<?php if(!$r6here&&!empty($r6areas)): ?>
<?php if(isset($r6areas['buys'])&&($r6home||in_array($r6root,['receivings','suppliers','office'],true))): ?>
<a class="btn pos-jump" href="<?= $r6journal ?>?area=buys">سجل فواتير المشتريات</a>
<?php endif ?>
<?php if(isset($r6areas['sales'])&&($r6home||in_array($r6root,['sales','customers','office'],true))): ?>
<a class="btn pos-jump" href="<?= $r6journal ?>?area=sales">سجل فواتير المبيعات</a>
<?php endif ?>
<?php if(isset($r6areas['moves'])&&($r6home||$r6root==='items')): ?>
<a class="btn pos-jump" href="<?= $r6journal ?>?area=moves">حركة الأصناف</a>
<?php endif ?>
<?php if(isset($r6areas['order'])&&($r6home||in_array($r6root,['items','receivings'],true))): ?>
<a class="btn pos-jump" href="<?= $r6journal ?>?area=order">قائمة الشراء</a>
<?php endif ?>
<?php if(isset($r6areas['prices'])&&in_array($r6root,['receivings','suppliers'],true)): ?>
<a class="btn pos-jump" href="<?= $r6journal ?>?area=prices">مقارنة الأسعار</a>
<?php endif ?>
<?php endif ?>
<button type="button" class="btn btn-default pos-find" id="pos-find">بحث في الشاشات <small dir="ltr">Ctrl + K</small></button>
</nav>
<dialog id="pos-command" dir="rtl" aria-label="انتقال سريع">
<button type="button" class="btn btn-default btn-sm" style="float:left" id="pos-quit">رجوع ×</button>
<strong>إلى أين تريد الانتقال؟</strong>
<input type="search" placeholder="اكتب اسم الشاشة ثم اضغط Enter" aria-label="اسم الشاشة" id="pos-word" autocomplete="off">
<div id="pos-choices">
<a href="<?= site_url('home') ?>">الرئيسية</a>
<a href="<?= site_url('home/desk') ?>">مركز الإدارة والورديات</a>
<?php foreach($r6areas as $k=>$label): ?>
<a href="<?= $r6journal.'?area='.$k ?>"><?= esc(match($k){'buys'=>'سجل فواتير المشتريات والموردين','sales'=>'سجل فواتير المبيعات والعملاء','prices'=>'مقارنة أسعار الموردين','order'=>'قائمة الشراء والنواقص والأصناف الراكدة',default=>$label}) ?></a>
<?php endforeach ?>
<?php foreach($allowed_modules as $module): ?>
<a href="<?= site_url($module->module_id) ?>"><?= esc(lang('Module.'.$module->module_id)) ?></a>
<?php endforeach ?>
</div>
<p hidden id="pos-miss">لا توجد شاشة مطابقة ضمن القائمة المتاحة لك.</p>
</dialog>
<script>
(()=>{
 const cmd=document.getElementById('pos-command'),word=document.getElementById('pos-word'),button=document.getElementById('pos-find'),back=document.getElementById('pos-return');
 const choices=[...document.querySelectorAll('#pos-choices a')];
 const clean=s=>s.trim().replace(/[إأآ]/g,'ا').replace(/ة/g,'ه').replace(/[\u064b-\u065f]/g,'').toLowerCase();
 function filter(){const q=clean(word.value);choices.forEach(a=>a.hidden=!clean(a.textContent).includes(q));document.getElementById('pos-miss').hidden=choices.some(a=>!a.hidden)}
 word.oninput=filter;button.onclick=()=>{if(!cmd.open){word.value='';filter();cmd.showModal();word.focus()}};
 document.getElementById('pos-quit').onclick=()=>cmd.close();
 cmd.addEventListener('keydown',e=>{e.stopPropagation();if(e.key==='Escape'){e.preventDefault();cmd.close();return}if(e.key==='Enter'&&e.target===word){e.preventDefault();choices.find(a=>!a.hidden)?.click()}});
 window.addEventListener('keydown',e=>{
  if(e.ctrlKey&&!e.shiftKey&&!e.altKey&&e.code==='KeyK'&&!document.querySelector('dialog[open],.modal.in')){e.preventDefault();button.click()}
 },true);
 const root=new URL(<?= json_encode(site_url('home'),JSON_HEX_TAG) ?>,location.origin);
 const scope=root.pathname.replace(/home\/?$/,'');
 const safe=['home','office','account_ledger','reports','customers','suppliers','items','item_kits','receivings','sales','giftcards','employees','cashups','expenses','expenses_categories','messages','attributes','config','taxes'];
 const key='pos-nav-6-'+<?= (int)$r6who ?>;
 function address(raw){
  try{
   const u=new URL(raw,location.origin);
   if(u.origin!==location.origin||!u.pathname.startsWith(scope))return null;
   const [m,sub]=u.pathname.slice(scope.length).split('/');
   if(!safe.includes(m))return null;
   if(m==='home'&&sub==='desk')return scope+'home/desk'+(/^#[a-z]+$/.test(u.hash)?u.hash:'');
   if(m==='home'&&sub==='journal'){let a=u.searchParams.get('area');return scope+'home/journal'+(['buys','sales','order','moves','prices'].includes(a)?'?area='+a:'')}
   if(m==='account_ledger'&&['employee','customer','supplier'].includes(u.searchParams.get('type')))return scope+m+'?type='+u.searchParams.get('type');
   if(m==='sales'&&sub==='manage')return scope+'sales/manage';
   return scope+m;
  }catch{return null}
 }
 let stack=[];const initialReturn=new URL(location.href).searchParams.has('deskReturn');
 const read=()=>{try{let x=JSON.parse(sessionStorage.getItem(key)||'[]');return Array.isArray(x)?x.map(address).filter(Boolean).slice(-18):[]}catch{return []}};
 function save(){try{sessionStorage.setItem(key,JSON.stringify(stack.slice(-18)))}catch{}}
 function sync(){
   const now=address(location.href);if(!now)return;
   if(now===root.pathname){stack=[now]}
   else if(stack.at(-1)!==now){if(stack.at(-2)===now)stack.pop();else stack.push(now)}
   save();
   if(!back)return;
   const path=location.pathname.slice(scope.length).split('/'),m=path[0],sub=path[1];
   const isDetail=sub&&safe.includes(m)&&!(m==='home'&&['journal','desk'].includes(sub))&&!(m==='sales'&&sub==='manage');
   let dest=stack.at(-2)||root.pathname;
   if(isDetail)dest=scope+m;
   if(m==='account_ledger'&&new URLSearchParams(location.search).has('person_id'))dest=now;
   if(initialReturn&&['sales','receivings'].includes(m)){
    const area=m==='sales'?'sales':'buys';dest=scope+'home/journal?area='+area+'&resume=1';
   }else if(dest.startsWith(scope+'home/journal?area='))dest+='&resume=1';
   back.href=dest;back.dataset.label=dest;
 }
 stack=read();sync();
 addEventListener('pageshow',()=>{stack=read();sync()});
 addEventListener('hashchange',()=>{if(location.pathname.endsWith('/home/desk')){if(stack.at(-1)?.startsWith(scope+'home/desk'))stack.pop();sync()}});
 if(back)back.addEventListener('click',e=>{
   if(window.shopBack?.()){e.preventDefault();return}
   if(!e.ctrlKey&&!e.metaKey&&stack.length>1&&stack.at(-2)===back.dataset.label){stack.pop();save()}
 });
 document.getElementById('logout_form')?.addEventListener('submit',()=>{try{sessionStorage.removeItem(key);sessionStorage.removeItem('pos-records-6-'+<?= (int)$r6who ?>)}catch{}});
})();
</script>


<script>
jQuery(document).on('shown.bs.modal', '.modal', function () {
    const $modal = jQuery(this);
    const $footer = $modal.find('.modal-footer').first();
    if (!$footer.length || $footer.find('.pos-modal-back').length) return;
    const $dismiss = $footer.find('[data-dismiss="modal"],.btn-close').first();
    if ($dismiss.length) {
        $dismiss.addClass('pos-modal-back').text('رجوع');
    } else {
        jQuery('<button type="button" class="btn btn-default pos-modal-back" data-dismiss="modal">رجوع</button>').appendTo($footer);
    }
});
</script>
<div class="container">
            <div class="row">
