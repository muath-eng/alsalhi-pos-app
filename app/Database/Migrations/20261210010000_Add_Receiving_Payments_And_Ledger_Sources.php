<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class Migration_Add_Receiving_Payments_And_Ledger_Sources extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('receivings', [
            'amount_tendered' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true]
        ]);

        // Preserve historical cash purchases in cash-up calculations.
        $db = $this->db;
        $prefix = $db->getPrefix();
        $discountExpression = 'CASE WHEN ri.discount_type = ' . PERCENT
            . ' THEN (ri.item_unit_price * ri.quantity_purchased * ri.receiving_quantity)'
            . ' - (ri.item_unit_price * ri.quantity_purchased * ri.receiving_quantity * ri.discount / 100)'
            . ' ELSE (ri.item_unit_price * ri.quantity_purchased * ri.receiving_quantity)'
            . ' - (CASE WHEN ri.quantity_purchased < 0 THEN -ri.discount ELSE ri.discount END) END';
        $db->query(
            'UPDATE ' . $prefix . 'receivings r
             INNER JOIN (
                SELECT ri.receiving_id, SUM(' . $discountExpression . ') AS total
                FROM ' . $prefix . 'receivings_items ri GROUP BY ri.receiving_id
             ) totals ON totals.receiving_id = r.receiving_id
             SET r.amount_tendered = CASE WHEN r.payment_type = ? THEN ABS(totals.total) ELSE 0 END',
            [lang('Sales.cash')]
        );

        $this->forge->addColumn('account_ledger', [
            'source_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'source_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'source_key' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true]
        ]);
        $db->query('CREATE UNIQUE INDEX ' . $db->prefixTable('account_ledger') . '_source_key_unique ON ' . $db->prefixTable('account_ledger') . ' (source_key)');
    }

    public function down(): void
    {
        $this->forge->dropColumn('receivings', ['amount_tendered', 'payment_reference']);
        $this->forge->dropColumn('account_ledger', ['source_type', 'source_id', 'source_key']);
    }
}
