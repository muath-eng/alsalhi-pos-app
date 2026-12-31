<?php
/**
 * @var array $allowed_modules
 */
?>

<?= view('partial/header') ?>
<?php
use App\Libraries\StoreOps as Hub;
use App\Libraries\MarketBook as Book;
$who=(int)session('person_id');
$manager=model(\App\Models\Employee::class)->isAdmin($who);
?>
<div dir="rtl" id="ops-overview">
<style>
#ops-overview{font:15px/1.65 Tahoma,Arial;color:#173349;text-align:right;margin:12px auto 18px}
#ops-overview .oh{background:#143849;border-radius:14px;color:#fff;padding:16px 22px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
#ops-overview .oh a{background:#d2f7e8;color:#0a5044;padding:9px 16px;border-radius:8px;font-weight:bold;display:inline-block}
#ops-overview .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:10px;margin-top:10px}
#ops-overview .cards a{color:#315063;border:1px solid #dce7eb;padding:12px 15px;border-radius:10px;text-decoration:none;background:#fff}
#ops-overview .cards a:hover{border-color:#008270}
#ops-overview strong{font-size:19px;display:block}
#ops-overview small{color:#588075}
</style>
<div class="oh"><div><strong><?= $manager?'ملخص المتجر':'وردية العمل' ?></strong><?= date('Y-m-d') ?> · <?= Hub::shift($who)?'الوردية مفتوحة':'لا توجد وردية مفتوحة' ?></div><a id="desk-link" href="<?= site_url('home/desk') ?>">مركز الإدارة والورديات ←</a></div>
<?php if($manager):
$today=date('Y-m-d');$y=date('Y-m-d',strtotime('-1 day'));
$now=Book::report($today,$today);$last=Book::report($y,$y);
$prev=Book::previousCash($today);
$stock=Hub::one('SELECT SUM(t.qty*i.cost_price) worth,SUM(t.qty<=i.reorder_level) low_qty FROM @pitems i JOIN (SELECT item_id,SUM(quantity) qty FROM @pitem_quantities GROUP BY item_id) t ON t.item_id=i.item_id WHERE i.deleted=0 AND i.stock_type=0');
$debt=$vendor=0;
foreach($now['debts'] as $r){if($r['party_type']==='customer')$debt+=max(0,$r['balance']);if($r['party_type']==='supplier')$vendor+=max(0,-$r['balance']);}
?>
<div class="cards">
<?php foreach([
['صافي المبيعات',$now['sold']['revenue'],$last['sold']['revenue'],'plans'],
['الربح التقديري',$now['profit'],$last['profit'],'plans'],
['المشتريات',$now['purchase'],$last['purchase'],'plans'],
['المصروفات',$now['spend'],$last['spend'],'cash'],
['الصندوق المتوقع',bcadd($prev['previous'],$now['net'],2),null,'cash'],
['ذمم العملاء',$debt,null,'accounts'],['مستحقات الموردين',$vendor,null,'accounts'],
['المخزون بالتكلفة',$stock['worth']??0,null,'lots'],['أصناف عند حد الطلب',(int)$stock['low_qty'],null,'plans']
] as [$title,$value,$prior,$tab]): ?>
<a href="<?= site_url('home/desk').'#'.$tab ?>"><?= $title ?><strong><?= $title==='أصناف عند حد الطلب'?$value:esc(to_currency((string)$value)) ?></strong><?php if($prior!==null): ?><small>أمس <?= esc(to_currency((string)$prior)) ?></small><?php endif ?></a>
<?php endforeach ?></div>
<?php endif ?></div>

<?= view('market/expiry',['front'=>true]) ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>



<?php
// The backup can replace public/images. The application font lives outside that folder.
$deskIcons = [
    'account_ledger'=>'book', 'attributes'=>'tags', 'cashups'=>'lock', 'config'=>'wrench',
    'customers'=>'user', 'employees'=>'briefcase', 'expenses'=>'list-alt',
    'expenses_categories'=>'folder-open', 'giftcards'=>'gift', 'home'=>'home',
    'items'=>'barcode', 'item_kits'=>'th-large', 'messages'=>'envelope', 'office'=>'cog',
    'receivings'=>'import', 'reports'=>'stats', 'sales'=>'shopping-cart',
    'suppliers'=>'transfer', 'taxes'=>'usd', 'migrate'=>'save',
];
?>
<style>
#home_module_list.desk13{display:grid;grid-template-columns:repeat(auto-fit,minmax(116px,1fr));gap:10px;direction:rtl;padding:14px 0 18px;clear:both}
#home_module_list.desk13 .module_item{display:block;min-width:0;height:auto;margin:0;float:none}
#home_module_list.desk13 .module_item a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;height:100%;min-height:111px;padding:12px 6px;color:#16394a;font:600 14px/1.5 Tahoma,Arial,sans-serif;border:1px solid #d7e3e5;border-radius:12px;background:white;text-decoration:none;overflow-wrap:anywhere}
#home_module_list.desk13 .module_item a:hover,#home_module_list.desk13 .module_item a:focus{background:#f3fbfa;border-color:#0c8175;box-shadow:0 2px 8px #113a4214}
#home_module_list.desk13 .desk13-icon{height:49px;width:49px;display:grid;place-items:center;background:#e4f5f0;color:#006d60;border-radius:14px;font-size:25px}
#home_module_list.desk13 .desk13-icon .glyphicon{top:0}
#home_module_list.desk13 .module_item:nth-child(3n+2) .desk13-icon{color:#24588b;background:#eaf2fc}
#home_module_list.desk13 .module_item:nth-child(3n) .desk13-icon{color:#885307;background:#fcf2dd}
#desk13-check{direction:rtl;text-align:right;font:14px/1.75 Tahoma,Arial;color:#173349;margin:4px 0 18px}
#desk13-check .d13-panel{border:1px solid #cadcdf;border-radius:12px;background:white;padding:16px;margin-bottom:10px}
#desk13-check .d13-numbers{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}
#desk13-check .d13-numbers>span{padding:8px 13px;border-radius:8px;background:#e4f5f0;color:#004e47}
#desk13-check .d13-line{display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:9px 0;border-top:1px solid #dae4e6}
#desk13-check .d13-warning{color:#89420c;background:#fff3e0;padding:7px 10px;border-radius:6px}
#desk13-check .d13-buttons{display:flex;flex-wrap:wrap;gap:8px}
#desk13-check a{font-size:14px;white-space:normal}
@media(max-width:420px){#home_module_list.desk13{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media print{#desk13-check{display:none}}
</style>
<div id="home_module_list" class="desk13">
    <?php foreach($allowed_modules as $module):
        $key=(string)$module->module_id; ?>
        <div class="module_item" title="<?= esc(lang('Module.'.$key.'_desc'),'attr') ?>">
            <a href="<?= esc(base_url($key),'attr') ?>">
                <span class="desk13-icon" aria-hidden="true"><span class="glyphicon glyphicon-<?= $deskIcons[$key]??'th' ?>"></span></span>
                <span><?= esc(lang('Module.'.$key)) ?></span>
            </a>
        </div>
    <?php endforeach ?>
</div>
<?php if($manager && in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'], true)): ?>
<div id="desk13-check">
<?php if(request()->getGet('store_check')!=='1'): ?>
    <a class="btn btn-default" href="<?= esc(site_url('home').'?store_check=1#desk13-check','attr') ?>"><span class="glyphicon glyphicon-check" aria-hidden="true"></span> فحص بيانات الجهاز وصلاحيات الكاشير</a>
<?php else: ?>
    <section class="d13-panel" aria-label="فحص بيانات الجهاز">
        <strong>بيانات المتجر المفتوح الآن</strong>
        <?php
        try {
            $stats=Hub::one("SELECT DATABASE() AS current_db,
                (SELECT COUNT(*) FROM @pitems WHERE deleted=0) AS active_items,
                (SELECT COUNT(*) FROM @psales) AS sales_rows,
                (SELECT COUNT(*) FROM @preceivings) AS purchase_rows");
            $staff=Hub::all("SELECT e.person_id, e.username,
                MAX(CASE WHEN g.permission_id='home' THEN 1 ELSE 0 END) AS homepage,
                MAX(CASE WHEN g.permission_id='sales' THEN 1 ELSE 0 END) AS sales_access,
                MAX(CASE WHEN p.module_id='sales' AND l.location_id IS NOT NULL THEN 1 ELSE 0 END) AS stock_access
                FROM @pemployees e
                LEFT JOIN @pgrants g ON e.person_id=g.person_id
                LEFT JOIN @ppermissions p ON p.permission_id=g.permission_id
                LEFT JOIN @pstock_locations l ON l.location_id=p.location_id AND l.deleted=0
                WHERE e.deleted=0 GROUP BY e.person_id,e.username ORDER BY e.person_id");
            if(!isset($stats['current_db'],$stats['active_items'],$stats['sales_rows'],$stats['purchase_rows']))throw new \RuntimeException('store summary');
            $source=preg_match('/^ospos_[0-9]+$/D',$stats['current_db'])?'قاعدة أنشأتها الاستعادة':($stats['current_db']==='ospos'?'قاعدة التثبيت الأصلية':'قاعدة أخرى');
            $canEdit=model(\App\Models\Employee::class)->has_grant('employees',$who);
            $canConfig=model(\App\Models\Employee::class)->has_grant('config',$who);
            $reportReady=true;
        } catch(\Throwable $e) {
            $reportReady=false;
            log_message('error','Store status unavailable: '.get_class($e));
        }
        ?>
        <?php if(!$reportReady): ?>
            <p class="d13-warning">تعذّرت قراءة ملخص المتجر. لا تكرر الاستعادة قبل التحقق من الاتصال بقاعدة البيانات.</p>
        <?php else: ?>
            <div>المصدر الحالي · <?= $source ?></div>
            <div class="d13-numbers">
                <span>حسابات نشطة <b><?= count($staff) ?></b></span>
                <span>أصناف نشطة <b><?= (int)$stats['active_items'] ?></b></span>
                <span>سجلات بيع <b><?= (int)$stats['sales_rows'] ?></b></span>
                <span>سجلات شراء <b><?= (int)$stats['purchase_rows'] ?></b></span>
            </div>
            <p>الأعداد تشمل جميع سجلات البيع والشراء، بما فيها المرتجعات. قارنها بالجهاز الأول عند وقت النسخ.</p>
            <strong>أسماء الدخول للحسابات النشطة</strong>
            <?php foreach($staff as $emp):
                $missing=[];
                if(!(int)$emp['homepage'])$missing[]='الرئيسية';
                if(!(int)$emp['sales_access'])$missing[]='المبيعات';
                if(!(int)$emp['stock_access'])$missing[]='مخزن البيع';
            ?>
                <div class="d13-line">
                    <bdi><?= esc($emp['username']) ?></bdi>
                    <?php if($missing): ?><span class="d13-warning">صلاحيات الكاشير الناقصة · <?= implode('، ',$missing) ?></span>
                    <?php else: ?><span>صلاحيات الرئيسية والمبيعات ومخزن البيع متاحة</span><?php endif ?>
                </div>
            <?php endforeach ?>
            <p>إذا غاب اسم الدخول أو اختلفت الأعداد، راجع النسخة المختارة قبل تغيير أي حساب. إذا ظهر الاسم، استخدمه كما هو مع كلمة مرور وقت النسخ. صلاحيات الكاشير تؤثر في الوصول إلى الشاشات بعد تسجيل الدخول.</p>
            <div class="d13-buttons">
            <?php if($canEdit): ?><a class="btn btn-primary" href="<?= site_url('employees') ?>">إدارة الموظفين</a><?php endif ?>
            <?php if($canConfig): ?><a class="btn btn-default" href="<?= site_url('config') ?>">إعدادات الشركة</a><?php endif ?>
            </div>
        <?php endif ?>
    </section>
    <a class="btn btn-default" href="<?= site_url('home') ?>">إغلاق الفحص</a>
<?php endif ?>
</div>
<?php endif ?>

<?= view('partial/footer') ?>
