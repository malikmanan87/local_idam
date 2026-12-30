<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * RBM-198: Backup harian automatik tanpa cron.
 * Dicetuskan secara senyap oleh pengguna pertama yang membuka iDAM pada hari itu (lihat page_layout.php).
 */
class DailyBackup
{
    public const MAX_ATTEMPTS  = 3;
    public const RETRY_SECONDS = 1800;

    // Nilai: "Y-m-d|bilangan cubaan|masa cubaan (unix)|running atau failed"
    private const ATTEMPT_KEY = 'auto_backup_attempt';

    /**
     * done    = backup hari ini sudah ada (automatik, manual atau cron)
     * paused  = Maintenance Mode aktif, supaya tidak bertembung dengan Data Reset / Restore
     * running = sedang dijana
     * failed  = gagal, menunggu cubaan semula atau had cubaan hari ini dicapai
     * due     = perlu dijana sekarang
     */
    public static function status(array $settings, bool $maintenanceActive): string
    {
        $last = strtotime(trim($settings['last_full_backup_at'] ?? ''));
        if ($last !== false && date('Y-m-d', $last) === date('Y-m-d')) {
            return 'done';
        }
        if ($maintenanceActive) {
            return 'paused';
        }

        [$count, $at, $state] = self::attemptToday($settings);
        if ($count > 0 && time() - $at < self::RETRY_SECONDS) {
            return $state === 'failed' ? 'failed' : 'running';
        }

        return $count >= self::MAX_ATTEMPTS ? 'failed' : 'due';
    }

    /**
     * RBM-199: Masa backup terakhir untuk paparan footer, cth. "30 Dec 2026, 3:56 PM".
     */
    public static function lastLabel(array $settings): string
    {
        $last = strtotime(trim($settings['last_full_backup_at'] ?? ''));

        return $last === false ? 'None yet' : date('d M Y, g:i A', $last);
    }

    /**
     * Jana backup jika masih perlu. Pulangkan 'done', 'failed' atau 'skipped'.
     */
    public static function run(BaseConnection $db): string
    {
        $attempt = self::claim($db);
        if ($attempt === null) {
            return 'skipped';
        }

        try {
            $backup = SystemSettingsService::generateFullSqlBackup($db, 10);
            self::audit($db, 'AUTO_BACKUP_DAILY', "Daily automatic backup completed: {$backup['filename']} ({$backup['size_kb']} KB)", $backup['filename']);

            return 'done';
        } catch (\Throwable $e) {
            log_message('error', 'DailyBackup failed: ' . $e->getMessage());

            try {
                self::saveAttempt($db, $attempt, 'failed');
                self::audit($db, 'AUTO_BACKUP_FAILED', "Daily automatic backup failed (attempt {$attempt} of " . self::MAX_ATTEMPTS . '). See the server log for details.', null);
            } catch (\Throwable $inner) {
                log_message('error', 'DailyBackup could not record the failure: ' . $inner->getMessage());
            }

            return 'failed';
        }
    }

    /**
     * Tempah giliran secara atomik supaya hanya satu permintaan menjana backup. Null = tidak perlu.
     */
    private static function claim(BaseConnection $db): ?int
    {
        $lock = 'idam_daily_backup_' . md5($db->database);
        $row  = $db->query('SELECT GET_LOCK(?, 0) AS ok', [$lock])->getRow();
        if (! $row || (int) $row->ok !== 1) {
            return null;
        }

        try {
            $state = SystemSettingsService::getMaintenanceState($db);
            if (self::status($state['settings'], $state['is_active']) !== 'due') {
                return null;
            }

            $attempt = self::attemptToday($state['settings'])[0] + 1;
            self::saveAttempt($db, $attempt, 'running');

            return $attempt;
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    private static function attemptToday(array $settings): array
    {
        $parts = explode('|', (string) ($settings[self::ATTEMPT_KEY] ?? ''));
        if (count($parts) !== 4 || $parts[0] !== date('Y-m-d')) {
            return [0, 0, ''];
        }

        return [(int) $parts[1], (int) $parts[2], $parts[3]];
    }

    private static function saveAttempt(BaseConnection $db, int $attempt, string $state): void
    {
        SystemSettingsService::upsertSetting($db, self::ATTEMPT_KEY, implode('|', [date('Y-m-d'), $attempt, time(), $state]));
    }

    private static function audit(BaseConnection $db, string $action, string $message, ?string $target): void
    {
        SystemSettingsService::logAudit($db, $action, $message, 'System', null);
        AuditTrailService::log('SYSTEM', $action, $message, $target, [
            'performed_by' => 'System',
            'user_id'      => null,
            'user_role'    => 3,
        ]);
    }
}
