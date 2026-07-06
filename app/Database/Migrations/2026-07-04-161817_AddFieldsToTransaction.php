<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFieldsToTransaction extends Migration
{
    public function up()
    {
        $fields = [
            'biaya_admin' => [
                'type'       => 'DOUBLE',
                'null'       => true,
                'after'      => 'ongkir' 
            ],
            'kupon_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'biaya_admin'
            ],
            'diskon_kupon' => [
                'type'       => 'DOUBLE',
                'null'       => true,
                'after'      => 'kupon_code'
            ],
            'cashback' => [
                'type'       => 'DOUBLE',
                'null'       => true,
                'after'      => 'diskon_kupon'
            ],
            'grand_total' => [
                'type'       => 'DOUBLE',
                'null'       => true,
                'after'      => 'status'
            ],
        ];

        // Menambahkan kolom baru ke tabel transaction
        $this->forge->addColumn('transaction', $fields);
    }

    public function down()
    {
        // Untuk membatalkan perubahan migrasi jika diperlukan
        $this->forge->dropColumn('transaction', ['biaya_admin', 'kupon_code', 'diskon_kupon', 'cashback', 'grand_total']);
    }
}