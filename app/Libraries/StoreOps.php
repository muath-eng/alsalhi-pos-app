<?php
namespace App\Libraries;

use App\Models\Employee;
use DomainException;
use RuntimeException;
use Throwable;

final class StoreOps
{
    public const ACCOUNTS = [
        '101'=>'الصندوق','102'=>'البنك والمحافظ','103'=>'العملاء','104'=>'المخزون','105'=>'سلف الموظفين','107'=>'محفظة العملات','404'=>'أرباح صرف','506'=>'خسائر صرف','106'=>'الأصول الثابتة',
        '206'=>'النقل والمواصلات','201'=>'الموردون','202'=>'رواتب مستحقة','203'=>'ضرائب مستحقة','204'=>'تسويات الدفع','205'=>'حساب مقابل للتسويات اليدوية',
        '301'=>'رأس المال','302'=>'المسحوبات','303'=>'أرصدة افتتاحية','401'=>'المبيعات','402'=>'إيرادات أخرى','403'=>'فروق جرد دائنة',
        '501'=>'تكلفة البضاعة المباعة','502'=>'مصروفات تشغيل','503'=>'رواتب','504'=>'تالف وفروق جرد','505'=>'خصومات ممنوحة'
    ];

    public static function all(string $sql,array $values=[]): array
    {
        $q=db_connect()->query(str_replace('@p',db_connect()->getPrefix(),$sql),$values);
        if(!$q)throw new RuntimeException('Query error '.db_connect()->error()['message']);
        return $q->getResultArray();
    }

    public static function one(string $sql,array $values=[]): array
    {
        return self::all($sql,$values)[0]??[];
    }

    public static function write(string $sql,array $values=[]): void
    {
        if(!db_connect()->query(str_replace('@p',db_connect()->getPrefix(),$sql),$values))throw new RuntimeException('Database error');
    }

    public static function rules(): array
    {
        return array_column(self::all('SELECT * FROM @pops_rules'),'setting','rule_name');
    }

    public static function shift(int $actor,bool $lock=false): array
    {
        return self::one('SELECT * FROM @pops_shifts WHERE active=?'.($lock?' FOR UPDATE':''),[$actor]);
    }

    public static function event(int $actor,string $kind,int $ref,string $detail,string $cash='0'): void
    {
        $shift=self::shift($actor,true);
        self::write('INSERT INTO @pops_events(actor,moment,kind,ref_id,detail,cash,shift_id) VALUES(?,?,?,?,?,?,?)',
            [$actor,date('Y-m-d H:i:s'),$kind,$ref,mb_substr($detail,0,500),$cash,$shift['id']??null]);
    }

    public static function entry(int $actor,string $kind,int $ref,string $dr,string $cr,string $amount,string $memo,?string $date=null): void
    {
        if(!isset(self::ACCOUNTS[$dr],self::ACCOUNTS[$cr])||$dr===$cr||!preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D',$amount)){
            throw new DomainException('راجع طرفي القيد والمبلغ.');
        }
        $amount=bcadd($amount,str_starts_with($amount,'-')?'-0.005':'0.005',2);
        if(bccomp($amount,'0',2)===0)return;
        if($amount<0)[$dr,$cr]=[$cr,$dr];
        self::write('INSERT INTO @pops_journal(posted,actor,origin,ref_id,dr,cr,amount,memo) VALUES(?,?,?,?,?,?,?,?)',
            [$date??date('Y-m-d'),$actor,$kind,$ref,$dr,$cr,ltrim($amount,'-'),mb_substr($memo,0,240)]);
    }

    public static function isCash(string $type): bool
    {
        return in_array($type,['Cash','نقد','نقدى','نقدا','نقدًا','نقدي',lang('Sales.cash'),lang('Expenses.cash')],true);
    }

    public static function batches(int $item,int $loc,bool $lock=false): array
    {
        return self::all('SELECT * FROM @pops_lots WHERE item=? AND loc=? ORDER BY expiry,id'.($lock?' FOR UPDATE':''),[$item,$loc]);
    }

    public static function batchIssue(int $item,int $loc,string $qty,string $stock,bool $lock): string
    {
        $lots=self::batches($item,$loc,$lock);
        if(!$lots){
            if(self::one('SELECT expires FROM @pproduct_dates WHERE item_id=? AND expires<=? LIMIT 1',[$item,date('Y-m-d')]))return 'توجد صلاحية منتهية أو تنتهي اليوم. راجع الدفعات قبل البيع.';
            return '';
        }
        $total=$safe='0';
        foreach($lots as $row){
            $total=bcadd($total,$row['qty'],3);
            if($row['expiry']>date('Y-m-d'))$safe=bcadd($safe,$row['qty'],3);
        }
        if(bccomp($stock,$total,3)!==0)return 'الرصيد غير موزع بالكامل على الدفعات. راجع جرد الدفعات.';
        if(bccomp($safe,$qty,3)<0)return 'الكمية الصالحة للبيع غير كافية. المتاح '.(float)$safe;
        return '';
    }

    public static function originalLimit(int $source,int $id,int $loc): string
    {
        $sale=self::one('SELECT SUM(i.quantity_purchased) qty FROM @psales_items i JOIN @psales s ON s.sale_id=i.sale_id WHERE s.sale_status=? AND i.sale_id=? AND i.item_id=? AND i.item_location=?',[COMPLETED,$source,$id,$loc]);
        $used=self::one('SELECT SUM(r.qty) qty FROM @pops_returns r JOIN @psales s ON s.sale_id=r.refund WHERE s.sale_status=? AND r.original=? AND r.item=? AND r.loc=?',[COMPLETED,$source,$id,$loc]);
        return bcsub((string)($sale['qty']??0),(string)($used['qty']??0),3);
    }

    public static function policy(array $cart,bool $refund,int $actor): string
    {
        if(!$cart)return '';
        $rules=self::rules();
        if($rules['shift']&&!self::shift($actor))return 'افتح وردية من مركز الإدارة أولاً.';
        $source=(int)session('ops_original');
        if($refund&&!self::permit($actor,'refund'))return 'لا تملك صلاحية المرتجع.';
        if($refund && $rules['receipt']&&!$source)return 'ابدأ المرتجع بفاتورة البيع الأصلية مثل POS 12.';
        foreach($cart as $r){
            if(!$refund && $rules['margin'] && $r['quantity']>0 && (float)$r['discounted_total']+0.005 < (float)$r['cost_price']*$r['quantity'])return 'السعر بعد الخصم أقل من التكلفة. راجع السعر أو الخصم.';
            if($refund && $source){
                $original=self::all('SELECT item_unit_price,discount,discount_type FROM @psales_items WHERE sale_id=? AND item_id=? AND item_location=?',[$source,$r['item_id'],$r['item_location']]);
                if(isset($r['_desk_source'])&&(int)$r['_desk_source']===$source){
                    $original=self::all('SELECT item_unit_price,discount,discount_type FROM @psales_items WHERE sale_id=? AND item_id=? AND item_location=? AND line=?',[$source,$r['item_id'],$r['item_location'],$r['line']]);
                }
                if(!$original)return 'الصنف غير موجود في الفاتورة الأصلية.';
                foreach($original as $line){
                    if(bccomp((string)$r['price'],$line['item_unit_price'],3)!==0 || bccomp((string)$r['discount'],$line['discount'],3)!==0 || (int)$r['discount_type']!==(int)$line['discount_type'])return 'يجب مطابقة سعر وخصم الفاتورة الأصلية. لا يمكن جمع سطور مختلفة السعر.';
                }
            }
        }
        return '';
    }

    public static function credit(int $customer,string $extra): string
    {
        if($customer<1 || $extra<=0)return '';
        $limit=self::one('SELECT * FROM @pops_limits WHERE person_id=?',[$customer]);
        if(!$limit)return '';
        $balance=self::one("SELECT SUM(IF(entry_type IN ('debit','open_dr','opening_debit'),amount,-amount)) balance FROM @paccount_ledger WHERE party_type='customer' AND person_id=?",[$customer]);
        return bccomp(bcadd((string)($balance['balance']??0),$extra,2),$limit['ceiling'],2)>0?'العملية تتجاوز سقف مديونية العميل. خفّض المبلغ الآجل.':'';
    }

    public static function sale(int $id,int $actor,array $cart,bool $return,int $customer): void
    {
        $shift=self::shift($actor,true);
        if(self::rules()['shift']&&!$shift)throw new DomainException('الوردية مغلقة');
        $origin=(int)session('ops_original');
        $reason=trim((string)service('request')->getPost('ops_reason'));
        $cost=$total=$cash=$paid='0.00';
        foreach($cart as $r){
            $key=[(int)$r['item_id'],(int)$r['item_location']];
            $total=bcadd($total,(string)$r['discounted_total'],6);
            if((int)($r['stock_type']??0)===HAS_STOCK)$cost=bcadd($cost,bcmul((string)$r['cost_price'],(string)$r['quantity'],6),6);
            if($return){
                if($origin)self::write('INSERT INTO @pops_returns(refund,original,item,loc,qty,reason) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE qty=qty+VALUES(qty)',[$id,$origin,...$key,abs($r['quantity']),mb_substr($reason,0,180)]);
                continue;
            }
            $need=(string)$r['quantity'];
            $lots=self::batches($key[0],$key[1],true);
            foreach($lots as $lot){
                if($lot['expiry']<=date('Y-m-d') || $lot['qty']<=0)continue;
                $used=min($need,$lot['qty']);
                self::write('UPDATE @pops_lots SET qty=qty-? WHERE id=?',[$used,$lot['id']]);
                self::event($actor,'صرف دفعة',$id,$r['name'].' · '.$lot['expiry'].' · '.$used);
                $need=bcsub($need,(string)$used,3);
                if($need<=0)break;
            }
            if($lots && $need>0)throw new DomainException('دفعة غير متاحة');
        }
        $tax=(string)(self::one('SELECT SUM(item_tax_amount) tax FROM @psales_items_taxes WHERE sale_id=?',[$id])['tax']??0);
        if(empty(config(\Config\OSPOS::class)->settings['tax_included']))$total=bcadd($total,$tax,6);
        $total=bcadd($total,str_starts_with($total,'-')?'-0.005':'0.005',2);
        $tax=bcadd($tax,str_starts_with($tax,'-')?'-0.005':'0.005',2);
        foreach(self::all('SELECT * FROM @psales_payments WHERE sale_id=?',[$id]) as $p){
            if(in_array($p['payment_type'],[lang('Sales.due'),'Due','آجل','مستحق'],true))continue;
            $val=bcsub((string)$p['payment_amount'],(string)($p['cash_refund']??0),2);
            if(str_starts_with($p['payment_type'],'FX-')){
                if(!preg_match('/^FX-(USD|SAR)-([0-9.]+)-([0-9.]+)$/D',$p['payment_type'],$m)||
                    !self::permit($actor,'fx')||$return||bccomp(bcadd(bcmul($m[2],$m[3],8),'0.005',2),$val,2)!==0)throw new DomainException('راجع سعر الصرف.');
                self::write('INSERT INTO @ppro_fx(sale_id,code,units,rate,base) VALUES(?,?,?,?,?)',[$id,$m[1],$m[2],$m[3],$val]);
                self::entry($actor,'fx',$id,'107','102',$val,'POS '.$id.' '.$p['payment_type']);
            }
            $paid=bcadd($paid,$val,2);
            if(self::isCash($p['payment_type']))$cash=bcadd($cash,$val,2);
        }
        $memo='POS '.$id.($return?' · مرتجع '.($origin?'POS '.$origin:'بدون مرجع').' '.$reason:'');
        self::entry($actor,'sale',$id,'103','401',bcsub($total,$tax,2),$memo);
        self::entry($actor,'sale',$id,'103','203',$tax,$memo);
        self::entry($actor,'sale',$id,'101','103',$cash,$memo);
        self::entry($actor,'sale',$id,'102','103',bcsub($paid,$cash,2),$memo);
        if($customer<=0)self::entry($actor,'sale',$id,'204','103',bcsub($total,$paid,2),$memo);
        self::entry($actor,'sale',$id,'501','104',$cost,$memo);
        self::event($actor,$return?'مرتجع مبيعات':'بيع',$id,$memo.' · '.$total,$cash);
    }



    public static function digits(string $value): string
    {
        return strtr(trim($value),['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٫'=>'.',','=>'.']);
    }
    public static function weight(string $raw,string $unit): string
    {
        $raw=self::digits($raw);
        if($unit==='ton'){
            if(!preg_match('/^\d{1,3}(\.\d{1,6})?$/D',$raw))return '';
            $raw=bcmul($raw,'1000',3);
        }elseif($unit==='mg'){
            if(!preg_match('/^\d{1,12}$/D',$raw)||bcmod($raw,'1000',0)!=='0')return '';
            $raw=bcdiv($raw,'1000000',3);
        }
        if(!preg_match('/^\d{1,9}(\.\d{1,3})?$/D',$raw)||($unit==='gram'&&str_contains($raw,'.')))return '';
        $kg=$unit==='gram'?bcdiv($raw,'1000',3):$raw;
        return $kg>0 && $kg<=999999?$kg:'';
    }
    public static function formatKg($qty): string
    {
        return rtrim(rtrim(number_format((float)$qty,3,'.',''),'0'),'.');
    }
    public static function quote(string $code): string
    {
        if(!in_array($code,['USD','SAR'],true))return '0';
        return (string)(self::one('SELECT rate FROM @pops_rates WHERE code=? ORDER BY id DESC LIMIT 1',[$code])['rate']??'0');
    }
    public static function purchaseMeta(int $id,int $vendor,array $items,string $total,string $paid,string $type): void
    {
        foreach($items as $r){
            if(!empty($r['by_weight']))self::write('INSERT INTO @pbuy_units VALUES(?,?,?)',[$id,$r['line'],$r['item_id']]);
        }
        $first=reset($items);
        if(empty($first['buy_code']))return;
        $currency=$first['buy_code'];$rate=$first['buy_rate'];
        if($vendor<=0||$rate<=0||$total<=0)throw new DomainException('راجع بيانات فاتورة العملة.');
        $foreign=bcadd(bcdiv($total,$rate,8),'0.005',2);
        $base=bcadd($total,'0.005',2);
        $credit=$type===lang('Sales.due');
        if(!$credit&&bccomp($paid,$base,2)!==0)throw new DomainException('سداد العملة كامل أو آجل.');
        self::write('INSERT INTO @pbuy_fx(receiving_id,supplier_id,code,rate,units,base_total,due_base,paid_rate,paid_on) VALUES(?,?,?,?,?,?,?,?,?)',[$id,$vendor,$currency,$rate,$foreign,$base,$credit?$base:0,$credit?null:$rate,$credit?null:date('Y-m-d')]);
    }
    public static function receive(int $id,int $actor,array $items,string $total,string $paid,string $type,int $vendor): void
    {
        self::purchaseMeta($id,$vendor,$items,$total,$paid,$type);
        $expires=service('request')->getPost('ops_expiry')??[];
        foreach($items as $line=>$r){
            $item=(int)$r['item_id'];$loc=(int)$r['item_location'];
            $date=(string)($r['_desk_expiry']??$expires[$line]??'');
            $qty=bcmul((string)$r['quantity'],(string)($r['receiving_quantity']?:1),3);
            if($date!=='' && $qty>0){
                if(!MarketBook::dateOk($date)||$date<=date('Y-m-d'))throw new DomainException('تاريخ الدفعة غير صالح.');
                self::write('INSERT INTO @pops_lots(item,loc,expiry,qty,source_id) VALUES(?,?,?,?,?)',[$item,$loc,$date,$qty,$id]);
                self::write('INSERT IGNORE INTO @pproduct_dates(item_id,expires,lead_days) VALUES(?,?,30)',[$item,$date]);
            }
            if($qty<0 && self::batches($item,$loc,true)){
                $left=ltrim($qty,'-');
                foreach(self::batches($item,$loc) as $lot){
                    if($lot['expiry']!==$date||(isset($r['_desk_source'])&&(int)$lot['source_id']!==(int)$r['_desk_source']))continue;
                    $take=min($left,$lot['qty']);
                    self::write('UPDATE @pops_lots SET qty=qty-? WHERE id=?',[$take,$lot['id']]);
                    $left=bcsub($left,(string)$take,3);
                }
                if($left>0)throw new DomainException('اختر تاريخ الدفعة المردودة وتحقق من رصيدها.');
            }
        }
        $paid=$type===lang('Sales.due')?'0':($total<0?'-':'').ltrim($paid,'-');
        $cash=self::isCash($type);
        $origin=(int)(reset($items)['_desk_source']??0);
        self::event($actor,$total<0?'مرتجع مشتريات':'شراء',$id,'RECV '.$id.($origin?' · من RECV '.$origin:'').' · '.$total,$cash?bcsub('0',$paid,2):'0');
        self::entry($actor,'purchase',$id,'104','201',$total,'RECV '.$id);
        self::entry($actor,'purchase',$id,'201',$cash?'101':'102',$paid,'RECV '.$id);
    }


    public const PERMS=['freight'=>'توزيع تكاليف النقل','freight_pay'=>'سند صرف النقل والمواصلات','refund'=>'مرتجعات المبيعات والمشتريات','discount'=>'خصم يدوي','reprice'=>'تغيير السعر','hold'=>'تعليق الفواتير واستعادتها','due'=>'البيع الآجل','adjust'=>'تسوية سريعة','fx'=>'تحصيل بعملة أجنبية','move'=>'نقل مخزون','expense_edit'=>'تعديل المصروفات وإلغاؤها'];
    public static function permit(int $actor,string $action): bool
    {
        if(model(Employee::class)->isAdmin($actor))return true;
        $r=self::one('SELECT allowed FROM @ppro_acl WHERE employee=? AND action_name=?',[$actor,$action]);
        return isset($r['allowed'])?(bool)$r['allowed']:!in_array($action,['fx','move','expense_edit','freight','freight_pay'],true);
    }
    public static function move(int $actor,int $item,int $src,int $dest,string $qty,string $note): void
    {
        $locations=model(\App\Models\Stock_location::class);
        if(!$note || $src===$dest || !$locations->is_allowed_location($src,'items') || !$locations->is_allowed_location($dest,'items') ||
          !preg_match('/^\d{1,10}(\.\d{1,3})?$/D',$qty)||bccomp($qty,'0',3)<=0 ||
          !self::one('SELECT item_id FROM @pitems WHERE item_id=? AND deleted=0 AND stock_type=0 AND is_serialized=0',[$item]))
            throw new DomainException('راجع الصنف والمخزنين والكمية والبيان.');
        self::write('INSERT IGNORE INTO @pitem_quantities(item_id,location_id,quantity) VALUES(?,?,0)',[$item,$dest]);
        $stock=array_column(self::all('SELECT location_id,quantity FROM @pitem_quantities WHERE item_id=? AND location_id IN (?,?) ORDER BY location_id FOR UPDATE',[$item,$src,$dest]),'quantity','location_id');
        if(!isset($stock[$src],$stock[$dest])||bccomp($stock[$src],$qty,3)<0)throw new DomainException('رصيد المصدر غير كافٍ.');
        $issue=self::batchIssue($item,$src,$qty,$stock[$src],true);
        if($issue)throw new DomainException($issue);
        $lots=self::batches($item,$src,true);
        $other=self::batches($item,$dest,true);
        if($other || $lots){
            $sum='0';foreach($other as $lot)$sum=bcadd($sum,$lot['qty'],3);
            if(!$lots||bccomp($sum,$stock[$dest],3)!==0)throw new DomainException('وزع الرصيد على الدفعات في كلا المخزنين أولاً.');
            $left=$qty;
            foreach($lots as $lot){
                if($lot['expiry']<=date('Y-m-d')||$lot['qty']<=0)continue;
                $take=(string)min($left,$lot['qty']);
                self::write('UPDATE @pops_lots SET qty=qty-? WHERE id=?',[$take,$lot['id']]);
                self::write('INSERT INTO @pops_lots(item,loc,expiry,qty,source_id) VALUES(?,?,?,?,?)',[$item,$dest,$lot['expiry'],$take,$lot['source_id']]);
                $left=bcsub($left,$take,3);
                if($left<=0)break;
            }
            if($left>0)throw new DomainException('لم تكتمل مطابقة الدفعات.');
        }
        foreach([$src=>'-'.$qty,$dest=>$qty] as $loc=>$delta){
            self::write('UPDATE @pitem_quantities SET quantity=quantity+? WHERE item_id=? AND location_id=?',[$delta,$item,$loc]);
            self::write('INSERT INTO @pinventory(trans_items,trans_location,trans_date,trans_user,trans_comment,trans_inventory) VALUES(?,?,NOW(),?,?,?)',[$item,$loc,$actor,"نقل $src إلى $dest · ".$note,$delta]);
        }
        self::write('INSERT INTO @ppro_moves(item,src,dest,qty,actor,moment,note) VALUES(?,?,?,?,?,NOW(),?)',[$item,$src,$dest,$qty,$actor,$note]);
    }

    public static function act(array $p,int $actor,bool $admin): string
    {
        $op=(string)($p['op']??'');
        if(!$admin&&!($op==='move'&&self::permit($actor,'move'))&&!in_array($op,['start','end','arrive','leave'],true))throw new DomainException('هذه العملية للمدير فقط.');
        $nonce=(string)($p['nonce']??'');
        if(!preg_match('/^[a-f0-9]{32}$/D',$nonce))throw new DomainException('أعد فتح الصفحة.');
        $now=date('Y-m-d H:i:s');$amount=trim((string)($p['amount']??'0'));
        if(!MarketBook::money($amount))throw new DomainException('أدخل مبلغاً صحيحاً.');
        $note=trim((string)($p['note']??''));
        if(mb_strlen($note)>160)throw new DomainException('اختصر البيان إلى ١٦٠ حرفاً.');
        $ref=(int)($p['ref']??0);
        $db=db_connect();
        $db->transBegin();
        try{
            if(self::one('SELECT nonce FROM @pops_once WHERE nonce=?',[$nonce]))throw new DomainException('تم تسجيل الطلب من قبل.');
            self::write('INSERT INTO @pops_once VALUES(?)',[$nonce]);
            $shift=self::shift($actor,true);
            $detail=$note;
            switch($op){

                case 'permission':
                    if(!self::one('SELECT person_id FROM @pemployees WHERE person_id=? AND deleted=0',[$ref]))throw new DomainException('اختر موظفاً.');
                    $key=(string)($p['perm']??'');
                    if(!isset(self::PERMS[$key])||model(Employee::class)->isAdmin($ref))throw new DomainException('اختر موظفاً غير مدير وصلاحية صحيحة.');
                    $allowed=(int)!empty($p['allow']);
                    self::write('INSERT INTO @ppro_acl VALUES(?,?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)',[$ref,$key,$allowed]);
                    $label='تعديل صلاحية';$detail=self::PERMS[$key].($allowed?' · سماح':' · منع');break;
                case 'lock':
                    $end=(string)($p['period']??'');
                    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$end)||!$note||($p['confirm']??'')!==$end)throw new DomainException('راجع الفترة والتأكيد والبيان.');
                    $end=date('Y-m-t',strtotime($end.'-01'));
                    $last=self::one('SELECT until_day FROM @ppro_locks ORDER BY until_day DESC LIMIT 1 FOR UPDATE');
                    if($end>=date('Y-m-d')||$end<=($last['until_day']??'1900-01-01'))throw new DomainException('اختر فترة منتهية لم تُقفل بعد.');
                    if(self::one('SELECT id FROM @pops_shifts WHERE closed IS NULL AND DATE(opened)<=?',[$end]))throw new DomainException('أغلق الورديات القديمة أولاً.');
                    self::write('INSERT INTO @ppro_locks(until_day,actor,moment,note) VALUES(?,?,?,?)',[$end,$actor,$now,$note]);
                    $label='قفل الفترة';$detail=$end.' · '.$note;break;
                case 'branch':
                    $key=strtoupper(trim((string)($p['code']??'')));
                    if(!preg_match('/^[A-Z0-9_-]{1,16}$/D',$key)||!$note||mb_strlen($note)>100||!model(\App\Models\Stock_location::class)->is_allowed_location($ref,'items'))throw new DomainException('راجع رمز الفرع واسمه ومخزنه.');
                    if(self::one('SELECT code FROM @ppro_branches WHERE code=? OR loc=?',[$key,$ref]))throw new DomainException('الرمز أو الموقع مرتبط بفرع مسبقاً.');
                    self::write('INSERT INTO @ppro_branches VALUES(?,?,?)',[$key,$note,$ref]);
                    $label='ربط فرع';break;
                case 'move':
                    self::move($actor,$ref,(int)$p['src'],(int)$p['dest'],(string)$p['qty'],$note);
                    $label='تحويل مخزون';$detail=$p['src'].' ← '.$p['dest'].' · '.$p['qty'].' · '.$note;break;
                case 'vendorfx':
                    $fx=self::one('SELECT * FROM @pbuy_fx WHERE receiving_id=? AND due_base>0 FOR UPDATE',[$ref]);
                    $rate=self::digits((string)($p['rate']??''));
                    if(!$fx||!preg_match('/^\d{1,8}(\.\d{1,6})?$/D',$rate)||$rate<=0||($p['confirm']??'')!=='yes')throw new DomainException('راجع الفاتورة وسعر السداد وأكّد عدم سدادها مسبقاً.');
                    $base=$fx['due_base'];
                    $actual=bcadd(bcmul($fx['units'],$rate,8),'0.005',2);
                    if($actual<=0)throw new DomainException('قيمة التحويل غير صالحة.');
                    $diff=bcsub($actual,$base,2);
                    $vendor=(int)$fx['supplier_id'];
                    $balance=self::one("SELECT COALESCE(SUM(IF(entry_type IN ('credit','open_cr','opening_credit'),amount,-amount)),0) debt FROM @paccount_ledger WHERE party_type='supplier' AND person_id=? FOR UPDATE",[$vendor]);
                    if(bccomp($balance['debt'],$base,2)<0)throw new DomainException('الرصيد أقل من الدين. راجع الدفعات والمرتجعات.');
                    $label='سداد مورد بتحويل بنكي';$detail='RECV '.$ref.' · '.$fx['units'].' '.$fx['code'].' × '.$rate.' = '.$actual.' · فرق '.$diff;
                    $saved=model(\App\Models\Account_ledger::class)->insert(['source_type'=>'vendorfx','source_id'=>$ref,'source_key'=>'bank:'.$ref,'person_id'=>$vendor,'party_type'=>'supplier','transaction_date'=>date('Y-m-d'),'entry_type'=>'debit','amount'=>$base,'reference'=>'RECV '.$ref,'description'=>$detail,'employee_id'=>$actor,'created_at'=>$now]);
                    if(!$saved)throw new DomainException('تعذر تسجيل سداد المورد.');
                    self::entry($actor,'vendorfx',$ref,'201','102',$base,$detail);
                    self::entry($actor,'vendorfx',$ref,$diff<0?'404':'506','102',$diff,$detail);
                    self::write('UPDATE @pbuy_fx SET paid_rate=?,difference=?,paid_on=?,due_base=0 WHERE receiving_id=?',[$rate,$diff,date('Y-m-d'),$ref]);
                    break;
                case 'settlefx':
                    $code=(string)$p['code'];$rate=trim((string)$p['rate']);
                    $fx=self::one('SELECT * FROM @ppro_fx WHERE sale_id=? AND code=? AND settled IS NULL FOR UPDATE',[$ref,$code]);
                    if(!$fx||!preg_match('/^\d{1,7}(\.\d{1,6})?$/D',$rate)||$rate<=0)throw new DomainException('راجع الدفعة وسعر التحويل الفعلي.');
                    $real=bcadd(bcmul($fx['units'],$rate,8),'0.005',2);
                    $diff=bcsub($real,$fx['base'],2);
                    self::write('UPDATE @ppro_fx SET settled=?,difference=? WHERE sale_id=? AND code=?',[$rate,$diff,$ref,$code]);
                    $label='تحويل محفظة عملة';$detail=$code.' '.$rate.' · '.$diff;
                    self::entry($actor,'fx',$ref,'102','107',$fx['base'],$detail);
                    self::entry($actor,'fx',$ref,'102',$diff<0?'506':'404',$diff,$detail);break;
                case 'arrive':
                    if(self::one('SELECT id FROM @pops_attendance WHERE active=?',[$actor]))throw new DomainException('الحضور مسجل.');
                    self::write('INSERT INTO @pops_attendance(employee,active,started) VALUES(?,?,?)',[$actor,$actor,$now]);
                    $label='حضور';break;
                case 'leave':
                    self::write('UPDATE @pops_attendance SET ended=?,active=NULL WHERE active=?',[$now,$actor]);
                    if(!$db->affectedRows())throw new DomainException('لا يوجد حضور مفتوح.');
                    $label='انصراف';break;
                case 'start':
                    if($shift)throw new DomainException('الوردية مفتوحة بالفعل.');
                    self::write('INSERT INTO @pops_shifts(employee,active,opened,opening) VALUES(?,?,?,?)',[$actor,$actor,$now,$amount]);
                    $label='فتح وردية';$detail=$amount;break;
                case 'end':
                    if(!$shift||$ref!==(int)$shift['id'])throw new DomainException('راجع الوردية الحالية.');
                    $net=self::one('SELECT COALESCE(SUM(cash),0) net FROM @pops_events WHERE shift_id=?',[$ref])['net'];
                    $expected=bcadd($shift['opening'],$net,2);
                    self::write('UPDATE @pops_shifts SET active=NULL,closed=?,expected=?,counted=?,note=? WHERE id=?',[$now,$expected,$amount,$note,$ref]);
                    $label='إغلاق وردية';$detail='المتوقع '.$expected.' · الفعلي '.$amount.' · '.$note;break;
                case 'rules':
                    foreach(['shift','receipt','margin','approval'] as $key)self::write('UPDATE @pops_rules SET setting=? WHERE rule_name=?',[isset($p[$key])?'1':'0',$key]);
                    $label='سياسات التشغيل';$detail=json_encode(self::rules());break;
                case 'credit':
                    if(!self::one('SELECT person_id FROM @pcustomers WHERE person_id=? AND deleted=0',[$ref]))throw new DomainException('اختر عميلاً.');
                    $days=(int)$p['days'];
                    if($days<1||$days>3650)throw new DomainException('مهلة غير صالحة.');
                    self::write('REPLACE INTO @pops_limits VALUES(?,?,?)',[$ref,$amount,$days]);
                    $label='سقف دين';$detail=$amount.' · '.$days.' يوم';break;
                case 'rate':
                    $rate=(string)$p['rate'];$code=(string)$p['code'];
                    if(!in_array($code,['USD','SAR'],true)||!preg_match('/^\d{1,10}(\.\d{1,6})?$/D',$rate)||$rate<=0)throw new DomainException('راجع العملة وسعر الصرف.');
                    self::write('INSERT INTO @pops_rates(code,rate,moment,actor) VALUES(?,?,?,?)',[$code,$rate,$now,$actor]);
                    $label='تحديث سعر الصرف';$detail=$code.' · '.$rate;break;
                case 'journal':
                    $dr=$p['dr'];$cr=$p['cr'];
                    if(!isset(self::ACCOUNTS[$dr],self::ACCOUNTS[$cr])||$dr===$cr||!$note||$amount<=0)throw new DomainException('راجع المبلغ والبيان والحسابين.');
                    if($dr==='206'||$cr==='206')throw new DomainException('استخدم حساب النقل والمواصلات في المشتريات.');
                    if($dr==='101'||$cr==='101')throw new DomainException('سجل النقد في شاشة الصندوق.');
                    self::entry($actor,'manual',0,$dr,$cr,$amount,$note);
                    $label='قيد يدوي';$detail=$note.' · '.$amount;break;
                case 'offer':
                    $start=(string)$p['start'];$end=(string)$p['end'];$min=(int)$p['min'];
                    $product=self::one('SELECT * FROM @pitems WHERE item_id=? AND deleted=0',[$ref]);
                    if(!$product||$amount<=0||$min<1||!MarketBook::dateOk($start)||!MarketBook::dateOk($end)||$end<$start||$amount<$product['cost_price'])throw new DomainException('راجع الصنف والفترة والحد الأدنى وسعر التكلفة.');
                    self::write('REPLACE INTO @pops_offers VALUES(?,?,?,?,?)',[$ref,$amount,$min,$start,$end]);
                    $label='عرض سعر';$detail=$amount.' · '.$start.' — '.$end;break;
                case 'lot':
                    $loc=(int)$p['loc'];$date=(string)$p['expiry'];$qty=(string)$p['qty'];
                    if(!model(\App\Models\Stock_location::class)->is_allowed_location($loc,'items')||!MarketBook::dateOk($date)||!preg_match('/^\d{1,10}(\.\d{1,3})?$/D',$qty)||!$note)throw new DomainException('راجع الكمية والتاريخ والمخزن والسبب.');
                    $stock=self::one('SELECT quantity FROM @pitem_quantities WHERE item_id=? AND location_id=? FOR UPDATE',[$ref,$loc]);
                    if(!$stock)throw new DomainException('لا يوجد رصيد في هذا المخزن.');
                    $old=$other='0';
                    foreach(self::batches($ref,$loc,true) as $lot){
                        if($lot['expiry']===$date)$old=bcadd($old,$lot['qty'],3);else $other=bcadd($other,$lot['qty'],3);
                    }
                    if($qty>$old && bccomp(bcadd($other,$qty,3),$stock['quantity'],3)>0)throw new DomainException('مجموع الدفعات أكبر من المخزون.');
                    self::write('UPDATE @pops_lots SET qty=0 WHERE item=? AND loc=? AND expiry=?',[$ref,$loc,$date]);
                    if($qty>0){
                        self::write('INSERT INTO @pops_lots(item,loc,expiry,qty) VALUES(?,?,?,?)',[$ref,$loc,$date,$qty]);
                        self::write('INSERT IGNORE INTO @pproduct_dates(item_id,expires,lead_days) VALUES(?,?,30)',[$ref,$date]);
                    }
                    $label='جرد دفعة';$detail=$date.' · '.$old.' ← '.$qty.' · '.$note;break;
                default:throw new DomainException('العملية غير معروفة.');
            }
            self::event($actor,$label,$ref,$detail);
            if(!$db->transStatus()||!$db->transCommit())throw new RuntimeException();
            return 'تم حفظ العملية بنجاح.';
        }catch(Throwable $e){$db->transRollback();throw $e;}
    }
}
