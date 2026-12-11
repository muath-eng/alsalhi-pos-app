<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Migration_Add_Expense_Category_Hierarchy extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('expense_categories', [
            'parent_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'category_description']
        ]);
        $this->forge->addKey('parent_id');
    }

    public function down(): void
    {
        $this->forge->dropColumn('expense_categories', 'parent_id');
    }
}
