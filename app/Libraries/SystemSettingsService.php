<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class SystemSettingsService
{
    /**
     * Ensure the maintenance_audit_logs table exists without requiring manual SQL migrations.
     */
    public static function ensureAuditTable(BaseConnection $db): void
    {
        $db->query("
            CREATE TABLE IF NOT EXISTS `maintenance_audit_logs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `action_type` VARCHAR(50) NOT NULL,
                `details` TEXT NULL,
                `performed_by` VARCHAR(150) NOT NULL,
                `user_id` INT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /**
     * Fetch all system_settings rows as an associative [key => value] map.
     */
    public static function getAllSettings(BaseConnection $db): array
    {
        $rows = $db->table('system_settings')->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            if (isset($row['setting_key'])) {
                $map[$row['setting_key']] = $row['setting_value'] ?? '';
            }
        }
        return $map;
    }

    /**
     * Insert or update a setting_key in system_settings.
     */
    public static function upsertSetting(BaseConnection $db, string $key, string $value): void
    {
        $exists = $db->table('system_settings')->where('setting_key', $key)->countAllResults() > 0;
        if ($exists) {
            $db->table('system_settings')->where('setting_key', $key)->update(['setting_value' => $value]);
        } else {
            $db->table('system_settings')->insert([
                'setting_key'   => $key,
                'setting_value' => $value,
            ]);
        }
    }

    /**
     * Record an entry in maintenance_audit_logs.
     */
    public static function logAudit(BaseConnection $db, string $actionType, string $details, string $performedBy, ?int $userId = null): void
    {
        self::ensureAuditTable($db);
        $db->table('maintenance_audit_logs')->insert([
            'action_type'  => $actionType,
            'details'      => $details,
            'performed_by' => $performedBy,
            'user_id'      => $userId,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Evaluate whether Maintenance Mode is currently active (manual OR scheduled window),
     * and whether a pre-lockdown warning should be shown.
     */
    public static function getMaintenanceState(BaseConnection $db): array
    {
        $settings = self::getAllSettings($db);

        $manualActive    = ((int)($settings['maintenance_mode'] ?? 0)) === 1;
        $scheduleEnabled = ((int)($settings['maintenance_schedule_enabled'] ?? 0)) === 1;
        $startAt         = trim($settings['maintenance_start_at'] ?? '');
        $endAt           = trim($settings['maintenance_end_at'] ?? '');

        $nowTs   = time();
        $startTs = $startAt !== '' ? strtotime($startAt) : false;
        $endTs   = $endAt !== '' ? strtotime($endAt) : false;

        $scheduledActive = false;
        $preLockdownMinutes = null;

        if ($scheduleEnabled && $startTs !== false) {
            if ($endTs !== false) {
                $scheduledActive = ($nowTs >= $startTs && $nowTs <= $endTs);
            } else {
                $scheduledActive = ($nowTs >= $startTs);
            }

            // Show pre-lockdown warning if scheduled within the next 60 minutes
            if (!$manualActive && !$scheduledActive && $nowTs < $startTs) {
                $diffMinutes = (int)ceil(($startTs - $nowTs) / 60);
                if ($diffMinutes <= 60) {
                    $preLockdownMinutes = max(1, $diffMinutes);
                }
            }
        }

        $isActive = $manualActive || $scheduledActive;

        return [
            'is_active'            => $isActive,
            'manual_active'        => $manualActive,
            'scheduled_active'     => $scheduledActive,
            'schedule_enabled'     => $scheduleEnabled,
            'start_at'             => $startAt,
            'end_at'               => $endAt,
            'eta'                  => trim($settings['maintenance_eta'] ?? ''),
            'reason'               => trim($settings['maintenance_reason'] ?? '') ?: 'The system is currently undergoing scheduled maintenance optimization.',
            'force_logout'         => ((int)($settings['maintenance_force_logout'] ?? 0)) === 1,
            'pre_lockdown_minutes' => $preLockdownMinutes,
            'announcement_active'  => ((int)($settings['system_announcement_active'] ?? 0)) === 1,
            'announcement_type'    => trim($settings['system_announcement_type'] ?? 'info') ?: 'info',
            'announcement_text'    => trim($settings['system_announcement_text'] ?? ''),
            'settings'             => $settings,
        ];
    }

    /**
     * Collect lightweight system health metrics for the Admin Settings diagnostics tab.
     */
    public static function getSystemHealth(BaseConnection $db): array
    {
        $dbConnected = false;
        $dbVersion   = 'N/A';
        $totalUsers  = 0;
        $pendingUsers = 0;
        $activeSpecimens = 0;

        try {
            $versionRow = $db->query('SELECT VERSION() AS v')->getRow();
            $dbConnected = true;
            $dbVersion   = $versionRow ? $versionRow->v : 'Connected';
            $totalUsers  = $db->table('users')->countAllResults();
            $pendingUsers = $db->table('users')->where('status', 0)->countAllResults();
            $activeSpecimens = $db->table('specimen_registrations')->where('status', 1)->countAllResults();
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        $freeBytes  = @disk_free_space(ROOTPATH);
        $totalBytes = @disk_total_space(ROOTPATH);
        $writableOk = is_writable(WRITEPATH);

        return [
            'db_connected'     => $dbConnected,
            'db_version'       => $dbVersion,
            'php_version'      => PHP_VERSION,
            'ci_environment'   => defined('ENVIRONMENT') ? ENVIRONMENT : 'production',
            'writable_ok'      => $writableOk,
            'disk_free_gb'     => $freeBytes !== false ? round($freeBytes / 1073741824, 2) : null,
            'disk_total_gb'    => $totalBytes !== false ? round($totalBytes / 1073741824, 2) : null,
            'total_users'      => $totalUsers,
            'pending_users'    => $pendingUsers,
            'active_specimens' => $activeSpecimens,
            'server_time'      => date('d M Y, H:i:s'),
        ];
    }
}
