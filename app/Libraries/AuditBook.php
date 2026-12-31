<?php
namespace App\Libraries;

use App\Libraries\StoreOps as Ops;

final class AuditBook
{
    public const PAGE=100;
    public static function read(string $from,string $to,string $account,int $page):array
    {
        if(!MarketBook::dateOk($from)||!MarketBook::dateOk($to)||$to<$from)throw new \DomainException('راجع الفترة.');
        if(!isset(Ops::ACCOUNTS[$account]))$account='';
        $codes=Ops::ACCOUNTS;$b=[];$checks=[];$debits=$credits='0.00';
        foreach($codes as $k=>$title)$b[$k]=[$k,$title,'0.00','0.00','0.00','0.00','0.00'];
        $groups=Ops::all('SELECT dr,cr,SUM(CASE WHEN posted<? THEN amount ELSE 0 END) AS prior_amount,
            SUM(CASE WHEN posted>=? THEN amount ELSE 0 END) AS movement,
            SUM(CASE WHEN amount<=0 OR dr=cr THEN 1 ELSE 0 END) AS invalid_lines
            FROM @pops_journal WHERE posted<=? GROUP BY dr,cr',[$from,$from,$to]);
        $bad=0;
        foreach($groups as $g){
            $dr=$g['dr'];$cr=$g['cr'];$m=(string)$g['movement'];$op=(string)$g['prior_amount'];
            $bad+=(int)$g['invalid_lines'];
            if(isset($b[$dr])){
                $b[$dr][2]=bcadd($b[$dr][2],$m,2);
                $b[$dr][5]=bcadd($b[$dr][5],$op,2);
                $debits=bcadd($debits,$m,2);
            }else $bad++;
            if(isset($b[$cr])){
                $b[$cr][3]=bcadd($b[$cr][3],$m,2);
                $b[$cr][5]=bcsub($b[$cr][5],$op,2);
                $credits=bcadd($credits,$m,2);
            }else $bad++;
        }
        $opening=$closing='0.00';$trial=[];
        foreach($b as $id=>&$v){
            $v[4]=bcsub($v[2],$v[3],2);$v[6]=bcadd($v[5],$v[4],2);
            $opening=bcadd($opening,$v[5],2);$closing=bcadd($closing,$v[6],2);
            $trial[]=[$v[0],$v[1],$v[5],$v[2],$v[3],$v[6]];
        }
        unset($v);
        $trial[]=['','المجموع',$opening,$debits,$credits,$closing];
        $ok=$bad===0&&bccomp($debits,$credits,2)===0&&bccomp($opening,'0',2)===0&&bccomp($closing,'0',2)===0;
        $cond='posted BETWEEN ? AND ?';$args=[$from,$to];
        if($account!==''){$cond.=' AND (dr=? OR cr=?)';array_push($args,$account,$account);}
        $count=(int)Ops::one("SELECT COUNT(*) AS n FROM @pops_journal WHERE $cond",$args)['n'];
        $pages=max(1,(int)ceil($count/self::PAGE));$page=min($pages,max(1,$page));$skip=($page-1)*self::PAGE;
        $criteria="FROM @pops_journal WHERE $cond ORDER BY posted,id";
        $running=$account===''?'0':$b[$account][5];
        if($account!==''&&$skip){
            $carry=Ops::one("SELECT SUM(CASE WHEN dr=? THEN amount ELSE -amount END) AS carry FROM (SELECT dr,amount $criteria LIMIT $skip) AS prev",[$account,...$args]);
            $running=bcadd($running,(string)($carry['carry']??0),2);
        }
        $lines=Ops::all("SELECT id,posted,dr,cr,amount,actor,origin,ref_id,memo $criteria LIMIT ".self::PAGE." OFFSET $skip",$args);
        $source=['sale'=>'POS','purchase'=>'RECV','expense'=>'مصروف','ledger'=>'دفتر','cash'=>'صندوق','manual'=>'يدوي','fx'=>'صرف','stock'=>'مخزون','adjust'=>'تسوية'];
        $rows=[];
        foreach($lines as $r){
            $ref=($source[$r['origin']]??$r['origin']).' '.($r['ref_id']?:'#'.$r['id']);
            $row=[$r['id'],$r['posted'],$ref,$r['actor'],$r['memo']];
            if($account===''){
                $row[]=$codes[$r['dr']]??'مجهول '.$r['dr'];$row[]=$codes[$r['cr']]??'مجهول '.$r['cr'];$row[]=$r['amount'];
            }else{
                $debit=$account===(string)$r['dr'];
                $running=$debit?bcadd($running,$r['amount'],2):bcsub($running,$r['amount'],2);
                $other=$debit?$r['cr']:$r['dr'];
                $row[]=$codes[$other]??'مجهول';$row[]=$debit?$r['amount']:'—';$row[]=$debit?'—':$r['amount'];$row[]=$running;
            }
            $rows[]=$row;
        }
        $parts=array_column(Ops::all("SELECT party_type,SUM(CASE WHEN entry_type IN ('debit','open_dr','opening_debit') THEN amount ELSE -amount END) AS balance
          FROM @paccount_ledger WHERE transaction_date<=? GROUP BY party_type",[$to]),'balance','party_type');
        $check=static function(string $label,$a,$c)use(&$checks){
            $a=bcadd((string)($a??0),'0',2);$c=bcadd((string)($c??0),'0',2);
            $checks[]=[$label,$a,$c,bcsub($a,$c,2)];
        };
        $check('العملاء',$b[103][6],$parts['customer']??0);
        $check('الموردون',$b[201][6],$parts['supplier']??0);
        $check('الموظفون والسلف',bcadd($b[105][6],$b[202][6],2),$parts['employee']??0);
        $end=date('Y-m-d',strtotime($to.' +1 day'));
        $cash=Ops::one('SELECT SUM(cash) AS cash FROM @pops_events WHERE moment>=? AND moment<?',[$from.' 00:00:00',$end.' 00:00:00']);
        $check('حركة النقد خلال الفترة مقابل سجل العمليات',$b[101][4],$cash['cash']??0);
        if($to===date('Y-m-d')){
            $stock=Ops::one('SELECT ROUND(SUM(q.quantity*i.cost_price),2) AS cost FROM @pitem_quantities q JOIN @pitems i ON i.item_id=q.item_id WHERE i.stock_type=0 AND i.deleted=0');
            $check('المخزون مقابل التكلفة الحالية التقريبية',$b[104][6],$stock['cost']??0);
        }
        return compact('ok','bad','trial','b','checks','rows','page','pages','account','count','opening','closing','debits','credits');
    }
}
