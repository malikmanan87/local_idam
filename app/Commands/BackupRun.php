<?php

namespace App\Commands;

use App\Libraries\AuditTrailService;
use App\Libraries\SystemSettingsService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BackupRun extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'backup:run';
    protected $description = 'Generate a full database backup (.zip) in writable/backups/ and retain the last 10 backups.';

    public function run(array $params)
    {
        try {
            $db = \Config\Database::connect();
            $backup = SystemSettingsService::generateFullSqlBackup($db, 10);

            $msg = "Auto backup completed: {$backup['filename']} ({$backup['size_kb']} KB)";
            SystemSettingsService::logAudit($db, 'AUTO_BACKUP_CRON', $msg, 'System Cron', null);
            AuditTrailService::log('SYSTEM', 'AUTO_BACKUP_CRON', $msg, $backup['filename'], [
                'performed_by' => 'System Cron',
                'user_id'      => null,
                'user_role'    => 3,
            ]);

            CLI::write("[OK] {$msg}", 'green');
        } catch (\Throwable $e) {
            CLI::error('[ERROR] Backup failed: ' . $e->getMessage());
            log_message('error', 'backup:run failed: ' . $e->getMessage());
        }
    }
}
