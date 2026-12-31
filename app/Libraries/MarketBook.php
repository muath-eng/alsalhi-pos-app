<?php
namespace App\Libraries;
use Config\OSPOS;
final class MarketBook
{
    public const TYPES = [
        'collection'=>['قبض نقدي من العميل','customer','credit',1],
        'refund'=>['رد نقدي للعميل','customer','debit',-1],
        'settle'=>['سداد نقدي للمورد','supplier','debit',-1],
        'vendor_in'=>['استرداد نقدي من المورد','supplier','credit',1],
        'advance'=>['سلفة نقدية','employee','debit',-1],
        'salary'=>['استحقاق راتب','employee','credit',0],
        'salary_paid'=>['صرف راتب نقدًا','employee','debit',-1],
        'deduction'=>['خصم من المستحقات','employee','debit',0],
        'repay'=>['تحصيل سلفة نقدًا','employee','credit',1],
        'bonus'=>['مكافأة مستحقة','employee','credit',0],
        'cust_return'=>['مرتجع عميل يدوي دون مخزون','customer','credit',0],
        'supp_return'=>['مرتجع مورد يدوي دون مخزون','supplier','debit',0],
        'cust_disc'=>['خصم للعميل','customer','credit',0],
        'supp_disc'=>['خصم من المورد','supplier','debit',0],
    ];
    public const CASH = ['income'=>'إيراد نقدي آخر','in'=>'إيداع غير إيرادي','out'=>'سحب غير مصروفي'];
    public static function dateOk(string $d): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d) && checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)$d);
    }
    public static function money(string $v): bool
    {
        return (bool)preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/D',$v);
    }
    public static function report(string $a,string $b): array
    {
        $db=db_connect();
        $p=$db->getPrefix();
        $query=static fn($sql,$params)=>$db->query($sql,$params)->getResultArray();
        $period=[$a.' 00:00:00',date('Y-m-d',strtotime($b.' +1 day')).' 00:00:00'];
        $completed=(int)COMPLETED;
        $pct=(int)PERCENT;
        $sold=$query("SELECT COALESCE(SUM(i.quantity_purchased*(i.item_unit_price-i.item_cost_price)),0) gross_before_discount,
           COALESCE(SUM(i.quantity_purchased*i.item_cost_price),0) cost,
           COALESCE(SUM(i.quantity_purchased*i.item_unit_price-CASE WHEN i.discount_type=$pct THEN ROUND(i.quantity_purchased*i.item_unit_price*i.discount/100,2) ELSE i.quantity_purchased*i.discount END),0) revenue
           FROM {$p}sales_items i JOIN {$p}sales s ON s.sale_id=i.sale_id WHERE s.sale_status=$completed AND s.sale_time>=? AND s.sale_time<?",$period)[0];
        $tax=0;
        if(!empty(config(OSPOS::class)->settings['tax_included'])){
            $tax=$query("SELECT COALESCE(SUM(t.item_tax_amount),0) tax FROM {$p}sales_items_taxes t JOIN {$p}sales s ON s.sale_id=t.sale_id WHERE s.sale_status=$completed AND s.sale_time>=? AND s.sale_time<?",$period)[0]['tax'];
        }
        $sold['revenue']=bcsub($sold['revenue'],$tax,2);
        $cashNames=array_unique(['Cash','نقدى','نقدي','نقدا','نقدًا',lang('Sales.cash'),lang('Expenses.cash')]);
        $cash=implode(',',array_map(static fn($x)=>$db->escape($x),$cashNames));
        $payments=$query("SELECT s.sale_time dt,s.sale_id id,SUM(t.payment_amount-COALESCE(t.cash_refund,0)) val FROM {$p}sales_payments t JOIN {$p}sales s ON s.sale_id=t.sale_id WHERE s.sale_status=$completed AND s.sale_time>=? AND s.sale_time<? AND t.payment_type IN ($cash) GROUP BY s.sale_id,s.sale_time",$period);
        $buys=$query("SELECT r.receiving_time dt,r.receiving_id id,MAX(CASE WHEN r.payment_type IN ($cash) THEN r.amount_tendered ELSE 0 END) tender,
          SUM(i.quantity_purchased*COALESCE(NULLIF(i.receiving_quantity,0),1)*i.item_unit_price*(1-IF(i.discount_type=$pct,i.discount/100,0))-IF(i.discount_type=$pct,0,SIGN(i.quantity_purchased)*i.discount)) total
          FROM {$p}receivings r JOIN {$p}receivings_items i ON i.receiving_id=r.receiving_id WHERE r.receiving_time>=? AND r.receiving_time<? AND r.payment_type IS NOT NULL GROUP BY r.receiving_id,r.receiving_time",$period);
        $expenses=$query("SELECT date dt,expense_id id,amount,description,IF(payment_type IN ($cash) OR payment_type IS NULL,amount,0) paid FROM {$p}expenses WHERE deleted=0 AND date>=? AND date<?",$period);
        $entries=$query("SELECT l.transaction_date dt,l.ledger_id id,l.amount,l.source_type,CONCAT_WS(' ',p.first_name,p.last_name) person FROM {$p}account_ledger l JOIN {$p}people p ON p.person_id=l.person_id WHERE l.transaction_date BETWEEN ? AND ? AND l.source_type IS NOT NULL AND l.source_type NOT IN ('sale','receiving')",[$a,$b]);
        $other=$query("SELECT * FROM {$p}market_journal WHERE day_key BETWEEN ? AND ? ORDER BY id DESC",[$a,$b]);
        $debts=$query("SELECT l.party_type,l.person_id,MAX(CONCAT_WS(' ',p.first_name,p.last_name)) person,SUM(IF(l.entry_type IN ('debit','open_dr','opening_debit'),l.amount,-l.amount)) balance FROM {$p}account_ledger l JOIN {$p}people p ON p.person_id=l.person_id WHERE l.transaction_date<=? GROUP BY l.party_type,l.person_id HAVING balance<>0 ORDER BY l.party_type,person",[$b]);
        $rows=[]; $close=[]; $in=$out=$purchase=$spend=$income=$payroll=$discounts='0.00';
        $move=static function($dt,$label,$v)use(&$rows,&$in,&$out){
            if(bccomp((string)$v,'0',2)===0)return;
            $rows[]=[$dt,$label,$v];
            if($v>0)$in=bcadd($in,$v,2);else $out=bcsub($out,$v,2);
        };
        foreach($payments as $r)$move($r['dt'],($r['val']<0?'مرتجع بيع ':'بيع ').$r['id'],$r['val']);
        foreach($buys as $r){
            $purchase=bcadd($purchase,$r['total'],2);
            $move($r['dt'],($r['total']<0?'مرتجع شراء ':'شراء ').$r['id'],$r['total']<0?$r['tender']:bcsub('0',$r['tender'],2));
        }
        $freight = $query("SELECT moment dt,detail,cash FROM {$p}ops_events WHERE kind='سند صرف نقل' AND moment>=? AND moment<?",$period);
        foreach ($freight as $r) $move($r['dt'],'صرف نقل '.substr($r['detail'],0,19),$r['cash']);
        foreach($expenses as $r){
            $spend=bcadd($spend,$r['amount'],2);
            $move($r['dt'],'مصروف '.$r['id'].' '.$r['description'],bcsub('0',$r['paid'],2));
        }
        foreach($entries as $r){
            $k=$r['source_type'];
            if(!isset(self::TYPES[$k]))continue;
            $move($r['dt'],self::TYPES[$k][0].' · '.$r['person'],bcmul($r['amount'],(string)self::TYPES[$k][3],2));
            if(in_array($k,['bonus','salary'],true))$payroll=bcadd($payroll,$r['amount'],2);
            if($k==='deduction')$payroll=bcsub($payroll,$r['amount'],2);
            if($k==='cust_disc')$discounts=bcadd($discounts,$r['amount'],2);
            if($k==='supp_disc')$discounts=bcsub($discounts,$r['amount'],2);
        }
        foreach($other as $r){
            if($r['kind']==='close'){$close[]=$r;continue;}
            if($r['kind']==='income')$income=bcadd($income,$r['amount'],2);
            $move($r['day_key'],self::CASH[$r['kind']].' · '.$r['note'],$r['kind']==='out'?bcsub('0',$r['amount'],2):$r['amount']);
        }
        usort($rows,static fn($x,$y)=>strcmp($x[0],$y[0]));
        $net=bcsub($in,$out,2);
        $gross=bcsub($sold['revenue'],$sold['cost'],2);
        $profit=bcsub(bcsub(bcsub(bcadd($gross,$income,2),$payroll,2),$spend,2),$discounts,2);
        return compact('sold','purchase','spend','income','payroll','discounts','gross','profit','rows','debts','in','out','net','close');
    }

    public static function previousCash(string $a): array
    {
        $last=db_connect()->table('market_journal')->where('kind','close')->where('day_key <=',$a)->orderBy('day_key','DESC')->orderBy('id','DESC')->get(1)->getRowArray();
        if($last && $last['day_key']===$a) return ['previous'=>bcadd($last['opening'],'0',2),'openingSource'=>'الرصيد السابق من افتتاح أول يوم في الكشف'];
        $start=$last?date('Y-m-d',strtotime($last['day_key'].' +1 day')):'1000-01-01';
        $previous=$last?$last['amount']:'0.00';
        if($start<$a){
            $before=self::report($start,date('Y-m-d',strtotime($a.' -1 day')));
            $previous=bcadd($previous,$before['net'],2);
        }
        return ['previous'=>bcadd($previous,'0',2),'openingSource'=>$last?'من الإغلاق الفعلي بتاريخ '.$last['day_key'].' مع صافي الحركات اللاحقة قبل الفترة':'لا يوجد إغلاق سابق، احتُسب الرصيد من صافي الحركات السابقة بدءًا من صفر'];
    }


}
