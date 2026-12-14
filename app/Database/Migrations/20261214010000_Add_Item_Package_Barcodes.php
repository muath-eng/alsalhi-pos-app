<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class Migration_Add_Item_Package_Barcodes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'item_barcode_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'item_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'barcode' => ['type' => 'VARCHAR', 'constraint' => 255],
            'unit_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'carton'],
            'quantity_multiplier' => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => 1],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true]
        ]);
        $this->forge->addKey('item_barcode_id', true);
        $this->forge->addUniqueKey('barcode');
        $this->forge->addUniqueKey(['item_id', 'unit_type']);
        $this->forge->addKey('item_id');
        $this->forge->createTable('item_barcodes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('item_barcodes', true);
    }
}
