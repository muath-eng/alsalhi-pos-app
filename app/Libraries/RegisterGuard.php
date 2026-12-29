<?php
namespace App\Libraries;

use DomainException;
use Throwable;

/**
 * Session ticket identifies the exact draft shown to a cashier.
 * The unique database claim is committed with the document, not with the page.
 */
final class RegisterGuard
{
    private static ?string $pending=null;
    private static string $message='';
    private static function signature(bool $buy,$lib):string
    {
        $context=$buy
            ? [$lib->get_supplier(),$lib->get_stock_source(),$lib->get_stock_destination()]
            : [$lib->get_customer(),$lib->get_sale_location(),$lib->get_sale_id(),$lib->getPayments()];
        return hash('sha256',serialize([session('person_id'),$lib->get_mode(),$context,$lib->get_cart()]));
    }
    public static function issue(bool $buy,$lib):string
    {
        $key=$buy?'r7_purchase':'r7_sale';
        $draft=self::signature($buy,$lib);
        $current=session()->get($key);
        if(!is_array($current)||$current['draft']!==$draft){
            $current=['draft'=>$draft,'token'=>bin2hex(random_bytes(16))];
            session()->set($key,$current);
        }
        return $current['token'];
    }
    public static function prepare(bool $buy,$lib,$token):string
    {
        self::$pending=null;self::$message='';
        if(!$lib->get_cart())return 'السلة فارغة. إذا سبق الاعتماد، راجع سجل الفواتير قبل تكرار العملية.';
        $key=$buy?'r7_purchase':'r7_sale';
        $previous=session()->get($key);
        if(!is_string($token)||!is_array($previous)||!hash_equals($previous['token'],$token)
          ||!hash_equals($previous['draft'],self::signature($buy,$lib))){
            return 'تغيرت السلة أو سبق اعتمادها من شاشة أخرى. راجع الفاتورة الحالية قبل المتابعة.';
        }
        self::$pending=$token;
        return '';
    }
    public static function claim(string $token):void
    {
        if(!preg_match('/^[a-f0-9]{32}$/D',$token))throw new DomainException('أعد فتح النموذج ثم حاول مجددًا.');
        StoreOps::write('INSERT IGNORE INTO @pops_once(nonce) VALUES(?)',[$token]);
        if(db_connect()->affectedRows()!==1)throw new DomainException('تم تسجيل الطلب سابقًا. راجع السجل قبل إنشاء عملية أخرى.');
    }
    public static function consume():bool
    {
        if(self::$pending===null)return true; // Returns have their own locked line/quantity check.
        $token=self::$pending;self::$pending=null;
        try{
            self::claim($token);
            return true;
        }catch(DomainException $e){
            self::$message=$e->getMessage();
        }catch(Throwable $e){
            log_message('error','Checkout guard: '.$e->getMessage());
            self::$message='تعذر تأكيد حالة العملية. راجع سجل الفواتير قبل إعادة المحاولة.';
        }
        return false;
    }
    public static function error():string{return self::$message;}
    public static function finish(bool $buy):void
    {
        session()->remove($buy?'r7_purchase':'r7_sale');
        self::$pending=null;
    }

    public static function transfer($lib,int $actor,string $note):array
    {
        $src=(int)$lib->get_stock_source();$dest=(int)$lib->get_stock_destination();
        if($lib->get_mode()!=='requisition'||!$lib->get_cart()||$src===$dest||!StoreOps::permit($actor,'move')){
            throw new DomainException('راجع صلاحية النقل والمخزنين والأصناف المحددة.');
        }
        $locations=model(\App\Models\Stock_location::class);
        foreach([$src,$dest] as $loc){
            if(!$locations->is_allowed_location($loc,'receivings'))throw new DomainException('لا توجد صلاحية لأحد المخزنين.');
        }
        $qty=[];$labels=[];
        foreach($lib->get_cart() as $r){
            $id=(int)$r['item_id'];
            $amount=bcmul((string)$r['quantity'],(string)($r['receiving_quantity']?:1),3);
            if((int)$r['item_location']!==$src||bccomp($amount,'0',3)<=0)throw new DomainException('راجع مصدر الصنف والكمية قبل النقل.');
            $qty[$id]=bcadd($qty[$id]??'0',$amount,3);
            $labels[$id]=$r['name'];
        }
        ksort($qty,SORT_NUMERIC);
        $note=mb_substr(trim($note)?:'نقل من شاشة المشتريات',0,120);
        $db=db_connect();
        if(!$db->transBegin())throw new DomainException('تعذر بدء النقل.');
        try{
            if(!self::consume())throw new DomainException(self::error());
            $records=[];
            foreach($qty as $id=>$q){
                StoreOps::move($actor,$id,$src,$dest,$q,$note);
                $ref=(int)$db->insertID();
                if(!$ref)throw new DomainException('تعذر تثبيت مرجع النقل.');
                StoreOps::event($actor,'نقل مخزون',$ref,"$src ← $dest · #$id · $q · $note");
                $records[]=[$ref,$labels[$id],$q];
            }
            if(!$db->transStatus()||!$db->transCommit())throw new DomainException('تعذر تأكيد النقل. راجع حركة الصنف.');
            return $records;
        }catch(Throwable $e){
            $db->transRollback();throw $e;
        }
    }
}
