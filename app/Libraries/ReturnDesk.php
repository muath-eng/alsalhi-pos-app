<?php
namespace App\Libraries;
use App\Libraries\StoreOps as O;
use DomainException;
use Throwable;
final class ReturnDesk
{
    private const CHANGE='تغيّرت بيانات الفاتورة أو الكمية المتاحة. افتح المرتجع مرة أخرى للمراجعة.';
    public function __construct(private bool $buy,private int $actor,private int $loc){}
    private static function ok($ok,string $msg=self::CHANGE): void {if(!$ok)throw new DomainException($msg);}
    private static function amount($n):string{return bcadd((string)$n,$n<0?'-0.005':'0.005',2);}
    private static function minQ(...$args):string{
        $v=(string)array_shift($args);
        foreach($args as $a)if(bccomp((string)$a,$v,3)<0)$v=(string)$a;
        return $v>0?bcadd($v,'0',3):'0.000';
    }
    private static function exists():bool{
        return (bool)O::one("SELECT 1 AS ok FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?", [db_connect()->getPrefix().'ops_refund_lines']);
    }
    private static function schema():void{
        if(!self::exists())O::write("CREATE TABLE IF NOT EXISTS @pops_refund_lines (
          kind CHAR(1) NOT NULL,source_id INT NOT NULL,source_line INT NOT NULL,product INT NOT NULL,loc INT NOT NULL,
          refund_id INT NOT NULL,qty DECIMAL(18,3) NOT NULL,net DECIMAL(20,2) NOT NULL,token CHAR(64) NOT NULL,
          PRIMARY KEY(kind,refund_id,source_line,product), UNIQUE KEY once_only(token,source_line,product),
          KEY original(kind,source_id,product,loc,source_line)) ENGINE=InnoDB");
    }
    public static function linked(bool $buy,array $ids):bool{
        if(!$ids||!self::exists())return false;
        $list=implode(',',array_map('intval',$ids));
        return (bool)O::one("SELECT 1 AS ok FROM @pops_refund_lines WHERE kind=? AND (source_id IN ($list) OR refund_id IN ($list)) LIMIT 1",[$buy?'P':'S']);
    }
    public function handle(array $p):array{
        self::ok($this->actor>0&&O::permit($this->actor,'refund'),'لا تملك صلاحية المرتجعات.');
        self::ok(model(\App\Models\Stock_location::class)->is_allowed_location($this->loc,$this->buy?'receivings':'sales'),'اختر مخزنًا مسموحًا لك.');
        $op=$p['op']??'';
        $q=mb_substr(trim((string)($p['q']??'')),0,96);
        if($op==='list'){
            $offset=min(100000,max(0,(int)($p['offset']??0)));
            return $this->buy?$this->purchases($q,$offset):$this->sales($q,$offset,(int)($p['id']??0));
        }
        $id=(int)($p['id']??0);
        self::ok($id>0);
        if($op==='detail'&&$this->buy)return $this->details($id);
        $key='desk_'.($this->buy?'P':'S');
        if($op==='review'){
            $rows=json_decode((string)($p['rows']??''),true,6);
            self::ok(is_array($rows)&&count($rows)>0&&count($rows)<=500&&($this->buy||count($rows)===1),'حدّد الصنف والكمية المراد إرجاعها.');
            $review=$this->quote($id,$rows,false);
            $token=bin2hex(random_bytes(32));
            session()->set($key,['token'=>$token,'actor'=>$this->actor,'id'=>$id,'rows'=>$rows,'time'=>time(),'hash'=>hash('sha256',serialize($review))]);
            $public=$review;
            unset($public['cart'],$public['taxes'],$public['fx']);
            return $public+['token'=>$token];
        }
        self::ok($op==='confirm');
        $saved=session($key);
        self::ok($saved&&$saved['actor']===$this->actor&&$saved['id']===$id&&time()-$saved['time']<600&&hash_equals($saved['token'],(string)($p['token']??'')),'انتهت المراجعة أو تم اعتمادها. أعد اختيار الأصناف عند الحاجة.');
        $method=$p['method']??'';
        self::ok(in_array($method,['cash','due'],true),'حدّد طريقة التسوية.');
        $result=$this->post($saved,$method);
        session()->remove($key);
        return $result;
    }
    private function purchases(string $q,int $offset):array{
        $like='%'.$q.'%';
        $rows=O::all("SELECT r.receiving_id AS id,r.receiving_time AS stamp,r.reference,r.supplier_id,
          COALESCE(NULLIF(s.company_name,''),NULLIF(TRIM(CONCAT_WS(' ',p.first_name,p.last_name)),''),'بدون مورد') AS party,
          (SELECT COUNT(*) FROM @preceivings_items i WHERE i.receiving_id=r.receiving_id AND i.item_location=? AND i.quantity_purchased>0) AS line_count
          FROM @preceivings r LEFT JOIN @psuppliers s ON r.supplier_id=s.person_id LEFT JOIN @ppeople p ON r.supplier_id=p.person_id
          WHERE r.payment_type IS NOT NULL AND EXISTS(SELECT 1 FROM @preceivings_items i WHERE i.receiving_id=r.receiving_id AND i.item_location=? AND i.quantity_purchased>0)
          AND (?='' OR r.receiving_id=? OR r.reference LIKE ? OR s.company_name LIKE ? OR CONCAT_WS(' ',p.first_name,p.last_name) LIKE ? OR CAST(r.receiving_time AS CHAR) LIKE ?)
          ORDER BY r.receiving_time DESC,r.receiving_id DESC LIMIT 26 OFFSET $offset",[$this->loc,$this->loc,$q,(int)preg_replace('/^RECV\s*/i','',O::digits($q)),$like,$like,$like,$like]);
        return ['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25];
    }
    private function sales(string $q,int $offset,int $specific=0):array{
        if($q==='')return ['rows'=>[],'more'=>false];
        $raw=O::digits($q);
        $pkg=model(\App\Models\Item::class)->get_package_barcode($raw);
        $exact=$pkg?:O::one('SELECT item_id FROM @pitems WHERE item_number=?',[$raw]);
        $where=$exact?'i.item_id=?':"(i.name LIKE ? OR i.item_number LIKE ? OR i.item_id=?)";
        $args=$exact?[(int)$exact['item_id']]:['%'.$q.'%','%'.$raw.'%',ctype_digit($raw)?(int)$raw:0];
        if($specific>0){
            $where='t.sale_id=? AND t.item_id=?';
            self::ok(ctype_digit($q)&&$this->actor>0);
            $args=[$specific,(int)$q];$pkg=null;$exact=null;
        }
        $rows=O::all("SELECT t.sale_id AS id,t.line,t.item_id,i.name,i.item_number,s.sale_time AS stamp,
          COALESCE(NULLIF(TRIM(CONCAT_WS(' ',p.first_name,p.last_name)),''),'بيع مباشر') AS party,s.customer_id,
          t.quantity_purchased,t.item_unit_price AS price,t.serialnumber
          FROM @psales_items t JOIN @psales s ON s.sale_id=t.sale_id JOIN @pitems i ON i.item_id=t.item_id
          LEFT JOIN @ppeople p ON p.person_id=s.customer_id
          WHERE t.item_location=? AND s.sale_status=? AND t.quantity_purchased>0 AND $where
          ORDER BY s.sale_time DESC,t.sale_id DESC,t.line LIMIT 31 OFFSET $offset",[$this->loc,COMPLETED,...$args]);
        $list=[];$linked=self::exists();
        foreach(array_slice($rows,0,30) as $r){
            $row=$this->line((int)$r['id'],(int)$r['line'],(int)$r['item_id'],$linked,false);
            if(!$row||$row['available']<=0)continue;
            $r['preferred']=$pkg?$pkg['unit_type']:'';
            $list[]=$r+$this->publicLine($row);
        }
        return ['rows'=>$list,'more'=>count($rows)>30,'exact'=>(bool)$exact];
    }
    private function header(int $id,bool $lock):array{
        $sql=$this->buy?
        "SELECT r.receiving_id AS id,r.receiving_time AS stamp,r.supplier_id AS person,r.reference,
           COALESCE(NULLIF(s.company_name,''),NULLIF(TRIM(CONCAT_WS(' ',p.first_name,p.last_name)),''),'بدون مورد') AS party
          FROM @preceivings r LEFT JOIN @psuppliers s ON r.supplier_id=s.person_id LEFT JOIN @ppeople p ON p.person_id=r.supplier_id
          WHERE r.receiving_id=? AND r.payment_type IS NOT NULL":
        "SELECT s.sale_id AS id,s.sale_time AS stamp,s.customer_id AS person,s.invoice_number AS reference,
           COALESCE(NULLIF(TRIM(CONCAT_WS(' ',p.first_name,p.last_name)),''),'بيع مباشر') AS party
          FROM @psales s LEFT JOIN @ppeople p ON p.person_id=s.customer_id
          WHERE s.sale_id=? AND s.sale_status=".COMPLETED;
        $h=O::one($sql.($lock?' FOR UPDATE':''),[$id]);
        self::ok($h,'الفاتورة غير متاحة.');
        return $h;
    }
    private function details(int $id):array{
        $head=$this->header($id,false);$lines=[];$linked=self::exists();
        foreach(O::all('SELECT line,item_id FROM @preceivings_items WHERE receiving_id=? AND item_location=? AND quantity_purchased>0 ORDER BY line',[$id,$this->loc]) as $r){
            $item=$this->line($id,(int)$r['line'],(int)$r['item_id'],$linked,false);
            if($item)$lines[]=$this->publicLine($item);
        }
        self::ok($lines,'لا توجد أصناف من هذا المخزن.');
        return $head+['rows'=>$lines];
    }
    private function publicLine(array $r):array{
        return array_intersect_key($r,array_flip(['name','item_number','line','item_id','serialnumber','original','available','used','stock','units','lots','price','discount','discount_type','defaultUnit','weighted','dateRequired','soldUnit','ambiguous']));
    }

    private function line(int $id,int $line,int $item,bool $links,bool $lock):array{
        $loc=$this->loc;$suffix=$lock?' FOR UPDATE':'';
        $table=$this->buy?'@preceivings_items':'@psales_items';
        $col=$this->buy?'receiving_id':'sale_id';
        $r=O::one("SELECT t.*,i.name,i.item_number,i.stock_type,i.is_serialized FROM $table t JOIN @pitems i ON i.item_id=t.item_id
            WHERE t.$col=? AND t.line=? AND t.item_id=? AND t.item_location=? AND t.quantity_purchased>0".$suffix,[$id,$line,$item,$loc]);
        if(!$r)return [];
        $stock=O::one('SELECT quantity FROM @pitem_quantities WHERE item_id=? AND location_id=?'.$suffix,[$item,$loc])['quantity']??'0';
        $factor=(string)(($r['receiving_quantity']??1)?:1);
        if($factor<=0)$factor='1';
        $original=bcmul((string)$r['quantity_purchased'],$factor,3);
        $used=$links?(O::one('SELECT COALESCE(SUM(qty),0) AS qty FROM @pops_refund_lines WHERE kind=? AND source_id=? AND source_line=? AND product=? AND loc=?',[$this->buy?'P':'S',$id,$line,$item,$loc])['qty']??0):0;
        // MariaDB returns decimal strings after the first return table is created.
        // Keep the locked quote identical to the pre-table zero without dropping its state check.
        $used=bcadd((string)$used,'0',3);
        $left=bcsub($original,$used,3);
        $lots=O::batches($item,$loc,$lock);$choices=[];$free='0';$limits=[$left];
        $weighted=bccomp($original,bcadd($original,'0',0),3)!==0;
        $ambiguous=false;
        if($this->buy){
            $weighted=$weighted||(bool)O::one('SELECT line_no FROM @pbuy_units WHERE receiving_id=? AND line_no=? AND item_id=?',[$id,$line,$item]);
            $net=O::one("SELECT SUM(t.quantity_purchased*COALESCE(NULLIF(t.receiving_quantity,0),1)) AS qty
                FROM @preceivings_items t JOIN @preceivings r ON r.receiving_id=t.receiving_id
                JOIN @preceivings orig ON orig.receiving_id=? WHERE t.item_id=? AND t.item_location=?
                AND r.payment_type IS NOT NULL AND r.supplier_id <=> orig.supplier_id",[$id,$item,$loc]);
            $limits[]=(string)($net['qty']??0);$limits[]=(string)$stock;
            foreach($lots as $lot){
                if((int)$lot['source_id']!==$id||$lot['qty']<=0)continue;
                $date=$lot['expiry'];$choices[$date]=bcadd($choices[$date]??'0',(string)$lot['qty'],3);
                $free=bcadd($free,(string)$lot['qty'],3);
            }
            if($lots)$limits[]=$free;
        }else{
            $net=O::originalLimit($id,$item,$loc);
            $limits[]=$net;
            $limits[]=model(\App\Models\Sale::class)->availableReturns($item,$loc);
            $weighted=$weighted||(bool)O::one('SELECT item_id FROM @pbuy_units WHERE item_id=? LIMIT 1',[$item]);
            foreach($lots as $lot)$choices[$lot['expiry']]='';
            $ambiguous=(bool)O::one("SELECT 1 AS ok FROM @psales_items WHERE sale_id=? AND item_id=? AND item_location=? AND line<>?",[$id,$item,$loc,$line]);
        }
        $units=$weighted?['kg'=>['كيلو','1'],'gram'=>['جرام','0.001']]:['piece'=>['حبة','1']];
        $unit=array_key_first($units);
        if(!$weighted&&!$r['is_serialized']){
            foreach(O::all("SELECT unit_type,quantity_multiplier FROM @pitem_barcodes WHERE item_id=? AND unit_type IN ('pack','carton') ORDER BY quantity_multiplier",[$item]) as $b){
                $mult=(string)$b['quantity_multiplier'];
                if($mult<=1)continue;
                $units[$b['unit_type']]=[$b['unit_type']==='pack'?'باكت':'كرتون',$mult];
                if($factor>1&&bccomp($factor,$mult,3)===0)$unit=$b['unit_type'];
            }
            if($factor>1&&$unit==='piece'){$units['original']=['عبوة الفاتورة',$factor];$unit='original';}
            if(!$this->buy&&count($units)===1){$units['kg']=['كيلو','1'];$units['gram']=['جرام','0.001'];}
        }
        return $r+['stock'=>$stock,'original'=>$original,'used'=>$used,'available'=>self::minQ(...$limits),'lots'=>$choices,'dateRequired'=>(bool)$lots,
            'units'=>$units,'defaultUnit'=>$unit,'weighted'=>$weighted,'price'=>(string)$r['item_unit_price'],'ambiguous'=>$ambiguous,
            'soldUnit'=>[$r['quantity_purchased'],$units[$unit][0],$factor]];
    }
    private static function part(string $sum,string $prev,string $qty,string $full):string{
        $end=bcadd($prev,$qty,3);
        $after=self::amount(bcdiv(bcmul($sum,$end,12),$full,12));
        $before=self::amount(bcdiv(bcmul($sum,$prev,12),$full,12));
        return bcsub($after,$before,2);
    }
    private function quote(int $id,array $selections,bool $lock):array{
        $h=$this->header($id,$lock);
        $person=(int)$h['person'];$actor=$this->actor;
        $links=self::exists();
        $cart=$out=$totals=$lotUsed=$basket=$seen=[];$total='0.00';$taxes=[[],[]];
        $fx=$this->buy?O::one('SELECT * FROM @pbuy_fx WHERE receiving_id=?'.($lock?' FOR UPDATE':''),[$id]):[];
        if($fx)self::ok(O::permit($actor,'fx'),'راجع مسؤول العملات لإرجاع هذه الفاتورة.');
        if(O::rules()['shift']&&!O::shift($actor))throw new DomainException('افتح وردية أولًا.');
        if($person>0)self::ok(model($this->buy?\App\Models\Supplier::class:\App\Models\Customer::class)->exists($person),'صاحب الفاتورة غير نشط. راجع حسابه.');
        usort($selections,fn($a,$b)=>[(int)$a['item'],(int)$a['line']]<=>[(int)$b['item'],(int)$b['line']]);
        $due=$this->buy?$person>0:($person>0&&(bool)O::one('SELECT 1 AS ok FROM @psales_payments WHERE sale_id=? AND payment_type IN (?,?,?,?)',[$id,lang('Sales.due'),'Due','آجل','مستحق']));
        foreach($selections as $v){
            $item=(int)$v['item'];$line=(int)$v['line'];$loc=$this->loc;
            self::ok(!isset($seen["$line:$item"]),'تم تحديد السطر مرتين.');$seen["$line:$item"]=true;
            $r=$this->line($id,$line,$item,$links,$lock);self::ok($r);
            $name=$r['name'];$unit=$v['unit']??'';$raw=O::digits((string)$v['qty']);
            self::ok(isset($r['units'][$unit])&&preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D',$raw)&&$raw>0,$name.' · أدخل كمية موجبة صحيحة.');
            if($unit!=='kg')self::ok(bccomp($raw,bcadd($raw,'0',0),3)===0,$name.' · أدخل عددًا صحيحًا لهذه الوحدة.');
            [$label,$factor]=$r['units'][$unit];
            $qty=bcmul($raw,$factor,3);
            self::ok($qty>0&&bccomp($qty,$r['available'],3)<=0,$name.' · الكمية تتجاوز المتاح للإرجاع. المتاح '.(float)$r['available'].' بالوحدة الأساسية.');
            $basket[$item]=bcadd($basket[$item]??'0',$qty,3);
            if($this->buy){
                self::ok(bccomp($basket[$item],(string)$r['stock'],3)<=0,$name.' · رصيد المخزن لا يكفي.');
                if(!isset($totals[$item]))$totals[$item]=(string)(O::one('SELECT COALESCE(SUM(t.quantity_purchased*COALESCE(NULLIF(t.receiving_quantity,0),1)),0) AS qty FROM @preceivings_items t JOIN @preceivings r ON r.receiving_id=t.receiving_id WHERE r.payment_type IS NOT NULL AND t.item_id=? AND t.item_location=? AND r.supplier_id <=> ?',[$item,$loc,$person?:null])['qty']??0);
                self::ok(bccomp($basket[$item],$totals[$item],3)<=0,$name.' · تجاوزت صافي مشتريات المورد.');
            }
            $date=(string)($v['date']??'');
            if($r['dateRequired']){
                self::ok(isset($r['lots'][$date]),$name.' · حدّد تاريخ الدفعة المطابق للصنف.');
                if($this->buy){
                    $k=$item.'-'.$date;$lotUsed[$k]=bcadd($lotUsed[$k]??'0',$qty,3);
                    self::ok(bccomp($lotUsed[$k],$r['lots'][$date],3)<=0,$name.' · رصيد الدفعة غير كافٍ.');
                }
            }else self::ok($date==='');
            $price=$r['price'];$discount=(string)$r['discount'];$percent=(int)$r['discount_type']===PERCENT;
            $gross=bcmul($price,$qty,10);
            if($this->buy){
                $full=bcmul($price,$r['original'],10);
                $cut=$percent?bcdiv(bcmul($full,$discount,12),'100',10):$discount;
                $net=self::part(self::amount(bcsub($full,$cut,10)),(string)$r['used'],$qty,$r['original']);
                if(!$percent)$discount=bcsub($gross,$net,4);
            }else{
                $cut=$percent?self::amount(bcdiv(bcmul($gross,$discount,12),'100',10)):bcmul($qty,$discount,10);
                $net=self::amount(bcsub($gross,$cut,10));
            }
            self::ok($net>0,$name.' · قيمة السطر بعد الخصم غير موجبة. راجع الفاتورة.');
            $subtotal=$net;
            if(!$this->buy){
                $taxes=$this->taxes($id,$r,$qty);
                if(empty(config(\Config\OSPOS::class)->settings['tax_included']))foreach($taxes[1] as $t)$net=bcsub($net,$t['item_tax_amount'],2);
            }
            $total=bcadd($total,$net,2);
            $out[]=['line'=>$line,'item'=>$item,'name'=>$name,'unit'=>$label,'qty'=>$raw,'base'=>$qty,'price'=>bcmul($price,$factor,6),'net'=>$net,'date'=>$date,'serial'=>$r['serialnumber'],'adjustment'=>bcsub($net,self::amount($gross),2)];
            $cart[]=['item_id'=>$item,'item_location'=>$loc,'quantity'=>'-'.$qty,'receiving_quantity'=>1,'discount'=>$discount,'discount_type'=>(int)$r['discount_type'],
                'line'=>$line,'name'=>$name,'description'=>$r['description']??'','serialnumber'=>$r['serialnumber']??'','price'=>$price,'cost_price'=>$r['item_cost_price'],
                'print_option'=>$r['print_option']??PRINT_YES,'stock_type'=>$r['stock_type'],'discounted_total'=>'-'.$subtotal,'by_weight'=>$r['weighted'],
                '_desk_source'=>$id,'_desk_expiry'=>$date,'_reviewState'=>[$r['stock'],$r['used'],$r['available'],$r['lots']]];
        }
        return ['header'=>$h,'lines'=>$out,'cart'=>$cart,'total'=>$total,'taxes'=>$taxes,'fx'=>$fx,'default'=>$due?'due':'cash','hasParty'=>$person>0,'openFX'=>($fx['due_base']??0)>0];
    }

    private function taxes(int $id,array $r,string $qty):array{
        $details=O::all('SELECT * FROM @psales_items_taxes WHERE sale_id=? AND item_id=? AND line=?',[$id,$r['item_id'],$r['line']]);
        $groups=[];
        if($details){
            $original=O::all('SELECT * FROM @psales_taxes WHERE sale_id=?',[$id]);
            foreach($details as &$t){
                $t['item_tax_amount']=bcsub('0',self::part((string)$t['item_tax_amount'],(string)$r['used'],$qty,$r['original']),2);
                foreach($original as $i=>$group){
                    if(($group['sales_tax_code_id']??null)!=($t['sales_tax_code_id']??null)||$group['tax_type']!=$t['tax_type']||bccomp((string)$group['tax_rate'],(string)$t['percent'],4)!==0||($group['tax_category_id']??null)!=($t['tax_category_id']??null)||($group['jurisdiction_id']??null)!=($t['jurisdiction_id']??null))continue;
                    if(!isset($groups[$i])){
                        unset($group['sales_taxes_id'],$group['sale_id']);
                        $group['sale_tax_basis']='0';$group['sale_tax_amount']='0';
                        $groups[$i]=$group;
                    }
                    $groups[$i]['sale_tax_amount']=bcadd($groups[$i]['sale_tax_amount'],$t['item_tax_amount'],2);
                    if($t['percent']>0)$groups[$i]['sale_tax_basis']=bcadd($groups[$i]['sale_tax_basis'],bcdiv(bcmul($t['item_tax_amount'],'100',6),(string)$t['percent'],6),4);
                    break;
                }
            }
            unset($t);
        }
        return [array_values($groups),$details];
    }
    private function post(array $saved,string $method):array{
        self::schema();
        $db=db_connect();$id=$saved['id'];$actor=$this->actor;
        $origin=session('ops_original');
        self::ok($db->transBegin(),'تعذر بدء العملية.');
        try{
            $q=$this->quote($id,$saved['rows'],true);
            self::ok(hash_equals($saved['hash'],hash('sha256',serialize($q))));
            self::ok(!O::one('SELECT refund_id FROM @pops_refund_lines WHERE token=?',[$saved['token']]),'سُجّل المرتجع بالفعل.');
            $person=(int)$q['header']['person']?:NEW_ENTRY;
            $total=$q['total'];$cart=$q['cart'];$due=$method==='due';
            self::ok(!$due||$person>0,'يلزم حساب لهذه التسوية.');
            self::ok(!$q['openFX']||$due,'يجب خصم مرتجع فاتورة العملة المفتوحة من رصيد المورد.');
            $type=$due?lang('Sales.due'):lang('Sales.cash');
            $kind=$this->buy?'P':'S';
            if($this->buy){
                $ref='RECV '.$id;
                $new=model(\App\Models\Receiving::class)->save_value($cart,$person,$actor,'مرتجع مشتريات من '.$ref,$ref,$type,$due?0:(float)$total,-(float)$total);
                self::ok($new>0,'تعذر حفظ المرتجع. راجع المخزون والدفعات والفترة المحاسبية.');
                if($q['openFX']){
                    $fx=$q['fx'];$balance=bcsub((string)$fx['due_base'],$total,2);
                    self::ok($balance>=0,'قيمة المرتجع تتجاوز رصيد فاتورة العملة.');
                    $foreign=self::amount(bcdiv($balance,(string)$fx['rate'],8));
                    O::write('UPDATE @pbuy_fx SET due_base=?,units=? WHERE receiving_id=?',[$balance,$foreign,$id]);
                }
            }else{
                session()->set('ops_original',$id);
                $status=(string)COMPLETED;$taxes=$q['taxes'];
                $payments=[['payment_type'=>$type,'payment_amount'=>'-'.$total,'cash_refund'=>'0','cash_adjustment'=>0]];
                $new=model(\App\Models\Sale::class)->save_value(NEW_ENTRY,$status,$cart,$person,$actor,'مرتجع من POS '.$id,null,null,null,SALE_TYPE_RETURN,$payments,null,$taxes);
                self::ok($new>0,'تعذر تسجيل المرتجع. راجع الكمية والفاتورة الأصلية والوردية.');
                foreach($q['lines'] as $r){
                    if($r['date']!==''){
                        $lot=O::one('SELECT id FROM @pops_lots WHERE item=? AND loc=? AND expiry=? ORDER BY id LIMIT 1 FOR UPDATE',[$r['item'],$this->loc,$r['date']]);
                        self::ok($lot);
                        O::write('UPDATE @pops_lots SET qty=qty+? WHERE id=?',[$r['base'],$lot['id']]);
                    }
                }
            }
            foreach($q['lines'] as $r){
                O::write('INSERT INTO @pops_refund_lines(kind,source_id,source_line,product,loc,refund_id,qty,net,token) VALUES(?,?,?,?,?,?,?,?,?)',
                 [$kind,$id,$r['line'],$r['item'],$this->loc,$new,$r['base'],$r['net'],$saved['token']]);
            }
            self::ok($db->transStatus()&&$db->transCommit(),'تعذّر اعتماد المرتجع. راجع سجل الحركة قبل إعادة المحاولة.');
            return ['id'=>$new,'total'=>$total,'method'=>$method,'time'=>date('Y-m-d H:i:s')];
        }catch(Throwable $e){
            $db->transRollback();throw $e;
        }finally{
            if(!$this->buy){
                if($origin===null)session()->remove('ops_original');else session()->set('ops_original',$origin);
            }
        }
    }
}
