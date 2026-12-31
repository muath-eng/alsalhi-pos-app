<?php
namespace App\Libraries;

use App\Libraries\StoreOps as Ops;
use DomainException;
use Throwable;

/** Preserve historical posting rows. Amendments use a reversal and reissue under the same reference. */
final class ExpensePosting
{
    public static function version(object|array $record):string
    {
        $r=(array)$record;
        return hash('sha256',json_encode([(int)($r['expense_id']??0),$r['date']??'',self::amount($r),
            $r['payment_type']??'',(int)($r['deleted']??0),$r['description']??'',(int)($r['employee_id']??0),
            (int)($r['expense_category_id']??0),(int)($r['supplier_id']??0),$r['supplier_tax_code']??'',
            number_format((float)($r['tax_amount']??0),2,'.','')],JSON_THROW_ON_ERROR));
    }
    private static function amount(array $r):string{return number_format((float)($r['amount']??0),2,'.','');}
    private static function cash(array $r):bool{return !isset($r['payment_type'])||Ops::isCash((string)$r['payment_type']);}
    private static function line(int $id,int $actor,array $r,bool $reverse):void
    {
        $date=substr($r['date'],0,10);
        $money=($reverse?'-':'').self::amount($r);
        $cash=self::cash($r);
        $memo=($reverse?'عكس مصروف ':'مصروف ').'#'.$id.' · '.($r['description']??'');
        Ops::entry($actor,'expense',$id,'502',$cash?'101':'102',$money,$memo,$date);
        Ops::event($actor,$reverse?'عكس مصروف':'مصروف',$id,$memo.' · '.$money,$cash&&$date===date('Y-m-d')?bcsub('0',$money,2):'0');
    }
    private static function previous(int $id,int $actor):array
    {
        if(!Ops::permit($actor,'expense_edit'))throw new DomainException('يلزم تفويض تعديل المصروفات أو إلغائها.');
        $r=Ops::one('SELECT * FROM @pexpenses WHERE expense_id=? FOR UPDATE',[$id]);
        if(!$r)throw new DomainException('لم يعد المصروف متاحًا.');
        $net=Ops::one("SELECT COALESCE(SUM(CASE WHEN dr='502' THEN amount WHEN cr='502' THEN -amount ELSE 0 END),0) AS amt,
            COALESCE(SUM(CASE WHEN cr='101' THEN amount WHEN dr='101' THEN -amount ELSE 0 END),0) AS paid
            FROM @pops_journal WHERE origin='expense' AND ref_id=?",[$id]);
        $expected=$r['deleted']?'0':self::amount($r);
        if(bccomp($net['amt'],$expected,2)!==0||bccomp($net['paid'],self::cash($r)?$expected:'0',2)!==0){
            throw new DomainException('قيود هذا المصروف لا تطابق قيمته. راجع دفتر الأستاذ قبل تعديله.');
        }
        return $r;
    }
    private static function atomic(callable $fn):bool
    {
        $db=db_connect();
        if(!$db->transBegin())throw new DomainException('تعذر بدء معاملة المصروف.');
        try{
            $fn($db);
            if(!$db->transStatus()||!$db->transCommit())throw new DomainException('تعذر تأكيد حفظ المصروف. راجع السجل.');
            return true;
        }catch(Throwable $e){$db->transRollback();throw $e;}
    }
    public static function save(array &$data,int $id,int $actor,string $token,string $version):bool
    {
        if($actor<1||!MarketBook::dateOk(substr((string)$data['date'],0,10))||!MarketBook::money(self::amount($data))||
            bccomp(self::amount($data),'0',2)<=0||bccomp(self::amount($data),(string)$data['amount'],6)!==0||
            (float)($data['tax_amount']??0)<0||($id===NEW_ENTRY&&!empty($data['deleted']))){
            throw new DomainException('راجع تاريخ المصروف والمبلغ. أدخل مبلغًا موجبًا حتى منزلتين عشريتين.');
        }
        return self::atomic(function($db)use(&$data,$id,$actor,$token,$version){
            RegisterGuard::claim($token);
            if($id===NEW_ENTRY){
                if(!$db->table('expenses')->insert($data))throw new DomainException('تعذر إضافة المصروف.');
                $id=(int)$db->insertID();
                if($id<=0)throw new DomainException('تعذر تحديد رقم المصروف.');
                $data['expense_id']=$id;
            }else{
                $before=self::previous($id,$actor);
                if(!hash_equals(self::version($before),$version))throw new DomainException('تم تعديل المصروف من شاشة أخرى. أعد فتحه.');
                if(!$db->table('expenses')->where('expense_id',$id)->update($data))throw new DomainException('تعذر تحديث المصروف.');
                if(!$before['deleted'])self::line($id,$actor,$before,true);
                Ops::event($actor,'تعديل مصروف',$id,'#'.$id.' · '.self::amount($before).' ← '.self::amount($data));
            }
            if(empty($data['deleted']))self::line($id,$actor,$data,false);
        });
    }
    public static function cancel(array $ids,int $actor):bool
    {
        $ids=array_values(array_unique(array_map('intval',$ids)));
        if(!$ids||min($ids)<1)throw new DomainException('اختر مصروفًا صالحًا.');
        sort($ids,SORT_NUMERIC);
        return self::atomic(function($db)use($ids,$actor){
            foreach($ids as $id){
                $old=self::previous($id,$actor);
                if($old['deleted'])continue;
                Ops::write('UPDATE @pexpenses SET deleted=1 WHERE expense_id=? AND deleted=0',[$id]);
                if($db->affectedRows()!==1)throw new DomainException('تغيرت حالة المصروف.');
                self::line($id,$actor,$old,true);
            }
        });
    }
}
