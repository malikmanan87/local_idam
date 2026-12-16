<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class AuditTrailService
{
    /**
     * Ensure system_audit_logs table exists without requiring manual SQL migrations.
     */
    public static function ensureTable(BaseConnection $db): void
    {
        $db->query("
            CREATE TABLE IF NOT EXISTS `system_audit_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `module` VARCHAR(40) NOT NULL,
                `action` VARCHAR(60) NOT NULL,
                `target_id` VARCHAR(100) NULL,
                `description` TEXT NOT NULL,
                `performed_by` VARCHAR(150) NOT NULL,
                `user_id` INT NULL,
                `user_role` TINYINT NULL,
                `ip_address` VARCHAR(45) NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_module_created` (`module`, `created_at`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /**
     * Record an operation into system_audit_logs safely (never breaks primary request).
     */
    public static function log(
        string $module,
        string $action,
        string $description,
        ?string $targetId = null,
        ?array $actorOverride = null
    ): void {
        try {
            $db = \Config\Database::connect();
            self::ensureTable($db);

            $session = session();
            $request = service('request');

            // Standardkan performed_by kepada username sahaja (tanpa domain, lowercase)
            $rawPerformedBy = $actorOverride['performed_by']
                ?? ($session->get('email') ?: ($session->get('username') ?: 'System'));

            if ($rawPerformedBy !== 'System') {
                $performedBy = strtolower(explode('@', $rawPerformedBy)[0]);
            } else {
                $performedBy = $rawPerformedBy;
            }

            $userId = array_key_exists('user_id', $actorOverride ?? [])
                ? $actorOverride['user_id']
                : ($session->get('user_id') ? (int)$session->get('user_id') : null);
            $userRole = array_key_exists('user_role', $actorOverride ?? [])
                ? $actorOverride['user_role']
                : ($session->get('role') !== null ? (int)$session->get('role') : null);

            // RBM-119: Tandakan tindakan yang dibuat semasa sesi impersonation
            // supaya akaun pengguna sasaran tidak disalah anggap sebagai pelaku.
            if ($actorOverride === null) {
                $impersonator = $session->get('impersonator');
                if (is_array($impersonator) && ! empty($impersonator['email'])) {
                    $description .= ' [impersonated by ' . $impersonator['email'] . ']';
                }
            }

            $db->table('system_audit_logs')->insert([
                'module'       => strtoupper(trim($module)),
                'action'       => strtoupper(trim($action)),
                'target_id'    => $targetId !== null ? mb_substr($targetId, 0, 100) : null,
                'description'  => $description,
                'performed_by' => mb_substr((string)$performedBy, 0, 150),
                'user_id'      => $userId,
                'user_role'    => $userRole,
                'ip_address'   => $request ? $request->getIPAddress() : null,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditTrailService::log failed: ' . $e->getMessage());
        }
    }
}
