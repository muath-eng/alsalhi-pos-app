<?php
namespace App\Libraries;

use DomainException;

/** Allocation is in base currency. Supplier lines and payments stay untouched. */
final class PurchaseCosts
{
    public const TYPES = ['transport'=>'نقل', 'loading'=>'تحميل', 'unloading'=>'تنزيل', 'other'=>'نقل آخر'];
    public const METHODS = ['value'=>'القيمة بعد الخصم', 'quantity'=>'الكمية بوحدات المخزون', 'weight'=>'الوزن بالكيلو', 'manual'=>'يدوي'];

    private static function number(mixed $input, int $scale = 2): string
    {
        if (!is_string($input)) throw new DomainException('تحقق من القيم المدخلة.');
        $v = StoreOps::digits($input);
        if ($v === '') return '0';
        if (!preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,'.$scale.'})?$/D', $v))
            throw new DomainException("أدخل رقماً موجباً دون فواصل الآلاف وبحد أقصى $scale منازل عشرية.");
        return $v;
    }

    public static function unitCost(string $value, string $quantity): string
    {
        return bcadd(bcdiv($value, $quantity, 3), '0.005', 2);
    }

    public static function calculate(array $cart, array $input, Receiving_lib $lib): array
    {
        $total = '0.00';
        $parts = [];
        foreach (self::TYPES as $key=>$label) {
            $n = self::number($input[$key] ?? '');
            if (bccomp($n,'0',2)>0) $parts[] = $label.' '.$n;
            $total = bcadd($total,$n,2);
        }
        if (!$parts) return [];
        $method = $input['method'] ?? 'value';
        if (!is_string($method) || !isset(self::METHODS[$method]) || !$cart)
            throw new DomainException('اختر طريقة التوزيع وراجع الفاتورة.');
        $rows = $basis = [];
        $sum = '0';
        $goods = '0.00';
        foreach ($cart as $k=>$r) {
            $qty = bcmul((string)$r['quantity'],(string)$r['receiving_quantity'],3);
            $net = $lib->get_item_total($r['quantity'],$r['price'],$r['discount'],$r['discount_type'],$r['receiving_quantity']);
            if ($qty<=0 || $net<0) throw new DomainException('راجع كمية الصنف والخصم قبل التوزيع.');
            $base = match($method) {
                'quantity'=>$qty,
                'weight'=>self::number($input['kg'][$k]??'',3),
                'manual'=>self::number($input['amount'][$k]??''),
                'value'=>$net
            };
            if ($method==='weight' && $base<=0) throw new DomainException('أدخل الوزن الإجمالي لكل سطر بالكيلو.');
            $basis[$k] = bcmul($base,'1000',0);
            $sum = bcadd($sum,$basis[$k],0);
            $goods = bcadd($goods,$net,2);
            $rows[$k] = compact('qty','net','base');
        }
        if ($method==='manual' && bccomp($sum,bcmul($total,'1000',0),0)!==0)
            throw new DomainException('يجب أن يساوي مجموع التوزيع اليدوي إجمالي المصاريف '.$total);
        if ($sum==='0') throw new DomainException('أساس التوزيع صفر. اختر طريقة أخرى.');
        // Largest remainder, stable in cart order even for tied fractional cents.
        $left = $cents = bcmul($total,'100',0);
        $remainders = [];
        foreach ($basis as $k=>$b) {
            $product = bcmul($cents,$b,0);
            $shares[$k] = bcdiv($product,$sum,0);
            $left = bcsub($left,$shares[$k],0);
            $remainders[$k] = bcmod($product,$sum,0);
        }
        uasort($remainders,static fn($a,$b)=>bccomp($b,$a,0));
        foreach ($remainders as $k=>$_) {
            if ($left==='0') break;
            $shares[$k]=bcadd($shares[$k],'1',0);
            $left=bcsub($left,'1',0);
        }
        foreach ($rows as $k=>$r) {
            $fee = bcdiv($shares[$k],'100',2);
            $value = bcadd($r['net'],$fee,2);
            $unit = self::unitCost($value,$r['qty']);
            $rows[$k] += compact('fee','value','unit');
        }
        $detail = implode('، ',$parts).' · '.self::METHODS[$method];
        $grand = bcadd($goods,$total,2);
        return compact('rows','total','detail','grand');
    }

    /** Called after all quantities have been inserted in the receiving transaction.
     * Group repeated SKUs before rounding, including stock at other active locations. */
    public static function post(int $id,int $actor,array $cart,array $plan,bool $average): void
    {
        $groups = [];
        foreach ($plan['rows'] as $k=>$row) {
            $sku = (int)$cart[$k]['item_id'];
            $groups[$sku]['qty'] = bcadd($groups[$sku]['qty']??'0',$row['qty'],3);
            $groups[$sku]['value'] = bcadd($groups[$sku]['value']??'0',$row['value'],2);
            $memo = 'RECV '.$id.' · سطر '.$cart[$k]['line'].' · '.$cart[$k]['name'].' · أساس '.$row['base'];
            StoreOps::entry($actor,'freight',$id,'104','206',$row['fee'],$memo);
        }
        ksort($groups);
        foreach ($groups as $sku=>$group) {
            $item = StoreOps::one('SELECT cost_price FROM @pitems WHERE item_id=? FOR UPDATE',[$sku]);
            if (!$item) throw new DomainException('تعذر تحديد الصنف.');
            $qty = $group['qty'];
            $value = $group['value'];
            if ($average) {
                $stock = '0';
                foreach (StoreOps::all('SELECT q.quantity FROM @pitem_quantities q JOIN @pstock_locations s ON s.location_id=q.location_id WHERE q.item_id=? AND s.deleted=0 FOR UPDATE',[$sku]) as $r)
                    $stock = bcadd($stock,(string)$r['quantity'],3);
                $old = bcsub($stock,$qty,3);
                if ($old>0) {
                    $value = bcadd($value,bcmul($old,(string)$item['cost_price'],6),6);
                    $qty = $stock;
                }
            }
            $cost = self::unitCost($value,$qty);
            StoreOps::write('UPDATE @pitems SET cost_price=? WHERE item_id=?',[$cost,$sku]);
            $saved = StoreOps::one('SELECT cost_price FROM @pitems WHERE item_id=? FOR UPDATE',[$sku]);
            if (bccomp((string)$saved['cost_price'],$cost,2)!==0) throw new DomainException('تكلفة خارج النطاق.');
        }
        StoreOps::event($actor,'استحقاق نقل',$id,$plan['detail']);
    }

    public static function recorded(int $id): array
    {
        return StoreOps::one("SELECT e.detail, (SELECT SUM(j.amount) FROM @pops_journal j
            WHERE j.origin='freight' AND j.ref_id=e.ref_id) AS fee
            FROM @pops_events e WHERE e.ref_id=? AND e.kind=? LIMIT 1",[$id,'استحقاق نقل']);
    }

    public static function balances(): array
    {
        return StoreOps::all("SELECT ref_id, MIN(posted) AS day,
            SUM(CASE WHEN origin='freight' THEN amount ELSE 0 END) AS accrued,
            SUM(CASE WHEN origin='freight_pay' THEN amount ELSE 0 END) AS paid
            FROM @pops_journal WHERE origin IN ('freight','freight_pay')
            GROUP BY ref_id ORDER BY ref_id DESC");
    }

    public static function pay(int $actor,int $id,string $raw,string $person,string $nonce): string
    {
        if (!StoreOps::permit($actor,'freight_pay')) throw new DomainException('لا تملك صلاحية صرف النقل.');
        $amount=self::number($raw);
        $person=trim($person);
        if ($amount<=0 || $id<=0 || $person==='' || mb_strlen($person)>80)
            throw new DomainException('راجع الفاتورة واسم المستلم ومبلغ الصرف.');
        $db=db_connect();
        if (!$db->transBegin()) throw new \RuntimeException('Transaction error');
        try {
            RegisterGuard::claim($nonce);
            $shift=StoreOps::shift($actor,true);
            if (StoreOps::rules()['shift'] && !$shift) throw new DomainException('افتح الوردية أولاً.');
            if (!StoreOps::one('SELECT receiving_id FROM @preceivings WHERE receiving_id=? FOR UPDATE',[$id]))
                throw new DomainException('الفاتورة غير موجودة.');
            $due='0.00';
            $lines=StoreOps::all("SELECT origin,amount FROM @pops_journal WHERE ref_id=?
                AND origin IN ('freight','freight_pay') FOR UPDATE",[$id]);
            foreach ($lines as $r) {
                $due=$r['origin']==='freight'?bcadd($due,$r['amount'],2):bcsub($due,$r['amount'],2);
            }
            if (bccomp($amount,$due,2)>0) throw new DomainException('المبلغ يتجاوز المتبقي وهو '.$due);
            $voucher='TR-'.strtoupper(substr($nonce,0,16));
            $memo=$voucher.' · RECV '.$id.' · '.$person;
            StoreOps::entry($actor,'freight_pay',$id,'206','101',$amount,$memo);
            StoreOps::event($actor,'سند صرف نقل',$id,$memo,bcsub('0',$amount,2));
            if (!$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Posting failed');
            return $voucher;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
