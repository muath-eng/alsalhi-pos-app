<?php
namespace App\Libraries;

use App\Libraries\StoreOps as O;
use App\Models\Employee;
use App\Models\Stock_location;
use DomainException;

/** Read-only document and stock queries. Never rehydrate a register cart. */
final class ShopJournal
{
    private array $params=[];
    private array $locations=[];
    private string $area,$ids,$allIds;
    private int $offset=0,$limit=30;
    private bool $download=false;
    private const AREAS=['buys'=>'المشتريات','sales'=>'المبيعات','moves'=>'حركة الأصناف','order'=>'قائمة الشراء','prices'=>'أسعار الموردين'];
    public function __construct(private int $actor){}
    public static function rights(int $actor):array
    {
        if($actor<=0)return [];
        $e=model(Employee::class);
        $admin=$actor===1;
        $b=$admin||($e->has_module_grant('receivings',$actor)&&$e->has_grant('reports_receivings',$actor));
        $s=$admin||($e->has_module_grant('sales',$actor)&&$e->has_grant('reports_sales',$actor));
        $m=$admin||($e->has_module_grant('items',$actor)&&$e->has_grant('reports_inventory',$actor));
        return array_intersect_key(self::AREAS,array_filter(['buys'=>$b,'sales'=>$s,'moves'=>$m,'order'=>$m&&$s&&$b,'prices'=>$b]));
    }
    private static function guard($ok,string $why='غير مسموح بعرض هذا السجل.'):void{
        if(!$ok)throw new DomainException($why);
    }
    private function allowed(string $section):array{
        $module=match($section){'sales'=>'sales','moves'=>'items',default=>'receivings'};
        if($this->actor===1)return array_column(O::all('SELECT location_id,location_name FROM @pstock_locations WHERE deleted=0 ORDER BY location_id'),'location_name','location_id');
        $model=model(Stock_location::class);
        $choices=$model->get_allowed_locations($module);
        if($section==='order')$choices=array_intersect_key($choices,$model->get_allowed_locations('items'),$model->get_allowed_locations('sales'));
        return $choices;
    }
    private function string(string $key,int $len=100):string{
        $value=$this->params[$key]??'';
        self::guard(is_scalar($value)&&mb_strlen((string)$value)<=$len,'راجع طول النص المدخل.');
        return trim((string)$value);
    }
    private function integer(string $key):int{
        $v=$this->string($key,12);
        self::guard($v===''||ctype_digit($v),'قيمة رقمية غير صالحة.');
        return (int)$v;
    }
    private static function pattern(string $q):string{
        return '%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    }
    private static function idList(array $keys):string{return implode(',',array_map('intval',$keys));}
    private function interval(string $col,array &$w,array &$args):void{
        $from=$this->string('from',10);$to=$this->string('to',10);
        foreach([$from,$to] as $day)if($day!==''){
            self::guard(preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D',$day,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]),'راجع التاريخ المدخل.');
        }
        self::guard(!$from||!$to||$from<=$to,'تاريخ البداية يجب أن يسبق تاريخ النهاية أو يساويه.');
        if($from){$w[]="$col >= ?";$args[]=$from.' 00:00:00';}
        if($to){$w[]="$col < ?";$args[]=date('Y-m-d',strtotime($to.' +1 day')).' 00:00:00';}
    }
    private static function itemTest(string $i,string $q,array &$args):string{
        $like=self::pattern($q);
        array_push($args,$like,$like,ctype_digit($q)?(int)$q:-1,$q);
        return "($i.name LIKE ? ESCAPE '!' OR $i.item_number LIKE ? ESCAPE '!' OR $i.item_id=? OR EXISTS(SELECT 1 FROM @pitem_barcodes ib WHERE ib.item_id=$i.item_id AND ib.barcode=?))";
    }
    private function page(string $sql,array $args):array{
        $limit=$this->limit+1;
        $rows=O::all("$sql LIMIT $limit OFFSET ".$this->offset,$args);
        $more=count($rows)>$this->limit;
        self::guard(!$this->download||!$more,'عدد النتائج أكبر من ٥٠٠٠. حدّد فترة أقصر أو ضيّق البحث قبل التصدير.');
        if($more)array_pop($rows);
        return ['rows'=>$rows,'more'=>$more,'offset'=>$this->offset,'limit'=>$this->limit];
    }
    public function read(array $params):array{
        $this->params=$params;
        $this->area=$this->string('area');
        $rights=self::rights($this->actor);
        self::guard(isset($rights[$this->area]));
        $this->locations=$this->allowed($this->area);
        self::guard(count($this->locations)>0,'لا يوجد مخزن متاح لهذا الحساب.');
        $this->allIds=self::idList(array_keys($this->locations));
        $loc=$this->integer('loc');
        self::guard(!$loc||isset($this->locations[$loc]),'لا تملك صلاحية هذا المخزن.');
        $this->ids=$loc?(string)$loc:$this->allIds;
        $this->download=$this->string('export')==='1';
        $this->limit=$this->download?5000:30;
        $this->offset=$this->download?0:min(5000000,$this->integer('offset'));
        $id=$this->integer('id');
        $result=match($this->area){
            'buys','sales'=>$this->invoices($this->area==='buys',$id),
            'moves'=>$this->moves(),
            'order'=>$this->orders(),
            'prices'=>$this->costs()
        };
        return $result+['locations'=>$this->locations,'today'=>date('Y-m-d')];
    }
    private static function baseQty(string $a):string{return "($a.quantity_purchased*COALESCE(NULLIF($a.receiving_quantity,0),1))";}
    private static function purchaseValue(string $a):string{
        $qty=self::baseQty($a);$gross="($qty*$a.item_unit_price)";
        return "ROUND($gross-CASE WHEN $a.discount_type=".PERCENT." THEN $gross*$a.discount/100.0 WHEN $qty<0 THEN -$a.discount ELSE $a.discount END,2)";
    }
    private static function saleValue(string $a):string{
        $raw="($a.item_unit_price*$a.quantity_purchased)";
        return "($raw-CASE WHEN $a.discount_type=".PERCENT." THEN ROUND($raw*$a.discount/100.0,2) ELSE $a.discount*$a.quantity_purchased END)";
    }
    private function invoices(bool $buy,int $id):array{
        $src=$buy?'@preceivings':'@psales';
        $sub=$src.'_items';$key=$buy?'receiving_id':'sale_id';$stamp=$buy?'receiving_time':'sale_time';
        $partyId=$buy?'supplier_id':'customer_id';$ref=$buy?'h.reference':'h.invoice_number';
        $contact=$buy?"NULLIF(v.company_name,''),":'';
        $fallback=$buy?'بدون مورد':'بيع مباشر';
        $party="COALESCE($contact NULLIF(TRIM(CONCAT_WS(' ',p.first_name,p.last_name)),''),'$fallback')";
        $joins=$buy?' LEFT JOIN @psuppliers v ON v.person_id=h.supplier_id ':'';
        $w=[$buy?'h.payment_type IS NOT NULL':'h.sale_status='.(int)COMPLETED,
            "EXISTS(SELECT 1 FROM $sub z WHERE z.$key=h.$key AND z.item_location IN ($this->ids))",
            "NOT EXISTS(SELECT 1 FROM $sub z WHERE z.$key=h.$key AND (z.item_location IS NULL OR z.item_location NOT IN ($this->allIds)))"];
        $args=[];
        if($id){
            $w[]="h.$key=?";$args[]=$id;
        }else{
            $this->interval("h.$stamp",$w,$args);
            $q=O::digits($this->string('q'));
            $product=$this->integer('item');
            if($product){$w[]="EXISTS(SELECT 1 FROM $sub j WHERE j.$key=h.$key AND j.item_id=?)";$args[]=$product;}
            if(preg_match('/^(?:RECV|POS|#)\s*([0-9]+)$/iD',$q,$match)){
                $w[]="h.$key=?";$args[]=(int)$match[1];
            }elseif($q!==''){
                $like=self::pattern($q);
                $number=preg_replace('/^(?:RECV|POS|#)\s*/i','',$q);
                array_push($args,ctype_digit($number)?(int)$number:-1,$like,$like,$like);
                $test=self::itemTest('i',$q,$args);
                $w[]="(h.$key=? OR $ref LIKE ? ESCAPE '!' OR $party LIKE ? ESCAPE '!' OR CONCAT_WS(' ',e.first_name,e.last_name) LIKE ? ESCAPE '!' OR EXISTS(SELECT 1 FROM $sub t JOIN @pitems i ON i.item_id=t.item_id WHERE t.$key=h.$key AND $test))";
            }
        }
        $where=implode(' AND ',$w);
        $v=$buy?self::purchaseValue('l'):self::saleValue('l');
        $calculated="(SELECT ROUND(SUM($v),2) FROM $sub l WHERE l.$key=h.$key)";
        if(!$buy){
            if(empty(config(\Config\OSPOS::class)->settings['tax_included']))$calculated.="+COALESCE((SELECT SUM(tx.item_tax_amount) FROM @psales_items_taxes tx WHERE tx.sale_id=h.sale_id),0)";
            $calculated.="+COALESCE((SELECT SUM(adj.payment_amount) FROM @psales_payments adj WHERE adj.sale_id=h.sale_id AND adj.cash_adjustment=1),0)";
        }
        $origin=$buy?'receiving':'sale';
        $polarity=$buy?'credit':'debit';
        $amount="COALESCE((SELECT SUM(CASE WHEN a.entry_type='$polarity' THEN a.amount ELSE -a.amount END) FROM @paccount_ledger a WHERE a.source_type='$origin' AND a.source_id=h.$key AND a.source_key=CONCAT('$origin:',h.$key,':invoice')),ROUND($calculated,2))";
        $dueNames="'Due','آجل','الدين','مستحق','على الحساب',?";
        if($buy){
            $paid="CASE WHEN h.payment_type IN ($dueNames) THEN 0 ELSE ABS(COALESCE(h.amount_tendered,0)) END";
            $methods='h.payment_type';
        }else{
            $paid="ABS(COALESCE((SELECT SUM(t.payment_amount-COALESCE(t.cash_refund,0)) FROM @psales_payments t WHERE t.sale_id=h.sale_id AND t.payment_type NOT IN ($dueNames)),0))";
            $methods="(SELECT GROUP_CONCAT(DISTINCT t.payment_type) FROM @psales_payments t WHERE t.sale_id=h.sale_id)";
        }
        array_unshift($args,lang('Sales.due'));
        $sql="SELECT h.$key AS id,h.$stamp AS stamp,$party AS party,$ref AS reference,
            CONCAT_WS(' ',e.first_name,e.last_name) AS clerk,$amount AS net,$paid AS paid,$methods AS method,
            (SELECT COUNT(*) FROM $sub l WHERE l.$key=h.$key) AS line_count
            FROM $src h LEFT JOIN @ppeople p ON p.person_id=h.$partyId $joins LEFT JOIN @ppeople e ON e.person_id=h.employee_id WHERE $where";
        if($id){
            $row=O::one($sql,$args);
            self::guard($row,'لا توجد فاتورة مطابقة في المخازن المتاحة.');
            return $this->detail($buy,$row);
        }
        $where=match($this->string('kind')){
            'return'=>'net<0','invoice'=>'net>=0','paid'=>'net>0 AND paid>=net-0.004',
            'partial'=>'net>0 AND paid>0 AND paid<net-0.004','due'=>'net>0 AND paid=0',
            'open'=>'net>0 AND paid<net-0.004',default=>'1=1'};
        $view="FROM ($sql) AS docs WHERE $where";
        $sort=match($this->string('sort')){'asc'=>'stamp ASC,id ASC','amount'=>'ABS(net) DESC,id DESC',default=>'stamp DESC,id DESC'};
        $result=$this->page("SELECT * $view ORDER BY $sort",$args);
        if(!$this->download){
            $result['summary']=O::one("SELECT COUNT(*) AS cnt,COALESCE(SUM(CASE WHEN net>0 THEN net ELSE 0 END),0) AS gross,
                COALESCE(SUM(CASE WHEN net<0 THEN -net ELSE 0 END),0) AS refunds,COALESCE(SUM(net),0) AS net $view",$args);
        }
        return $result;
    }

    private function detail(bool $buy,array $row):array{
        $id=(int)$row['id'];$key=$buy?'receiving_id':'sale_id';
        $table=$buy?'@preceivings_items':'@psales_items';
        $qty=$buy?self::baseQty('l'):'l.quantity_purchased';
        $amount=$buy?self::purchaseValue('l'):self::saleValue('l');
        $tax=$buy?'0':"COALESCE((SELECT SUM(tx.item_tax_amount) FROM @psales_items_taxes tx WHERE tx.sale_id=l.sale_id AND tx.item_id=l.item_id AND tx.line=l.line),0)";
        $weight=$buy?'EXISTS(SELECT 1 FROM @pbuy_units wu WHERE wu.receiving_id=l.receiving_id AND wu.line_no=l.line AND wu.item_id=l.item_id)':'(l.quantity_purchased<>ROUND(l.quantity_purchased,0) OR EXISTS(SELECT 1 FROM @pbuy_units wu WHERE wu.item_id=l.item_id))';
        $factor=$buy?"COALESCE(NULLIF(l.receiving_quantity,0),1)":'1';
        $lines=O::all("SELECT l.line,l.item_id,l.item_location AS loc,g.location_name AS place,COALESCE(i.name,l.description) AS name,
            i.item_number,l.serialnumber,l.quantity_purchased AS qty,$factor AS factor,$qty AS base_qty,
            $weight AS weighed,l.item_unit_price AS price,l.discount,l.discount_type,ROUND($amount,2) AS line_net,$tax AS tax
            FROM $table l LEFT JOIN @pitems i ON l.item_id=i.item_id LEFT JOIN @pstock_locations g ON g.location_id=l.item_location
            WHERE l.$key=? ORDER BY l.line,l.item_id",[$id]);
        $links=[];$returned=[];$right=$buy?'P':'S';
        $exists=O::one('SELECT 1 AS ok FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',[db_connect()->getPrefix().'ops_refund_lines']);
        if($exists){
            $data=O::all('SELECT source_id,source_line,product,loc,refund_id,qty,net FROM @pops_refund_lines WHERE kind=? AND (source_id=? OR refund_id=?)',[$right,$id,$id]);
            foreach($data as $r){
                $original=(int)$r['source_id']===$id;
                $other=(int)($original?$r['refund_id']:$r['source_id']);
                if(!isset($links[$other]))$links[$other]=['id'=>$other,'relation'=>$original?'مرتجع':'الفاتورة الأصلية','total'=>'0.00'];
                $links[$other]['total']=bcadd($links[$other]['total'],(string)$r['net'],2);
                if($original){
                    $k=$r['source_line'].':'.$r['product'].':'.$r['loc'];
                    $returned[$k]=bcadd($returned[$k]??'0',(string)$r['qty'],3);
                }
            }
        }
        $taxTotal='0';$gross='0';$net='0';$totalReturned='0';
        foreach($lines as &$l){
            $l['returned']=$returned[$l['line'].':'.$l['item_id'].':'.$l['loc']]??'0';
            $taxTotal=bcadd($taxTotal,(string)$l['tax'],6);
            $gross=bcadd($gross,bcmul((string)$l['base_qty'],(string)$l['price'],8),8);
            $net=bcadd($net,(string)$l['line_net'],6);
        }
        unset($l);
        foreach($links as $link)if($link['relation']==='مرتجع')$totalReturned=bcadd($totalReturned,$link['total'],2);
        $payments=$buy?[]:O::all('SELECT payment_type AS method,payment_amount AS amount,cash_refund AS change_out FROM @psales_payments WHERE sale_id=? ORDER BY payment_type',[$id]);
        $fx=$buy?O::one('SELECT code,rate,base_total,due_base FROM @pbuy_fx WHERE receiving_id=?',[$id]):[];
        $dups=[];
        if($buy&&$row['net']>=0&&trim((string)$row['reference'])!==''){
            $dups=O::all("SELECT h.receiving_id AS id FROM @preceivings h JOIN @preceivings orig ON orig.receiving_id=?
                WHERE h.receiving_id<>orig.receiving_id AND h.supplier_id=orig.supplier_id AND h.reference=orig.reference AND h.payment_type IS NOT NULL
                AND EXISTS(SELECT 1 FROM @preceivings_items x WHERE x.receiving_id=h.receiving_id AND x.quantity_purchased>0)
                AND NOT EXISTS(SELECT 1 FROM @preceivings_items x WHERE x.receiving_id=h.receiving_id AND x.item_location NOT IN ($this->allIds)) ORDER BY h.receiving_id DESC LIMIT 10",[$id]);
        }
        return ['doc'=>$row,'rows'=>$lines,'gross'=>$gross,'itemsNet'=>$net,'tax'=>$taxTotal,'payments'=>$payments,'fx'=>$fx,
            'links'=>array_values($links),'returned'=>$totalReturned,'duplicates'=>$dups,
            'canReturn'=>O::permit($this->actor,'refund')&&$row['net']>0&&bccomp((string)$row['net'],$totalReturned,2)>0];
    }
    private function moves():array{
        $args=[];$w=["t.trans_location IN ($this->ids)"];
        $this->interval('t.trans_date',$w,$args);
        $item=$this->integer('item');
        if($item){$w[]='t.trans_items=?';$args[]=$item;}
        $q=O::digits($this->string('q'));
        if($q!==''){
            $test=self::itemTest('i',$q,$args);
            $w[]="($test OR t.trans_comment LIKE ? ESCAPE '!' OR CONCAT_WS(' ',p.first_name,p.last_name) LIKE ? ESCAPE '!')";
            array_push($args,self::pattern($q),self::pattern($q));
        }
        $w[]=match($this->string('kind')){
            'in'=>'t.trans_inventory>0','out'=>'t.trans_inventory<0',
            'purchase'=>"t.trans_comment LIKE 'RECV %' AND t.trans_inventory>0",
            'sale'=>"t.trans_comment LIKE 'POS %' AND t.trans_inventory<0",
            'return'=>"((t.trans_comment LIKE 'POS %' AND t.trans_inventory>0) OR (t.trans_comment LIKE 'RECV %' AND t.trans_inventory<0))",
            'other'=>"(t.trans_comment NOT LIKE 'POS %' AND t.trans_comment NOT LIKE 'RECV %')",default=>'1=1'};
        $from=" FROM @pinventory t LEFT JOIN @pitems i ON i.item_id=t.trans_items
          LEFT JOIN @ppeople p ON p.person_id=t.trans_user LEFT JOIN @pstock_locations g ON g.location_id=t.trans_location
          WHERE ".implode(' AND ',$w);
        $r=$this->page("SELECT t.trans_id AS id,t.trans_date AS stamp,t.trans_items AS item_id,i.name,i.item_number,g.location_name AS place,
            t.trans_inventory AS delta,t.trans_comment AS memo,CONCAT_WS(' ',p.first_name,p.last_name) AS clerk $from ORDER BY t.trans_date DESC,t.trans_id DESC",$args);
        if(!$this->download){
            $r['summary']=O::one("SELECT COUNT(*) AS cnt,COUNT(DISTINCT t.trans_items) AS products,COUNT(DISTINCT t.trans_user) AS employees $from",$args);
            if($item){
                $r['item']=O::one("SELECT i.name,i.item_number,(SELECT SUM(q.quantity) FROM @pitem_quantities q WHERE q.item_id=i.item_id AND q.location_id IN ($this->ids)) AS stock FROM @pitems i WHERE i.item_id=?",[$item]);
                $r['summary']+=O::one("SELECT SUM(CASE WHEN t.trans_inventory>0 THEN t.trans_inventory ELSE 0 END) AS plus_qty,SUM(CASE WHEN t.trans_inventory<0 THEN -t.trans_inventory ELSE 0 END) AS minus_qty $from",$args);
            }
        }
        return $r;
    }
    private function costs():array{
        $args=[];$w=["l.item_location IN ($this->ids)",'l.quantity_purchased>0','h.payment_type IS NOT NULL'];
        $this->interval('h.receiving_time',$w,$args);
        $item=$this->integer('item');
        if($item){$w[]='l.item_id=?';$args[]=$item;}
        $q=O::digits($this->string('q'));
        if($q!==''){
            $test=self::itemTest('i',$q,$args);
            $w[]="($test OR s.company_name LIKE ? ESCAPE '!')";$args[]=self::pattern($q);
        }
        $where=implode(' AND ',$w);
        $qty=self::baseQty('l');$net=self::purchaseValue('l');
        $sql="SELECT h.receiving_id AS id,h.receiving_time AS stamp,i.name,i.item_id,i.item_number,
            COALESCE(NULLIF(s.company_name,''),'بدون مورد') AS party,g.location_name AS place,$qty AS qty,
            l.item_unit_price AS price,$net AS line_net,ROUND(1.0*$net/NULLIF($qty,0),6) AS cost,
            EXISTS(SELECT 1 FROM @pbuy_units wu WHERE wu.receiving_id=l.receiving_id AND wu.line_no=l.line AND wu.item_id=l.item_id) AS weighed
            FROM @preceivings_items l JOIN @preceivings h ON h.receiving_id=l.receiving_id JOIN @pitems i ON i.item_id=l.item_id
            LEFT JOIN @psuppliers s ON s.person_id=h.supplier_id LEFT JOIN @pstock_locations g ON g.location_id=l.item_location WHERE $where";
        $sort=match($this->string('sort')){'cheap'=>'cost ASC,stamp DESC,id DESC','expensive'=>'cost DESC,stamp DESC,id DESC',default=>'stamp DESC,id DESC'};
        $r=$this->page("SELECT * FROM ($sql) AS c ORDER BY $sort",$args);
        if(!$this->download){
            $r['summary']=O::one("SELECT COUNT(*) AS cnt,COUNT(DISTINCT item_id) AS products,MIN(cost) AS lowest,MAX(cost) AS highest,COUNT(DISTINCT party) AS suppliers FROM ($sql) AS c",$args);
            if($item)$r['item']=O::one("SELECT name,item_number FROM @pitems WHERE item_id=?",[$item]);
        }
        return $r;
    }

    private function orders():array{
        $days=$this->integer('days')?:14;
        $span=$this->integer('span')?:30;
        self::guard(in_array($days,[7,14,21,30,45,60],true)&&in_array($span,[7,30,60,90],true),'اختر فترة من القائمة.');
        $args=[date('Y-m-d',strtotime('-'.($span-1).' days')).' 00:00:00',date('Y-m-d',strtotime('+1 day')).' 00:00:00'];
        $w=['i.deleted=0','i.stock_type='.(int)HAS_STOCK];
        $q=O::digits($this->string('q'));
        if($q!==''){
            $test=self::itemTest('i',$q,$args);
            $w[]="($test OR v.company_name LIKE ? ESCAPE '!' OR i.category LIKE ? ESCAPE '!')";
            array_push($args,self::pattern($q),self::pattern($q));
        }
        $where=implode(' AND ',$w);
        $src="SELECT i.item_id,i.name,i.item_number,i.category,i.reorder_level AS minimum,i.cost_price,COALESCE(NULLIF(v.company_name,''),'غير محدّد') AS party,
          COALESCE(q.stock,0) AS stock,COALESCE(s.sold,0) AS sold,COALESCE(s.bought_count,0) AS sale_count,
          COALESCE(b.carton,0) AS carton,COALESCE(b.pack,0) AS pack,CASE WHEN w.item_id IS NULL THEN 0 ELSE 1 END AS weighed
          FROM @pitems i LEFT JOIN @psuppliers v ON v.person_id=i.supplier_id
          LEFT JOIN (SELECT item_id,SUM(quantity) AS stock FROM @pitem_quantities WHERE location_id IN ($this->ids) GROUP BY item_id) q ON q.item_id=i.item_id
          LEFT JOIN (SELECT l.item_id,SUM(l.quantity_purchased) AS sold,SUM(CASE WHEN l.quantity_purchased>0 THEN 1 ELSE 0 END) AS bought_count
            FROM @psales_items l JOIN @psales h ON h.sale_id=l.sale_id WHERE h.sale_status=".(int)COMPLETED." AND h.sale_time>=? AND h.sale_time<? AND l.item_location IN ($this->ids) GROUP BY l.item_id) s ON s.item_id=i.item_id
          LEFT JOIN (SELECT item_id,MAX(CASE WHEN unit_type='carton' THEN quantity_multiplier ELSE 0 END) AS carton,MAX(CASE WHEN unit_type='pack' THEN quantity_multiplier ELSE 0 END) AS pack FROM @pitem_barcodes GROUP BY item_id) b ON b.item_id=i.item_id
          LEFT JOIN (SELECT DISTINCT wu.item_id FROM @pbuy_units wu JOIN @preceivings_items ri ON wu.receiving_id=ri.receiving_id AND wu.item_id=ri.item_id AND wu.line_no=ri.line WHERE ri.item_location IN ($this->ids)) w ON w.item_id=i.item_id WHERE $where";
        $needed="GREATEST(0,GREATEST(COALESCE(minimum,0),sold*1.0*$days/$span)-stock)";
        $divisor=match($this->string('round')){'carton'=>'carton','pack'=>'pack',default=>'1'};
        $unit="CASE WHEN weighed=1 THEN 0.001 WHEN $divisor>1 THEN $divisor ELSE 1 END";
        $plan="SELECT a.*,CASE WHEN sold>0 THEN ROUND(stock*1.0*$span/sold,1) ELSE NULL END AS cover,
            $unit AS step_qty,ROUND(CEIL(($needed)*1.0/($unit))*($unit),3) AS suggested FROM ($src) a";
        $kind=$this->string('kind');
        $cond=match($kind){'out'=>'stock<=0','low'=>'stock<=minimum','slow'=>'stock>0 AND sale_count=0','all'=>'1=1',default=>'suggested>0'};
        $from="FROM ($plan) z WHERE $cond";
        $r=$this->page("SELECT * $from ORDER BY party ASC,suggested DESC,name ASC,item_id ASC",$args);
        if(!$this->download)$r['summary']=O::one("SELECT COUNT(*) AS cnt,COUNT(DISTINCT party) AS suppliers,
            SUM(CASE WHEN stock<=0 THEN 1 ELSE 0 END) AS empty_count,ROUND(SUM(suggested*cost_price),2) AS budget,ROUND(SUM(stock*cost_price),2) AS worth $from",$args);
        return $r;
    }
}
