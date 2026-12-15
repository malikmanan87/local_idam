<?php

namespace Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration pertama — Snapshot skema asal i-DAM
 *
 * Cipta semua jadual asas sistem specimen laboratorium.
 * Digunakan sebagai titik awal version control skema database.
 * Tidak boleh diubah selepas commited.
 */
class CreateSchema extends Migration
{
    public function up()
    {
        // 1. system_settings
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('system_settings', true);

        // 2. units
        $this->forge->addField([
            'units_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'units_code'  => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'units_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'status'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'remark'      => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('units_id');
        $this->forge->createTable('units', true);

        // 3. users
        $this->forge->addField([
            'user_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'unit_id'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 191, 'unique' => true],
            'role'             => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'status'           => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 0],
            'reason_to_access' => ['type' => 'TEXT', 'null' => true],
            'remark'           => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('user_id');
        $this->forge->createTable('users', true);

        // 4. storages
        $this->forge->addField([
            'storage_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'units_id'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'units_code'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'duration_id'   => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'storage_type'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'storage_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'status'        => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'remark'        => ['type' => 'TEXT', 'null' => true],
            'created_by'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('storage_id');
        $this->forge->addKey('units_id');
        $this->forge->createTable('storages', true);

        // 5. containers
        $this->forge->addField([
            'container_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'storage_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'duration_id'     => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'container_number'=> ['type' => 'INT', 'constraint' => 11],
            'container_label' => ['type' => 'VARCHAR', 'constraint' => 100],
            'container_day'   => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 0],
            'status'          => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'remark'          => ['type' => 'TEXT', 'null' => true],
            'created_by'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('container_id');
        $this->forge->addKey('storage_id');
        $this->forge->addKey(['storage_id', 'container_number', 'container_day'], false, false, 'idx_storage_num_day');
        $this->forge->createTable('containers', true);

        // 6. specimens
        $this->forge->addField([
            'specimens_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'specimens_code'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'container_id'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'units_id'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'slot_no'             => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'status'              => ['type' => 'TINYINT', 'constraint' => 4, 'default' => 1],
            'created_by'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'request_to_dispose_at' => ['type' => 'DATETIME', 'null' => true],
            'request_to_dispose_by' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'disposed_at'         => ['type' => 'DATETIME', 'null' => true],
            'disposed_by'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'cancelled_by'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'remark'              => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('specimens_id');
        $this->forge->addKey('specimens_code');
        $this->forge->addKey(['container_id', 'slot_no']);
        $this->forge->addKey('status');
        $this->forge->addKey('created_at');
        $this->forge->createTable('specimens', true);
    }

    public function down()
    {
        // Drop dalam urutan terbalik untuk elak isu foreign key
        $this->forge->dropTable('specimens', true);
        $this->forge->dropTable('containers', true);
        $this->forge->dropTable('storages', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('units', true);
        $this->forge->dropTable('system_settings', true);
    }
}
