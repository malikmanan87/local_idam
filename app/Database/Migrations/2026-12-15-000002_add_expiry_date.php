<?php

namespace Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: pastikan kolum `expiry_date` dan index berkaitan wujud pada jadual specimens.
 *
 * Reka bentuk penting:
 * - Migration ini **idempotent**: selamat dijalankan pada pangkalan data baharu
 *   (kolum/index dicipta) dan pada pangkalan data produksi yang sudah mempunyai
 *   kolum/index tersebut (tiada ralat "Duplicate column name").
 * - Jenis kolum mengikut skema produksi: `DATETIME` (bukan `DATE`) kerana kod
 *   membandingkan `expiry_date` dengan `date('Y-m-d H:i:s')`.
 * - `down()` hanya membuang objek yang dicipta oleh migration ini (dikesan melalui
 *   penanda `migration_expiry_date_v1` dalam `system_settings`), supaya rollback
 *   di produksi tidak memadam data sedia ada.
 */
class AddExpiryDate extends Migration
{
    private const FLAG_KEY = 'migration_expiry_date_v1';

    public function up(): void
    {
        if (! $this->db->tableExists('specimens')) {
            return;
        }

        $changed = false;

        if (! $this->db->fieldExists('expiry_date', 'specimens')) {
            $this->forge->addColumn('specimens', [
                'expiry_date' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'created_at',
                ],
            ]);
            $changed = true;
        }

        $existingIndexes = $this->indexNames();

        if (! in_array('idx_specimens_expiry_date', $existingIndexes, true)) {
            $this->db->query('ALTER TABLE `specimens` ADD INDEX `idx_specimens_expiry_date` (`expiry_date`)');
            $changed = true;
        }

        if (! in_array('idx_specimens_expiry_status', $existingIndexes, true)) {
            $this->db->query('ALTER TABLE `specimens` ADD INDEX `idx_specimens_expiry_status` (`status`, `expiry_date`)');
            $changed = true;
        }

        // Hanya tandakan jika migration ini benar-benar mengubah struktur.
        if ($changed) {
            $this->setFlag();
        }
    }

    public function down(): void
    {
        // Jangan sentuh apa-apa jika struktur ini bukan milik migration ini.
        if (! $this->hasFlag()) {
            return;
        }

        if ($this->db->tableExists('specimens')) {
            $existingIndexes = $this->indexNames();

            if (in_array('idx_specimens_expiry_status', $existingIndexes, true)) {
                $this->db->query('ALTER TABLE `specimens` DROP INDEX `idx_specimens_expiry_status`');
            }

            if (in_array('idx_specimens_expiry_date', $existingIndexes, true)) {
                $this->db->query('ALTER TABLE `specimens` DROP INDEX `idx_specimens_expiry_date`');
            }

            if ($this->db->fieldExists('expiry_date', 'specimens')) {
                $this->forge->dropColumn('specimens', 'expiry_date');
            }
        }

        $this->removeFlag();
    }

    /**
     * @return list<string>
     */
    private function indexNames(): array
    {
        $rows = $this->db->query('SHOW INDEX FROM `specimens`')->getResultArray();

        return array_values(array_unique(array_column($rows, 'Key_name')));
    }

    private function hasFlag(): bool
    {
        if (! $this->db->tableExists('system_settings')) {
            return false;
        }

        return $this->db->table('system_settings')
            ->where('setting_key', self::FLAG_KEY)
            ->countAllResults() > 0;
    }

    private function setFlag(): void
    {
        if (! $this->db->tableExists('system_settings') || $this->hasFlag()) {
            return;
        }

        $this->db->table('system_settings')->insert([
            'setting_key'   => self::FLAG_KEY,
            'setting_value' => '1',
        ]);
    }

    private function removeFlag(): void
    {
        if (! $this->db->tableExists('system_settings')) {
            return;
        }

        $this->db->table('system_settings')->where('setting_key', self::FLAG_KEY)->delete();
    }
}
