<?php
namespace App\Libraries;

use App\Libraries\StoreOps as Ops;
use DomainException;

/** Resolve an explicit suggestion separately from a scanner code (they can share digits). */
final class RegisterChoice
{
    public static function lookup(bool $buy,int $loc,string $key,bool $byId): array
    {
        $key=trim($key);
        if($loc<1 || $key==='' || mb_strlen($key)>128 || ($byId&&!ctype_digit($key))){
            throw new DomainException('اختر الصنف من النتائج أو امسح الباركود.');
        }
        $price=$buy?'cost_price':'unit_price';
        $select="SELECT i.item_id,i.name,i.item_number,i.$price AS price,i.is_serialized,i.stock_type,
            COALESCE(q.quantity,0) AS stock,
            EXISTS(SELECT 1 FROM @pbuy_units b WHERE b.item_id=i.item_id LIMIT 1) AS weighed
            FROM @pitems i LEFT JOIN @pitem_quantities q ON q.item_id=i.item_id AND q.location_id=?
            WHERE i.deleted=0 AND ";
        $pack=[];$row=[];
        if(!$byId){
            $pack=Ops::one('SELECT item_id,unit_type FROM @pitem_barcodes WHERE barcode=?',[$key]);
            if(!$pack)$row=Ops::one($select.'i.item_number=?',[$loc,$key]);
        }
        if(!$row&&($pack||$byId||(ctype_digit($key)&&strlen($key)<=10&&$key[0]!=='0'))){
            $row=Ops::one($select.'i.item_id=?',[$loc,(int)($pack['item_id']??$key)]);
        }
        if(!$row&&!$byId){
            $same=Ops::all($select.'i.name=? LIMIT 2',[$loc,$key]);
            if(count($same)>1)throw new DomainException('يوجد أكثر من صنف بهذا الاسم. اختر السطر المطابق للباركود.');
            $row=$same[0]??[];
        }
        if(!$row){
            if(!$byId&&preg_match('/^(?:KIT|POS|RECV)\s+[0-9]+$/iD',$key))return ['legacy'=>true];
            if(!$byId&&ctype_digit($key)&&strlen($key)>=6){
                $parsed=$key;$qty=null;$priceToken=null;
                (new Token_lib())->parse_barcode($qty,$priceToken,$parsed);
                if($parsed!==$key&&$parsed!==''&&($qty>0||$priceToken!==null))return ['legacy'=>true];
            }
            throw new DomainException('لم يتم العثور على الصنف. راجع الباركود أو اختر الاسم من القائمة.');
        }
        $id=(int)$row['item_id'];
        $code=(string)($row['item_number']?:$id);
        if(!$row['item_number']&&(Ops::one('SELECT item_id FROM @pitems WHERE deleted=0 AND item_number=? AND item_id<>?',[$code,$id])||
          Ops::one('SELECT item_id FROM @pitem_barcodes WHERE barcode=?',[$code]))){
            throw new DomainException('رقم الصنف يطابق باركودًا آخر. عيّن باركودًا فريدًا للصنف أولاً.');
        }
        $units=self::menu($buy,$id,(bool)$row['is_serialized']);
        $packed=isset($units['pack']['registered'])||isset($units['carton']['registered']);
        $auto=$pack['unit_type']??($row['weighed']&&isset($units['kg'])?'kg':'piece');
        if(!isset($units[$auto])||($pack&&empty($units[$auto]['registered'])))throw new DomainException('تعريف وحدة الباركود غير صالح. راجع بطاقة الصنف.');
        $fingerprint=hash('sha256',json_encode([$loc,$buy,$id,$code,$row['price'],$units,$row['is_serialized'],(bool)$row['weighed']],JSON_THROW_ON_ERROR));
        return ['id'=>$id,'code'=>$code,'name'=>$row['name'],'stock'=>$row['stock'],'tracked'=>(int)$row['stock_type']===HAS_STOCK,
            'price'=>$row['price'],'packed'=>$packed,'weighed'=>(bool)$row['weighed'],'serial'=>(bool)$row['is_serialized'],'units'=>$units,'auto'=>$auto,'version'=>$fingerprint,
            'scan'=>!$byId&&($pack||$key===(string)$row['item_number'])];
    }
    public static function response($controllerResponse,$request,bool $buy,int $location)
    {
        $response=$controllerResponse->noCache();
        try{
            if(!$request->isAJAX()||$request->getHeaderLine('Sec-Fetch-Site')==='cross-site'||!model(\App\Models\Stock_location::class)->is_allowed_location($location,$buy?'receivings':'sales')){
                throw new DomainException('راجع صلاحية المخزن ثم أعد المحاولة.');
            }
            $info=self::lookup($buy,$location,(string)$request->getPost('q'),$request->getPost('by_id')==='1');
            return $response->setJSON(['ok'=>true,'item'=>$info]);
        } catch(DomainException $e){
            return $response->setJSON(['ok'=>false,'message'=>$e->getMessage()]);
        } catch(\Throwable $e){
            log_message('error','Unit selection: '.$e->getMessage());
            return $response->setJSON(['ok'=>false,'message'=>'تعذر تحميل وحدات الصنف. أعد المحاولة.']);
        }
    }
    public static function verify($request,bool $buy,int $loc): array
    {
        $id=(string)$request->getPost('picked_id');
        if($id==='')return []; // Legacy kits, embedded scale labels and new-item forms.
        $item=self::lookup($buy,$loc,$id,true);
        $code=(string)$request->getPost('item');
        $unit=$request->getPost('market_unit');
        if(!is_string($unit)||($unit==='amount'&&$buy)||($unit!=='amount'&&$request->getPost('sale_amount')!==null))
            throw new DomainException('البيع بالمبلغ خاص بوزن صنف في فاتورة المبيعات.');
        if(!hash_equals($item['version'],(string)$request->getPost('picked_version'))||$item['code']!==$code||
            !isset($item['units'][$unit==='amount'?'kg':$unit])){
            throw new DomainException('تغير الصنف أو السعر أو تعريف العبوة. اختر الصنف مجددًا قبل الإضافة.');
        }
        return $item;
    }

    private const PIECES = [
        'piece'=>'حبة','pack'=>'باكت','carton'=>'كرتون','box'=>'علبة',
        'bag'=>'كيس','dozen'=>'درزن','package'=>'عبوة'
    ];
    private const MASS = ['gram'=>'جرام','kg'=>'كيلو','mg'=>'مليجرام','ton'=>'طن'];

    /** Price and stock always refer to the card's base unit. A manual factor
     * applies to this entry only. Persisted barcode factors come from the DB. */
    private static function menu(bool $buy,int $id,bool $serial): array
    {
        if($serial)return ['piece'=>['label'=>'حبة','factor'=>1]];
        $units=[];
        foreach(self::PIECES as $key=>$name)$units[$key]=['label'=>$name];
        $units['piece']['factor']=1;
        $units['dozen']['factor']=12;
        $fields=$buy?',purchase_price':'';
        foreach(Ops::all("SELECT unit_type,quantity_multiplier$fields FROM @pitem_barcodes WHERE item_id=? AND unit_type IN ('pack','carton') ORDER BY quantity_multiplier",[$id]) as $p){
            $k=$p['unit_type'];
            $f=$p['quantity_multiplier'];
            if($f<2||$f>999999999||floor((float)$f)!=(float)$f)
                throw new DomainException('راجع عدد الحبات في بطاقة الصنف.');
            $units[$k]+=['factor'=>(int)$f,'cost'=>$p['purchase_price']??null,'registered'=>true];
        }
        foreach(self::MASS as $key=>$name)$units[$key]=['label'=>$name,'mass'=>true];
        return $units;
    }
    private static function positive(string $v):int
    {
        if(!preg_match('/^[1-9]\d{0,5}$/D',$v))throw new DomainException('أدخل عددًا صحيحًا من ١ إلى ٩٩٩٩٩٩.');
        return (int)$v;
    }
    /** The register stores kilograms to 3 decimals. Never round a budget up.
     * The client echoes its kg preview; derive the real quantity from the card.
     * Native sale pricing, tax, discounts and checkout remain authoritative. */
    private static function budgetWeight($request,array $item): string
    {
        if($item['serial']||!isset($item['units']['kg']['mass'])||
            (!$item['weighed']&&$request->getPost('kg_confirm')!=='1')){
            throw new DomainException('تأكد أن سعر الصنف ورصيده بالكيلو قبل البيع بالمبلغ.');
        }
        $raw=$request->getPost('sale_amount');
        $amount=is_string($raw)?Ops::digits($raw):'';
        if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$amount)||bccomp($amount,'0',2)<=0)
            throw new DomainException('أدخل مبلغًا موجبًا بمنزلتين عشريتين على الأكثر.');
        $price=(string)$item['price'];
        if(!preg_match('/^\d{1,15}(?:\.\d{1,8})?$/D',$price)||bccomp($price,'0',8)<=0)
            throw new DomainException('حدّد سعر بيع موجبًا للكيلو في بطاقة الصنف.');
        $kg=bcdiv($amount,$price,3);
        if(bccomp($kg,'0.001',3)<0)throw new DomainException('المبلغ أقل من ثمن جرام واحد. زد المبلغ.');
        if(bccomp($kg,'999999',3)>0)throw new DomainException('الوزن يتجاوز الحد المدعوم.');
        if(bccomp(bcmul($price,$kg,11),'0.005',11)<0)
            throw new DomainException('قيمة الوزن صغيرة جدًا للتسجيل. زد المبلغ.');
        $preview=$request->getPost('weight');
        if(!is_string($preview)||$preview!==$kg)
            throw new DomainException('تغيّر الوزن المحسوب. اختر الصنف وأدخل المبلغ من جديد.');
        return $kg;
    }

    public static function measure($request,array $item,bool $allowBudget=false):array
    {
        $value=static fn(string $name)=>Ops::digits((string)$request->getPost($name));
        $unit=$value('market_unit');
        $budget=$unit==='amount';
        if($budget){
            if(!$allowBudget||$value('conversion')!=='kg'||$value('pack_size_line')!==''||$value('unit_count')!=='')
                throw new DomainException('اختر البيع بالمبلغ لصنف يُباع بالكيلو في المبيعات.');
            $unit='kg';
        }
        $choice=$item['units'][$unit]??null;
        if(!$choice)throw new DomainException('اختر وحدة صالحة لهذا الصنف.');
        $basis=$value('conversion');
        $size=$value('unit_size');
        $inner=$value('pack_size_line');
        $factor=1;
        $weighted=false;
        if(isset($choice['mass'])){
            $kg=$budget?self::budgetWeight($request,$item):Ops::weight($value('weight'),$unit);
            if($kg==='')throw new DomainException('أدخل وزنًا موجبًا بدقة جرام واحد على الأقل.');
            if($basis==='pieces'){
                $grams=self::positive($size);
                $total=bcmul($kg,'1000',0);
                if(bcmod($total,(string)$grams,0)!=='0')
                    throw new DomainException('هذا الوزن لا يساوي عددًا صحيحًا من الحبات. راجع وزن الحبة.');
                $qty=bcdiv($total,(string)$grams,0);
            }else{
                if(($basis!=='kg'&&($item['packed']||$basis!==''))||$size!=='')
                    throw new DomainException('حدّد هل سعر البطاقة للكيلو أم للحبة قبل إضافة الوزن.');
                $weighted=true;$qty=$kg;
            }
        }else{
            $count=self::positive($value('unit_count'));
            if($item['serial']&&$count!==1)throw new DomainException('أضف صنف الرقم التسلسلي حبة واحدة في كل مرة.');
            $qty=(string)$count;
            if(isset($choice['factor'])){
                if($basis!==''||$size!==''||$inner!=='')throw new DomainException('راجع معامل التحويل الثابت في بطاقة الصنف.');
                $factor=$choice['factor'];
            }elseif($basis==='grams'){
                $grams=self::positive($size);
                $qty=bcdiv(bcmul((string)$count,(string)$grams,0),'1000',3);
                if(bccomp($qty,'999999',3)>0)throw new DomainException('تجاوز الوزن الحد المدعوم.');
                $weighted=true;
            }else{
                $factor=self::positive($size);
                if($unit==='carton'&&$basis==='packs'){
                    $pack=$item['units']['pack']['factor']??self::positive($inner);
                    if($pack<2||($inner!==''&&self::positive($inner)!==$pack))
                        throw new DomainException('راجع عدد الحبات في الباكت.');
                    $factor*=$pack;
                }elseif($basis!=='pieces'||$inner!=='')throw new DomainException('اختر طريقة تحويل العبوة.');
                if($factor<2&&in_array($unit,['pack','carton'],true))
                    throw new DomainException('أدخل حبتين على الأقل في الباكت أو الكرتون.');
            }
        }
        $base=bcmul($qty,(string)$factor,3);
        if(bccomp($base,'0',3)<=0||bccomp($base,'999999999',3)>0)
            throw new DomainException('راجع الكمية المكافئة قبل الإضافة.');
        return ['qty'=>$qty,'base'=>$base,'factor'=>$factor,'weighted'=>$weighted,
            'cost'=>$choice['cost']??null,'label'=>$choice['label'],'unit'=>$unit];
    }
}
