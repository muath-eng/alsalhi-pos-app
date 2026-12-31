<?php
// Run directly with PHP CLI, BCMath, mbstring and pdo_sqlite. No POS bootstrap or live database.
if (PHP_SAPI !== 'cli' && !defined('COST_TEST_WASM')) exit;
use App\Libraries\PurchaseCosts as Costs;
use App\Libraries\Receiving_lib;
use App\Libraries\StoreOps;
const PERCENT = 1;
foreach (['Receiving_lib','RegisterGuard','StoreOps','PurchaseCosts'] as $class) {
    require (defined('COST_TEST_WASM') ? '/' : dirname(__DIR__).'/app/Libraries/').$class.'.php';
}
function check(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException($name);
    echo "OK $name\n";
}
$lib = (new ReflectionClass(Receiving_lib::class))->newInstanceWithoutConstructor();
$cart = [];
foreach ([50000,30000,20000] as $k=>$price) {
    $cart[$k+1]=['name'=>'test','item_id'=>$k+1,'line'=>$k+1,'price'=>$price,'quantity'=>1,
        'receiving_quantity'=>1,'discount'=>0,'discount_type'=>PERCENT];
}
$input = ['transport'=>'٤٠٠٠','loading'=>'500','unloading'=>'250','other'=>'250'];
$plan = Costs::calculate($cart,$input,$lib);
check($plan['grand']==='105000.00' && array_column($plan['rows'],'fee')===['2500.00','1500.00','1000.00'],'net value');
check(Costs::calculate($cart,[],$lib)===[],'no costs');
$pack = $cart;
$pack[1]['receiving_quantity']=12;
$pack[2]['quantity']=0.25;
$pack[3]['discount']=10;
$q = Costs::calculate($pack,['method'=>'quantity','transport'=>'1325'],$lib);
check(array_column($q['rows'],'fee')===['1200.00','25.00','100.00'] && $q['rows'][3]['net']==='18000.00','packs, fractional quantity and percent discount');
$fixed=$cart;
$fixed[1]['discount_type']=0;
$fixed[1]['discount']=10000;
check(Costs::calculate($fixed,['transport'=>'900'],$lib)['rows'][1]['fee']==='400.00','fixed discount net allocation');
$w=Costs::calculate($cart,['method'=>'weight','kg'=>[1=>'٠٫٢٥','0.5','1.25'],'transport'=>'100'],$lib);
check(array_column($w['rows'],'fee')===['12.50','25.00','62.50'],'weight');
$m=Costs::calculate($cart,['method'=>'manual','amount'=>[1=>'20','0','80'],'transport'=>'100'],$lib);
check(array_column($m['rows'],'fee')===['20.00','0.00','80.00'],'manual');
$t=Costs::calculate($cart,['method'=>'quantity','transport'=>'0.02'],$lib);
check(array_column($t['rows'],'fee')===['0.01','0.01','0.00'],'cent tie');
foreach ([['method'=>'weight'],['method'=>'manual','amount'=>[1=>'3']],['transport'=>'-1'],['transport'=>'1.234'],['method'=>'bad']] as $i=>$bad) {
    try { Costs::calculate($cart,$bad+['transport'=>'1'],$lib); throw new RuntimeException('accepted invalid'); }
    catch (DomainException $e) { check(true,'rejected '.$i); }
}
for ($n=1;$n<=200;$n++) {
    $f=bcdiv((string)($n*79),'100',2);
    $pack[2]['quantity']=$n/1000;
    $p=Costs::calculate($pack,['transport'=>$f],$lib);
    $sum='0';
    foreach ($p['rows'] as $row) $sum=bcadd($sum,$row['fee'],2);
    if ($sum!==$f) throw new RuntimeException('rounding');
}
check(true,'200 exact reconciliations');
class MemoryLedger {
    public PDO $db;
    function __construct() { $this->db=new PDO('sqlite::memory:'); }
    function transBegin(){return $this->db->beginTransaction();}
    function transCommit(){return $this->db->commit();}
    function transStatus(){return true;}
    function transRollback(){return $this->db->rollBack();}
    function affectedRows(){return (int)$this->db->query('SELECT changes()')->fetchColumn();}
    function getPrefix(){ return ''; }
    function query($sql,$args) {
        $sql=str_replace('INSERT IGNORE','INSERT OR IGNORE',$sql);
        $stmt=$this->db->prepare(str_replace(' FOR UPDATE','',$sql));
        $stmt->execute($args);
        return new class($stmt) {
            function __construct(private PDOStatement $stmt){}
            function getResultArray(){return $this->stmt->fetchAll(PDO::FETCH_ASSOC);}
        };
    }
}
function model($class){return new class {function isAdmin($id){return $id===1;}};}
function db_connect(){static $m;return $m??=new MemoryLedger();}
$db=db_connect()->db;
$db->exec("CREATE TABLE ops_once(nonce TEXT PRIMARY KEY);
CREATE TABLE ops_rules(rule_name,setting);
INSERT INTO ops_rules VALUES ('shift',0);
CREATE TABLE pro_acl(employee,action_name,allowed);
CREATE TABLE receivings(receiving_id INTEGER PRIMARY KEY);
INSERT INTO receivings VALUES (10),(11);
CREATE TABLE items(item_id INTEGER,cost_price TEXT);
CREATE TABLE item_quantities(item_id INTEGER,location_id,quantity);
CREATE TABLE stock_locations(location_id,deleted);
CREATE TABLE ops_journal(posted,actor,origin,ref_id INTEGER,dr,cr,amount,memo);
CREATE TABLE ops_events(actor,moment,kind,ref_id INTEGER,detail,cash,shift_id);
CREATE TABLE ops_shifts(active INTEGER,id);
INSERT INTO items VALUES (1,'1000'),(2,'0'),(3,'0'),(4,'123');
INSERT INTO stock_locations VALUES (1,0),(2,0);
INSERT INTO item_quantities VALUES (1,1,1),(1,2,1),(2,1,1),(3,1,1);
INSERT INTO ops_journal (ref_id,amount) VALUES (99,'200');");
$db->beginTransaction();
Costs::post(10,1,$cart,$plan,true);
check($db->query('SELECT cost_price FROM items WHERE item_id=1')->fetchColumn()==='26750.00','weighted stock across locations');
check($db->query("SELECT SUM(amount) FROM ops_journal WHERE dr='104' AND cr='206'")->fetchColumn()==5000,'inventory vs transport liability');
check(Costs::recorded(10)['fee']==5000 && $db->query('SELECT SUM(cash) FROM ops_events')->fetchColumn()==0,'no cash on purchase');
check($db->query('SELECT amount FROM ops_journal WHERE ref_id=99')->fetchColumn()==='200' && $db->query('SELECT cost_price FROM items WHERE item_id=4')->fetchColumn()==='123','historical entry and unrelated item unchanged');
$db->rollBack();
check(!Costs::recorded(10) && $db->query('SELECT count(*) FROM ops_journal')->fetchColumn()==1 && $db->query('SELECT cost_price FROM items WHERE item_id=1')->fetchColumn()==='1000','rollback');
$cart[2]['item_id']=1;
Costs::post(11,1,$cart,$plan,false);
check($db->query('SELECT cost_price FROM items WHERE item_id=1')->fetchColumn()==='42000.00','multiple lines same sku, last shipment cost');
function rejected($actor,$amt,$key,$case){
    try {Costs::pay($actor,11,$amt,'سائق',str_repeat($key,32));throw new RuntimeException('accepted '.$case);}
    catch (DomainException $e){check(true,$case);}
}
rejected(2,'100','a','lack of permission');
$db->exec("UPDATE ops_rules SET setting=1");
rejected(1,'100','a','closed shift');
$db->exec("INSERT INTO ops_shifts VALUES (1,1)");
Costs::pay(1,11,'٢٠٠٠','سائق',str_repeat('a',32));
check(Costs::balances()[0]['paid']==2000,'partial voucher');
rejected(1,'2000','a','duplicate voucher');
rejected(1,'3000.01','b','overpayment');
rejected(1,'0','b','zero');
Costs::pay(1,11,'3000','سائق',str_repeat('b',32));
rejected(1,'1','c','already paid');
check($db->query("SELECT sum(amount) FROM ops_journal WHERE dr='206' AND cr='101'")->fetchColumn()==5000,'settled transport liability');
check($db->query("SELECT sum(cash) FROM ops_events")->fetchColumn()==-5000,'cash deducted only on voucher');
check($db->query("SELECT count(*) FROM ops_journal WHERE dr='201' OR cr='201' OR dr='502'")->fetchColumn()==0,'no supplier or second expense posting');
check($db->query("SELECT count(*) FROM ops_once")->fetchColumn()==2,'only successful vouchers committed');
