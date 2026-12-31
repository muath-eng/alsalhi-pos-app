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
        'amount', 'reference', 'description', 'employee_id', 'created_at', 'source_type', 'source_id', 'source_key'
    ];

    public function get_parties(string $type): array
    {
        $builder = $this->db->table('people AS party_people');
        $builder->select('party_people.person_id, party_people.phone_number');
        $builder->where('party_people.person_id >', 0);

        if ($type === 'customer') {
            $builder->join('customers AS party_customers', 'party_customers.person_id = party_people.person_id');
            $builder->where('party_customers.deleted', 0);
            $builder->select('COALESCE(NULLIF(party_customers.company_name, ""), CONCAT(party_people.first_name, " ", party_people.last_name)) AS display_name', false);
        } elseif ($type === 'supplier') {
            $builder->join('suppliers AS party_suppliers', 'party_suppliers.person_id = party_people.person_id');
            $builder->where('party_suppliers.deleted', 0);
            $builder->select('COALESCE(NULLIF(party_suppliers.company_name, ""), CONCAT(party_people.first_name, " ", party_people.last_name)) AS display_name', false);
        } else {
            $builder->join('employees AS party_employees', 'party_employees.person_id = party_people.person_id');
            $builder->where('party_employees.deleted', 0);
            $builder->select('CONCAT(party_people.first_name, " ", party_people.last_name) AS display_name', false);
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
        $rows = $this->db->table('account_ledger AS ledger')
            ->select('ledger.*, CONCAT(party_people.first_name, " ", party_people.last_name) AS entered_by', false)
            ->join('people AS party_people', 'party_people.person_id = ledger.employee_id', 'left')
            ->where('ledger.party_type', $type)
            ->where('ledger.person_id', $personId)
            ->orderBy('ledger.transaction_date', 'asc')
            ->orderBy('ledger.ledger_id', 'asc')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['entry_type'] = match ($row['entry_type']) {
                'open_dr' => 'opening_debit',
                'open_cr' => 'opening_credit',
                default => $row['entry_type'],
            };
        }
        unset($row);

        return $rows;
    }

    public function has_opening_entry(string $type, int $personId): bool
    {
        return $this->db->table('account_ledger')
            ->where('party_type', $type)
            ->where('person_id', $personId)
            ->whereIn('entry_type', ['opening_debit', 'opening_credit', 'open_dr', 'open_cr'])
            ->countAllResults() > 0;
    }

    public function get_balance(string $type, int $personId): float
    {
        $row = $this->db->table('account_ledger')
            ->select("COALESCE(SUM(CASE WHEN entry_type IN ('debit', 'opening_debit', 'open_dr') THEN amount ELSE -amount END), 0) AS balance", false)
            ->where('party_type', $type)
            ->where('person_id', $personId)
            ->get()->getRow();

        $signed = (float) ($row->balance ?? 0);
        return $type === 'supplier' ? -$signed : $signed;
    }

    /**
     * Replace all automatically generated entries for one source document.
     * source_key is unique, making repeated completion calls idempotent.
     *
     * @param string $sourceType
     * @param int $sourceId
     * @param array $entries
     * @return bool
     */
    public function replace_source_entries(string $sourceType, int $sourceId, array $entries): bool
    {
        $this->db->table('account_ledger')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->delete();

        foreach ($entries as $entry) {
            if (empty($entry['person_id']) || empty($entry['party_type']) || empty($entry['entry_type']) || (float) ($entry['amount'] ?? 0) <= 0) {
                continue;
            }

            $key = $sourceType . ':' . $sourceId . ':' . $entry['source_key'];
            $saved = $this->db->table('account_ledger')->insert([
                'person_id' => (int) $entry['person_id'],
                'party_type' => $entry['party_type'],
                'transaction_date' => $entry['transaction_date'] ?? date('Y-m-d'),
                'entry_type' => $entry['entry_type'],
                'amount' => number_format((float) $entry['amount'], 2, '.', ''),
                'reference' => $entry['reference'] ?? null,
                'description' => $entry['description'] ?? null,
                'employee_id' => (int) ($entry['employee_id'] ?? 0),
                'created_at' => date('Y-m-d H:i:s'),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_key' => $key
            ]);

            if (!$saved) {
                return false;
            }
        }

        return true;
    }

    /**
     * Remove generated ledger entries when their source document is deleted.
     */
    public function delete_source_entries(string $sourceType, int $sourceId): bool
    {
        return $this->db->table('account_ledger')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->delete();
    }

}
