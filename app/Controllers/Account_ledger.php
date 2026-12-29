<?php

namespace App\Controllers;

use App\Models\Account_ledger as AccountLedgerModel;
use App\Libraries\MarketBook;
use CodeIgniter\HTTP\ResponseInterface;

class Account_ledger extends Secure_Controller
{
    private AccountLedgerModel $ledger;

    public function __construct()
    {
        parent::__construct('account_ledger');
        $this->ledger = model(AccountLedgerModel::class);
    }

    private function manageCash(): ResponseInterface
    {
        $operator = (int)$this->employee->get_logged_in_employee_info()->person_id;
        if (!$this->employee->isAdmin($operator)) {
            return $this->response->setStatusCode(403)->setBody('هذه العملية للمدير فقط');
        }
        $fields = $this->request->getPost();
        $date = (string)($fields['day'] ?? '');
        $kind = (string)($fields['kind'] ?? '');
        $note = trim((string)($fields['note'] ?? ''));
        $amount = (string)($fields['amount'] ?? '');
        $nonce = (string)($fields['nonce'] ?? '');
        $opening = (string)($fields['opening'] ?? '0');
        $url = site_url('account_ledger') . '?panel=finance';
        if (!MarketBook::dateOk($date) || $date > date('Y-m-d') || !MarketBook::money($amount)
            || !preg_match('/^[a-f0-9]{32}$/D',$nonce) || mb_strlen($note)>160
            || ($kind==='close' ? !MarketBook::money($opening) : (!isset(MarketBook::CASH[$kind]) || $amount<=0 || $note===''))) {
            return redirect()->to($url)->with('error','راجع التاريخ والمبلغ والبيان.');
        }
        $url .= '&from='.$date.'&to='.$date;
        $expected = null;
        if ($kind==='close') {
            $net = MarketBook::report($date,$date)['net'];
            if ($net !== ($fields['net']??'')) {
                return redirect()->to($url)->with('error','تغيّرت حركة اليوم. راجع الرصيد ثم أعد المطابقة.');
            }
            $expected = bcadd($opening,$net,2);
        }
        $q = db_connect()->table('market_journal');
        if (!$q->where('nonce',$nonce)->countAllResults()) {
            db_connect()->transStart();
            $ok=$q->insert(['employee_id'=>$operator,'kind'=>$kind,'day_key'=>$date,'note'=>$note,'amount'=>$amount,'nonce'=>$nonce,'expected'=>$expected,'opening'=>$kind==='close'?$opening:null]);
            if($ok && $kind!=='close'){
                $id=(int)db_connect()->insertID();
                \App\Libraries\StoreOps::entry($operator,'cash',$id,$kind==='out'?'302':'101',$kind==='out'?'101':($kind==='income'?'402':'301'),$amount,$note,$date);
                \App\Libraries\StoreOps::event($operator,MarketBook::CASH[$kind],$id,$note,$date===date('Y-m-d')?($kind==='out'?'-'.$amount:$amount):'0');
            }
            if(!db_connect()->transComplete())$ok=false;
            if (!$ok) return redirect()->to($url)->with('error','تعذّر حفظ الحركة.');
        }
        return redirect()->to($url)->with('message','تم تسجيل الحركة.');
    }



    public function getIndex(): string
    {
        $manager=$this->employee->isAdmin((int)$this->employee->get_logged_in_employee_info()->person_id);
        $from=(string)$this->request->getGet('from');
        $to=(string)$this->request->getGet('to');
        if ($from!=='' && !MarketBook::dateOk($from)) $from='';
        if ($to!=='' && !MarketBook::dateOk($to)) $to='';
        if ($from && $to && $from>$to) [$from,$to]=[$to,$from];
        if ($manager && $this->request->getGet('panel')==='finance') {
            $a=$from ?: date('Y-m-d');
            $b=$to ?: date('Y-m-d');
            if($a>$b)[$a,$b]=[$b,$a];
            return view('market/finance',MarketBook::report($a,$b)+MarketBook::previousCash($a)+compact('a','b'));
        }
        $type = (string) $this->request->getGet('type');
        if (!in_array($type, ['customer', 'supplier', 'employee'], true)) {
            $type = 'customer';
        }

        if ($type==='employee'&&!$manager)return redirect()->to(site_url('account_ledger?type=customer'))->with('error','دفاتر الموظفين متاحة للإدارة فقط.');
        $parties = $this->ledger->get_parties($type);
        $personId = (int) $this->request->getGet('person_id');
        $selected = null;
        $entries = [];
        $balance = 0.0;

        if ($personId > 0 && $this->ledger->party_exists($type, $personId)) {
            foreach ($parties as $party) {
                if ((int) $party['person_id'] === $personId) {
                    $selected = $party;
                    break;
                }
            }
            $entries = $this->ledger->get_entries($type, $personId);
            $balance = $this->ledger->get_balance($type, $personId);
        }

        $running = '0.00';
        foreach ($entries as &$entry) {
            $isDebit = in_array($entry['entry_type'], ['debit','opening_debit'], true);
            $running = $isDebit ? bcadd($running,$entry['amount'],2) : bcsub($running,$entry['amount'],2);
            $entry['running_balance'] = $type === 'supplier' ? bcsub('0',$running,2) : $running;
        }
        unset($entry);

        $prior=$balance=0;
        $filtered=[];
        foreach($entries as $movement){
            $day=$movement['transaction_date'];
            if($to && $day>$to)continue;
            $balance=$movement['running_balance'];
            if($from && $day<$from){$prior=$balance;continue;}
            $filtered[]=$movement;
        }
        $entries=$filtered;
        return view('account_ledger/manage', [
            'from'=>$from,'to'=>$to,'prior'=>$prior,'manager'=>$manager,
            'type' => $type,
            'parties' => $parties,
            'person_id' => $personId,
            'selected' => $selected,
            'entries' => $entries,
            'balance' => $balance,
            'party_label' => ['customer' => 'العميل', 'supplier' => 'المورد', 'employee' => 'الموظف'][$type]
        ]);
    }

    public function postSave(int $data_item_id = -1): ResponseInterface
    {
        if ($this->request->getPost('panel') === 'finance') return $this->manageCash();
        $type = (string) $this->request->getPost('type');
        $personId = (int) $this->request->getPost('person_id');
        $entryType = (string) $this->request->getPost('entry_type');
        $amountRaw = str_replace(',', '.', (string) $this->request->getPost('amount'));
        $date = (string) $this->request->getPost('transaction_date');
        $description = trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $reference = trim((string) $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        $nonce=(string)$this->request->getPost('nonce');
        $operator=(int)$this->employee->get_logged_in_employee_info()->person_id;
        if($type==='employee'&&!$this->employee->isAdmin($operator))return redirect()->back()->with('error','دفاتر الموظفين متاحة للإدارة فقط.');
        $source='manual';
        if(isset(MarketBook::TYPES[$entryType])){
            [$title,$party,$side]=MarketBook::TYPES[$entryType];
            if($party!==$type || ($type==='employee' && !$this->employee->isAdmin((int)$this->employee->get_logged_in_employee_info()->person_id))){
                return redirect()->back()->with('error','هذه الحركة غير متاحة لهذا الحساب.');
            }
            $source=$entryType;
            $entryType=$side;
            $description=$title.($description!==''?' · '.$description:'');
        }
        $isOpening = in_array($entryType, ['opening_debit', 'opening_credit'], true);

        if (!in_array($type, ['customer', 'supplier', 'employee'], true)
            || !$this->ledger->party_exists($type, $personId)
            || !in_array($entryType, ['debit', 'credit', 'opening_debit', 'opening_credit'], true)
            || !MarketBook::money($amountRaw) || !MarketBook::dateOk($date) || mb_strlen($reference)>100 || mb_strlen($description)>600 || !preg_match('/^[a-f0-9]{32}$/D',$nonce) || (float) $amountRaw <= 0
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || strtotime($date) === false
        ) {
            return redirect()->back()->withInput()->with('error', 'تحقق من نوع الحساب والاسم والتاريخ والمبلغ.');
        }

        if ($isOpening && $this->ledger->has_opening_entry($type, $personId)) {
            return redirect()->to(site_url('account_ledger?type=' . rawurlencode($type) . '&person_id=' . $personId))
                ->with('error', 'تم تسجيل الرصيد الافتتاحي لهذا الحساب مسبقاً.');
        }

        $employeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        if (db_connect()->table('account_ledger')->where('source_key','manual:'.$nonce)->countAllResults()) return redirect()->back()->with('error','تم تسجيل الحركة مسبقًا.');
        db_connect()->transStart();
        try {
        if($isOpening){
            $person=\App\Libraries\StoreOps::one('SELECT person_id FROM @ppeople WHERE person_id=? FOR UPDATE',[$personId]);
            if(!$person||$this->ledger->has_opening_entry($type,$personId)){
                db_connect()->transRollback();
                return redirect()->back()->with('error','راجع الرصيد الافتتاحي المسجّل قبل المتابعة.');
            }
        }
        $saved = $this->ledger->insert([
            'source_type'=>$source,'source_key'=>'manual:'.$nonce,
            'person_id' => $personId,
            'party_type' => $type,
            'transaction_date' => $date,
            'entry_type' => match ($entryType) {
                'opening_debit' => 'open_dr',
                'opening_credit' => 'open_cr',
                default => $entryType,
            },
            'amount' => $amountRaw,
            'reference' => $reference !== '' ? $reference : null,
            'description' => $description,
            'employee_id' => $employeeId,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $accounts=['collection'=>['101','103'],'refund'=>['103','101'],'settle'=>['201','101'],'vendor_in'=>['101','201'],'advance'=>['105','101'],'salary'=>['503','202'],'salary_paid'=>['202','101'],'repay'=>['101','105'],'bonus'=>['503','202'],'deduction'=>['202','503'],'cust_disc'=>['505','103'],'supp_disc'=>['201','402']];
        if($saved){
            $id=(int)$saved;
            if(!isset($accounts[$source])){
                $control=['customer'=>'103','supplier'=>'201','employee'=>'202'][$type];
                $contra=$isOpening?'304':'205';
                $accounts[$source]=in_array($entryType,['debit','opening_debit'],true)?[$control,$contra]:[$contra,$control];
            }
            if(isset($accounts[$source])){
                [$dr,$cr]=$accounts[$source];
                \App\Libraries\StoreOps::entry($employeeId,'ledger',$id,$dr,$cr,$amountRaw,$description,$date);
            }
            $cash=$date===date('Y-m-d')?bcmul($amountRaw,(string)(MarketBook::TYPES[$source][3]??0),2):'0';
            \App\Libraries\StoreOps::event($employeeId,'دفتر حساب',$id,$description,$cash);
        }
        if(!$saved)db_connect()->transRollback();
        elseif(!db_connect()->transComplete())$saved=false;
        } catch(\Throwable $e){
            db_connect()->transRollback();
            log_message('error','Posting ledger: '.$e->getMessage());
            return redirect()->back()->with('error','تعذر ترحيل القيد. تحقق من الفترة أو التكرار قبل إعادة المحاولة.');
        }
        if (!$saved) {
            return redirect()->back()->withInput()->with('error', 'تعذر حفظ الحركة. راجع البيانات وحاول مرة أخرى.');
        }

        return redirect()->to(site_url('account_ledger?type=' . rawurlencode($type) . '&person_id=' . $personId))
            ->with('message', 'تم حفظ حركة الحساب بنجاح.');
    }
}
