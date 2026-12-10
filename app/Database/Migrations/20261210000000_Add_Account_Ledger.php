<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Migration_Add_Account_Ledger extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'ledger_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'person_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'party_type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'transaction_date' => ['type' => 'DATE'],
            'entry_type' => ['type' => 'VARCHAR', 'constraint' => 10],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true]
        ]);
        $this->forge->addKey('ledger_id', true);
        $this->forge->addKey(['person_id', 'party_type', 'transaction_date']);
        $this->forge->addKey('employee_id');
        $this->forge->createTable('account_ledger', true);

        $db = $this->db;
        $db->table('modules')->ignore(true)->insert([
            'name_lang_key' => 'account_ledger',
            'desc_lang_key' => 'account_ledger_desc',
            'sort' => 45,
            'module_id' => 'account_ledger'
        ]);
        $db->table('permissions')->ignore(true)->insert([
            'permission_id' => 'account_ledger',
            'module_id' => 'account_ledger'
        ]);

        // Grant access to employees who already have Reports permission.
        $db->query(
            'INSERT IGNORE INTO ' . $db->prefixTable('grants') . ' (permission_id, person_id)
             SELECT ?, person_id FROM ' . $db->prefixTable('grants') . ' WHERE permission_id = ?',
            ['account_ledger', 'reports']
        );
    }

    public function down(): void
    {
        $this->db->table('grants')->where('permission_id', 'account_ledger')->delete();
        $this->db->table('permissions')->where('permission_id', 'account_ledger')->delete();
        $this->db->table('modules')->where('module_id', 'account_ledger')->delete();
        $this->forge->dropTable('account_ledger', true);
    }
}
