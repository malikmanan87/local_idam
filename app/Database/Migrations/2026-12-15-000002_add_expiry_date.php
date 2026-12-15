<?php

namespace Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: Tambah expiry_date kepada jadual specimens
 *
 * Migration ini menambah kolom expiry_date kepada jadual specimens
 * untuk sokongan tarikh luput simpanan specimen (CR-05).
 */
class AddExpiryDate extends Migration
{
    public function up()
    {
        $this->forge->addColumn('specimens', [
            'expiry_date' => [
                'type'       => 'DATE',
                'null'       => true,
                'after'      => 'created_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('specimens', 'expiry_date');
    }
}
