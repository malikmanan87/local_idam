<?php

namespace App\Database\Seeds;

use App\Libraries\AuditTrailService;
use App\Libraries\SystemSettingsService;
use CodeIgniter\Database\Seeder;

/**
 * Seeder data asas i-DAM (menggantikan bahagian "seed" dalam create_db.php).
 *
 * Semua operasi bersifat idempotent: selamat dijalankan berulang kali tanpa
 * menghasilkan data berganda.
 */
class InitialSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;

        // Jadual audit dicipta oleh aplikasi pada runtime; pastikan ia wujud
        // sebaik sahaja pemasangan selesai supaya halaman audit tidak ralat.
        AuditTrailService::ensureTable($db);
        SystemSettingsService::ensureAuditTable($db);

        $this->seedSystemSettings($db);
        $this->seedUnits($db);
        $this->seedAdministrators($db);
        $this->seedStoragesAndContainers($db);
    }

    private function seedSystemSettings($db): void
    {
        if (! $db->tableExists('system_settings')) {
            return;
        }

        $defaults = [
            'maintenance_mode'     => '0',
            'maintenance_reason'   => 'The system is currently undergoing scheduled maintenance optimization.',
            'impersonation_enabled' => '0',
        ];

        foreach ($defaults as $key => $value) {
            $exists = $db->table('system_settings')->where('setting_key', $key)->countAllResults() > 0;

            if (! $exists) {
                $db->table('system_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                ]);
            }
        }
    }

    private function seedUnits($db): void
    {
        if (! $db->tableExists('units')) {
            return;
        }

        $units = [
            ['HEM', 'Hematology Unit', 1, 'Main Hematology Lab'],
            ['BIO', 'Biochemistry Unit', 1, 'Main Biochemistry Lab'],
            ['MIC', 'Microbiology Unit', 1, 'Microbiology & Serology Lab'],
            ['BB', 'Blood Bank Unit', 1, 'Transfusion & Blood Bank Lab'],
            ['HIS', 'Histopathology Unit', 1, 'Tissue & Cellular Pathology Lab'],
        ];

        foreach ($units as [$code, $name, $status, $remark]) {
            $exists = $db->table('units')->where('units_code', $code)->countAllResults() > 0;

            if (! $exists) {
                $db->table('units')->insert([
                    'units_code' => $code,
                    'units_name' => $name,
                    'status'     => $status,
                    'remark'     => $remark,
                ]);
            }
        }
    }

    private function seedAdministrators($db): void
    {
        if (! $db->tableExists('users')) {
            return;
        }

        $primaryEmail   = trim((string) env('IDAM_INSTALL_ADMIN_EMAIL', 'malikmanan@unisza.edu.my'));
        $secondaryEmail = trim((string) env('IDAM_INSTALL_ADMIN2_EMAIL', 'admin@unisza.edu.my'));

        $admins = [];

        if ($primaryEmail !== '') {
            $admins[] = [$primaryEmail, 'Primary System Administrator', 'Approved Super Admin'];
        }

        if ($secondaryEmail !== '') {
            $admins[] = [$secondaryEmail, 'System Administrator', 'Approved Admin'];
        }

        foreach ($admins as [$email, $reason, $remark]) {
            $exists = $db->table('users')->where('email', $email)->countAllResults() > 0;

            if (! $exists) {
                $db->table('users')->insert([
                    'unit_id'          => null,
                    'email'            => $email,
                    'role'             => 3,
                    'status'           => 1,
                    'reason_to_access' => $reason,
                    'remark'           => $remark,
                ]);
            }
        }
    }

    private function seedStoragesAndContainers($db): void
    {
        if (! $db->tableExists('storages') || ! $db->tableExists('containers')) {
            return;
        }

        // Hanya seed jika belum ada storage, sama seperti create_db.php asal.
        if ($db->table('storages')->countAllResults() > 0) {
            return;
        }

        $unitMap = [];
        if ($db->tableExists('units')) {
            foreach ($db->table('units')->select('units_id, units_code')->get()->getResultArray() as $row) {
                $unitMap[$row['units_code']] = (int) $row['units_id'];
            }
        }

        $storages = [
            ['HEM', 1, 'Chiller', 'Chiller 1 - Hematology', 1, 'Primary 7-Day Chiller Storage'],
            ['HEM', 2, 'Freezer', 'Freezer 1 - Hematology (14D)', 1, '14-Day Deep Freezer'],
            ['BIO', 1, 'Chiller', 'Chiller 1 - Biochemistry', 1, 'Primary 7-Day Biochemistry Chiller'],
            ['BIO', 4, 'Chiller', 'Chiller B - Immunoassay (14D)', 1, '14-Day Immunoassay Chiller Storage'],
            ['BIO', 3, 'Freezer', 'Freezer 1 - Biochemistry (21D)', 1, '21-Day Long Term Storage'],
        ];

        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        foreach ($storages as [$unitCode, $durationId, $type, $name, $status, $remark]) {
            $db->table('storages')->insert([
                'units_id'     => $unitMap[$unitCode] ?? null,
                'units_code'   => $unitCode,
                'duration_id'  => $durationId,
                'storage_type' => $type,
                'storage_name' => $name,
                'status'       => $status,
                'remark'       => $remark,
                'created_by'   => 'system',
            ]);

            $storageId = (int) $db->insertID();

            for ($box = 1; $box <= 2; $box++) {
                foreach ($dayNames as $dayIndex => $dayName) {
                    $db->table('containers')->insert([
                        'storage_id'       => $storageId,
                        'duration_id'      => $durationId,
                        'container_number' => $box,
                        'container_label'  => "Box {$box} - {$dayName}",
                        'container_day'    => $dayIndex,
                        'status'           => 1,
                        'created_by'       => 'system',
                    ]);
                }
            }
        }
    }
}
