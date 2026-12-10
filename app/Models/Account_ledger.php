<?php

namespace App\Models;

use CodeIgniter\Model;

class Account_ledger extends Model
{
    protected $table = 'account_ledger';
    protected $primaryKey = 'ledger_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'person_id', 'party_type', 'transaction_date', 'entry_type',
        'amount', 'reference', 'description', 'employee_id', 'created_at'
    ];

    public function get_parties(string $type): array
    {
        $builder = $this->db->table('people');
        $builder->select('people.person_id, people.phone_number');
        $builder->where('people.person_id >', 0);

        if ($type === 'customer') {
            $builder->join('customers', 'customers.person_id = people.person_id');
            $builder->where('customers.deleted', 0);
            $builder->select('COALESCE(NULLIF(customers.company_name, ""), CONCAT(people.first_name, " ", people.last_name)) AS display_name', false);
        } elseif ($type === 'supplier') {
            $builder->join('suppliers', 'suppliers.person_id = people.person_id');
            $builder->where('suppliers.deleted', 0);
            $builder->select('COALESCE(NULLIF(suppliers.company_name, ""), CONCAT(people.first_name, " ", people.last_name)) AS display_name', false);
        } else {
            $builder->join('employees', 'employees.person_id = people.person_id');
            $builder->where('employees.deleted', 0);
            $builder->select('CONCAT(people.first_name, " ", people.last_name) AS display_name', false);
        }

        $builder->orderBy('display_name', 'asc');
        return $builder->get()->getResultArray();
    }

    public function party_exists(string $type, int $personId): bool
    {
        $table = match ($type) {
            'customer' => 'customers',
            'supplier' => 'suppliers',
            'employee' => 'employees',
            default => ''
        };

        if ($table === '') {
            return false;
        }

        return $this->db->table($table)
            ->where('person_id', $personId)
            ->where('deleted', 0)
            ->countAllResults() > 0;
    }

    public function get_entries(string $type, int $personId): array
    {
        return $this->db->table('account_ledger AS ledger')
            ->select('ledger.*, CONCAT(people.first_name, " ", people.last_name) AS entered_by', false)
            ->join('people', 'people.person_id = ledger.employee_id', 'left')
            ->where('ledger.party_type', $type)
            ->where('ledger.person_id', $personId)
            ->orderBy('ledger.transaction_date', 'asc')
            ->orderBy('ledger.ledger_id', 'asc')
            ->get()->getResultArray();
    }

    public function has_opening_entry(string $type, int $personId): bool
    {
        return $this->db->table('account_ledger')
            ->where('party_type', $type)
            ->where('person_id', $personId)
            ->whereIn('entry_type', ['opening_debit', 'opening_credit'])
            ->countAllResults() > 0;
    }

    public function get_balance(string $type, int $personId): float
    {
        $row = $this->db->table('account_ledger')
            ->select("COALESCE(SUM(CASE WHEN entry_type IN ('debit', 'opening_debit') THEN amount ELSE -amount END), 0) AS balance", false)
            ->where('party_type', $type)
            ->where('person_id', $personId)
            ->get()->getRow();

        $signed = (float) ($row->balance ?? 0);
        return $type === 'supplier' ? -$signed : $signed;
    }
}
