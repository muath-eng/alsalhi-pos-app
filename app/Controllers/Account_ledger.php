<?php

namespace App\Controllers;

use App\Models\Account_ledger as AccountLedgerModel;
use CodeIgniter\HTTP\ResponseInterface;

class Account_ledger extends Secure_Controller
{
    private AccountLedgerModel $ledger;

    public function __construct()
    {
        parent::__construct('account_ledger');
        $this->ledger = model(AccountLedgerModel::class);
    }

    public function getIndex(): string
    {
        $type = (string) $this->request->getGet('type');
        if (!in_array($type, ['customer', 'supplier', 'employee'], true)) {
            $type = 'customer';
        }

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

        $running = 0.0;
        foreach ($entries as &$entry) {
            $debit = (float) $entry['amount'] * (in_array($entry['entry_type'], ['debit', 'opening_debit'], true) ? 1 : -1);
            $running += $debit;
            $entry['running_balance'] = $type === 'supplier' ? -$running : $running;
        }
        unset($entry);

        return view('account_ledger/manage', [
            'type' => $type,
            'parties' => $parties,
            'person_id' => $personId,
            'selected' => $selected,
            'entries' => $entries,
            'balance' => $balance,
            'party_label' => ['customer' => 'العميل', 'supplier' => 'المورد', 'employee' => 'الموظف'][$type]
        ]);
    }

    public function postSave(): ResponseInterface
    {
        $type = (string) $this->request->getPost('type');
        $personId = (int) $this->request->getPost('person_id');
        $entryType = (string) $this->request->getPost('entry_type');
        $amountRaw = str_replace(',', '.', (string) $this->request->getPost('amount'));
        $date = (string) $this->request->getPost('transaction_date');
        $description = trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $reference = trim((string) $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        $isOpening = in_array($entryType, ['opening_debit', 'opening_credit'], true);

        if (!in_array($type, ['customer', 'supplier', 'employee'], true)
            || !$this->ledger->party_exists($type, $personId)
            || !in_array($entryType, ['debit', 'credit', 'opening_debit', 'opening_credit'], true)
            || !is_numeric($amountRaw) || (float) $amountRaw <= 0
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
        $saved = $this->ledger->insert([
            'person_id' => $personId,
            'party_type' => $type,
            'transaction_date' => $date,
            'entry_type' => $entryType,
            'amount' => number_format((float) $amountRaw, 2, '.', ''),
            'reference' => $reference !== '' ? $reference : null,
            'description' => $description,
            'employee_id' => $employeeId,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if (!$saved) {
            return redirect()->back()->withInput()->with('error', 'تعذر حفظ الحركة. راجع البيانات وحاول مرة أخرى.');
        }

        return redirect()->to(site_url('account_ledger?type=' . rawurlencode($type) . '&person_id=' . $personId))
            ->with('message', 'تم حفظ حركة الحساب بنجاح.');
    }
}
