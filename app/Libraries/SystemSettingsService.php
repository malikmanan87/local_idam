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
            'force_logout'         => $isActive,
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
            $activeSpecimens = $db->table('specimens')->where('status', 1)->countAllResults();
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

    /**
     * Generate a full SQL backup of all tables into writable/backups/ and record timestamp.
     */
    public static function generateFullSqlBackup(BaseConnection $db, int $retainCount = 10): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $backupDir = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR;
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $token    = bin2hex(random_bytes(4));
        $baseName = 'idam_backup_' . date('Ymd_His') . '_' . $token;
        $sqlPath  = $backupDir . $baseName . '.sql';

        $usedMysqldump = false;
        if (function_exists('proc_open')) {
            if (DIRECTORY_SEPARATOR === '\\') {
                $mysqldumpBin = is_file('C:\\xampp\\mysql\\bin\\mysqldump.exe') ? '"C:\\xampp\\mysql\\bin\\mysqldump.exe"' : 'mysqldump';
            } else {
                $mysqldumpBin = is_file('/usr/bin/mysqldump') ? '/usr/bin/mysqldump' : (is_file('/usr/local/bin/mysqldump') ? '/usr/local/bin/mysqldump' : 'mysqldump');
            }

            $host = $db->hostname ?: '127.0.0.1';
            $port = (int)($db->port ?: 3306);
            $user = $db->username;
            $pass = $db->password;
            $name = $db->database;

            $cmd = sprintf(
                '%s --single-transaction --quick --lock-tables=false --connect-timeout=10 -h %s -P %d -u %s %s > %s',
                $mysqldumpBin,
                escapeshellarg($host),
                $port,
                escapeshellarg($user),
                escapeshellarg($name),
                escapeshellarg($sqlPath)
            );

            $env = function_exists('getenv') ? (getenv() ?: []) : $_ENV;
            if ($pass !== '') {
                $env['MYSQL_PWD'] = $pass;
            }

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $proc = @proc_open($cmd, $descriptors, $pipes, null, $env);
            if (is_resource($proc)) {
                fclose($pipes[0]);
                stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                stream_get_contents($pipes[2]);
                fclose($pipes[2]);
                $exitCode = proc_close($proc);
                if ($exitCode === 0 && is_file($sqlPath) && filesize($sqlPath) > 0) {
                    $usedMysqldump = true;
                } else {
                    @unlink($sqlPath);
                }
            }
        }

        if (!$usedMysqldump) {
            $handle = fopen($sqlPath, 'wb');
            if ($handle === false) {
                throw new \RuntimeException('Unable to write backup file to writable/backups/.');
            }

            fwrite($handle, "-- i-DAM Full Database Backup\n");
            fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

            $mysqli = ($db->connID instanceof \mysqli) ? $db->connID : null;
            $tables = $db->listTables();

            foreach ($tables as $table) {
                $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRowArray();
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';

                fwrite($handle, "-- Table: {$table}\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createSql . ";\n\n");

                if ($mysqli !== null) {
                    $res = $mysqli->query("SELECT * FROM `{$table}`", MYSQLI_USE_RESULT);
                    if ($res instanceof \mysqli_result) {
                        $colList    = null;
                        $valuesList = [];

                        while ($row = $res->fetch_assoc()) {
                            if ($colList === null) {
                                $cols    = array_map(static fn ($c) => "`{$c}`", array_keys($row));
                                $colList = implode(', ', $cols);
                            }

                            $escaped = [];
                            foreach ($row as $val) {
                                $escaped[] = $val === null
                                    ? 'NULL'
                                    : "'" . $mysqli->real_escape_string((string)$val) . "'";
                            }
                            $valuesList[] = '(' . implode(', ', $escaped) . ')';

                            if (count($valuesList) >= 250) {
                                fwrite($handle, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $valuesList) . ";\n");
                                $valuesList = [];
                            }
                        }

                        if (!empty($valuesList) && $colList !== null) {
                            fwrite($handle, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $valuesList) . ";\n");
                        }
                        $res->free();
                    }
                } else {
                    $chunkSize = 1000;
                    $offset    = 0;

                    while (true) {
                        $rows = $db->table($table)->limit($chunkSize, $offset)->get()->getResultArray();
                        if (empty($rows)) {
                            break;
                        }

                        $cols    = array_map(static fn ($c) => "`{$c}`", array_keys($rows[0]));
                        $colList = implode(', ', $cols);

                        foreach (array_chunk($rows, 250) as $batch) {
                            $valuesList = [];
                            foreach ($batch as $row) {
                                $escaped = [];
                                foreach ($row as $val) {
                                    $escaped[] = $val === null ? 'NULL' : $db->escape($val);
                                }
                                $valuesList[] = '(' . implode(', ', $escaped) . ')';
                            }
                            fwrite($handle, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $valuesList) . ";\n");
                        }

                        $count = count($rows);
                        unset($rows);
                        if ($count < $chunkSize) {
                            break;
                        }
                        $offset += $chunkSize;
                    }
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fclose($handle);
        }

        // Prefer standard .zip (widely allowed by enterprise Chrome/Edge policies), fallback to .sql.gz or .sql
        $filename = $baseName . '.sql';
        $filepath = $sqlPath;

        if (class_exists('ZipArchive')) {
            $zipPath = $backupDir . $baseName . '.zip';
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                $zipped = $zip->addFile($sqlPath, $baseName . '.sql');
                // RBM-198: kekalkan .sql jika mampatan gagal (cth. ruang cakera penuh)
                if (@$zip->close() && $zipped && is_file($zipPath)) {
                    @unlink($sqlPath);
                    $filename = $baseName . '.zip';
                    $filepath = $zipPath;
                } else {
                    @unlink($zipPath);
                }
            }
        } elseif (function_exists('gzopen')) {
            $gzPath = $sqlPath . '.gz';
            $inFp  = fopen($sqlPath, 'rb');
            $gzFp  = gzopen($gzPath, 'wb6');
            if ($inFp !== false && $gzFp !== false) {
                while (!feof($inFp)) {
                    gzwrite($gzFp, fread($inFp, 65536));
                }
                fclose($inFp);
                gzclose($gzFp);
                @unlink($sqlPath);
                $filename = $baseName . '.sql.gz';
                $filepath = $gzPath;
            } else {
                if (is_resource($inFp)) fclose($inFp);
                if (is_resource($gzFp)) gzclose($gzFp);
            }
        }

        // RBM-198: jangan buang backup lama atau rekod kejayaan jika fail baharu tiada
        clearstatcache();
        if (!is_file($filepath) || filesize($filepath) === 0) {
            throw new \RuntimeException('Backup file was not written.');
        }

        if ($retainCount > 0) {
            self::pruneOldBackups($backupDir, $retainCount);
        }

        $now = date('Y-m-d H:i:s');
        self::upsertSetting($db, 'last_full_backup_at', $now);
        self::upsertSetting($db, 'last_full_backup_file', $filename);

        return [
            'filename'  => $filename,
            'filepath'  => $filepath,
            'backup_at' => $now,
            'size_kb'   => round(filesize($filepath) / 1024, 1),
        ];
    }

    /**
     * Keep only the newest $retainCount backup files in $backupDir.
     */
    public static function pruneOldBackups(string $backupDir, int $retainCount = 10): void
    {
        $files = glob($backupDir . 'idam_backup_*.*') ?: [];
        $valid = [];
        foreach ($files as $f) {
            if (preg_match('/^idam_backup_\d{8}_\d{6}(?:_[a-f0-9]{8})?\.(sql(\.gz)?|zip)$/', basename($f))) {
                $valid[] = $f;
            }
        }
        usort($valid, static fn ($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($valid, $retainCount) as $oldFile) {
            @unlink($oldFile);
        }
    }

    /**
     * Evaluate preconditions and current counts for Conditional Data Reset.
     */
    public static function getDataResetState(BaseConnection $db): array
    {
        $allowReset = filter_var(env('app.allowDataReset', 'true'), FILTER_VALIDATE_BOOLEAN);
        $state      = self::getMaintenanceState($db);
        $settings   = $state['settings'];

        $backupAt   = trim($settings['last_full_backup_at'] ?? '');
        $backupFile = basename(trim($settings['last_full_backup_file'] ?? ''));
        $backupPath = $backupFile !== '' ? (WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $backupFile) : '';

        $backupValid = false;
        if ($backupAt !== '' && $backupFile !== '' && is_file($backupPath)) {
            $ageSeconds = time() - strtotime($backupAt);
            $backupValid = ($ageSeconds >= 0 && $ageSeconds <= 1800); // Valid for 30 minutes
        }

        $safeCount = static function (string $table) use ($db): int {
            try {
                return $db->tableExists($table) ? $db->table($table)->countAllResults() : 0;
            } catch (\Throwable $e) {
                return 0;
            }
        };

        $logFiles = glob(WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'log-*.log') ?: [];

        return [
            'allow_reset'         => $allowReset,
            'maintenance_active'  => $state['is_active'],
            'backup_valid'        => $backupValid,
            'backup_at'           => $backupAt,
            'backup_file'         => $backupFile,
            'can_execute_reset'   => ($allowReset && $state['is_active'] && $backupValid),
            'backups'             => self::listBackups(),
            'counts'              => [
                'specimens'              => $safeCount('specimens'),
                'system_audit_logs'      => $safeCount('system_audit_logs'),
                'maintenance_audit_logs' => $safeCount('maintenance_audit_logs'),
                'log_files'              => count($logFiles),
            ],
        ];
    }

    /**
     * List available .zip/.sql.gz/.sql backup files in writable/backups/ sorted newest first.
     */
    public static function listBackups(): array
    {
        $backupDir = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR;
        if (!is_dir($backupDir)) {
            return [];
        }

        $files = glob($backupDir . 'idam_backup_*.*') ?: [];
        usort($files, static fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $list = [];
        foreach ($files as $path) {
            $name = basename($path);
            if (!preg_match('/^idam_backup_\d{8}_\d{6}(?:_[a-f0-9]{8})?\.(sql(\.gz)?|zip)$/', $name)) {
                continue;
            }
            $list[] = [
                'filename'   => $name,
                'size_kb'    => round(filesize($path) / 1024, 1),
                'created_at' => date('d M Y, H:i:s', filemtime($path)),
            ];
        }

        return $list;
    }

    /**
     * Restore database from a validated backup file in writable/backups/.
     */
    public static function restoreSqlBackup(BaseConnection $db, string $filename): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $safeName = basename(trim($filename));
        if (!preg_match('/^idam_backup_\d{8}_\d{6}(?:_[a-f0-9]{8})?\.(sql(\.gz)?|zip)$/', $safeName)) {
            throw new \InvalidArgumentException('Invalid backup filename.');
        }

        $filepath = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($filepath)) {
            throw new \RuntimeException('Backup file not found on server.');
        }

        $tempSqlPath = null;
        $targetPath  = $filepath;
        $isGz        = str_ends_with($safeName, '.gz');

        if (str_ends_with($safeName, '.zip')) {
            if (!class_exists('ZipArchive')) {
                throw new \RuntimeException('ZipArchive extension is required to restore .zip backups.');
            }
            $zip = new \ZipArchive();
            if ($zip->open($filepath) !== true) {
                throw new \RuntimeException('Unable to open .zip backup archive.');
            }
            $sqlEntry = $zip->getNameIndex(0);
            if ($sqlEntry === false) {
                $zip->close();
                throw new \RuntimeException('Backup zip archive is empty.');
            }
            $tempSqlPath = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . 'tmp_restore_' . uniqid() . '.sql';
            $entryStream = $zip->getStream($sqlEntry);
            $outStream   = fopen($tempSqlPath, 'wb');
            if ($entryStream === false || $outStream === false) {
                if (is_resource($entryStream)) fclose($entryStream);
                if (is_resource($outStream)) fclose($outStream);
                $zip->close();
                throw new \RuntimeException('Failed to extract SQL from zip archive.');
            }
            stream_copy_to_stream($entryStream, $outStream);
            fclose($entryStream);
            fclose($outStream);
            $zip->close();
            $targetPath = $tempSqlPath;
            $isGz = false;
        }

        try {
            // Fast-path: stream SQL directly into native mysql CLI if available
            if (function_exists('proc_open')) {
                if (DIRECTORY_SEPARATOR === '\\') {
                    $mysqlBin = is_file('C:\\xampp\\mysql\\bin\\mysql.exe') ? '"C:\\xampp\\mysql\\bin\\mysql.exe"' : 'mysql';
                } else {
                    $mysqlBin = is_file('/usr/bin/mysql') ? '/usr/bin/mysql' : (is_file('/usr/local/bin/mysql') ? '/usr/local/bin/mysql' : 'mysql');
                }

                $host = $db->hostname ?: '127.0.0.1';
                $port = (int)($db->port ?: 3306);
                $user = $db->username;
                $pass = $db->password;
                $name = $db->database;

                $cmd = sprintf(
                    '%s --connect-timeout=10 -h %s -P %d -u %s %s',
                    $mysqlBin,
                    escapeshellarg($host),
                    $port,
                    escapeshellarg($user),
                    escapeshellarg($name)
                );

                $env = function_exists('getenv') ? (getenv() ?: []) : $_ENV;
                if ($pass !== '') {
                    $env['MYSQL_PWD'] = $pass;
                }

                $descriptors = [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ];

                $proc = @proc_open($cmd, $descriptors, $pipes, null, $env);
                if (is_resource($proc)) {
                    $inHandle = $isGz ? @gzopen($targetPath, 'rb') : @fopen($targetPath, 'rb');
                    if ($inHandle !== false) {
                        while (!($isGz ? gzeof($inHandle) : feof($inHandle))) {
                            $chunk = $isGz ? gzread($inHandle, 65536) : fread($inHandle, 65536);
                            if ($chunk !== false && $chunk !== '') {
                                fwrite($pipes[0], $chunk);
                            }
                        }
                        $isGz ? gzclose($inHandle) : fclose($inHandle);
                    }
                    fclose($pipes[0]);
                    stream_get_contents($pipes[1]);
                    fclose($pipes[1]);
                    stream_get_contents($pipes[2]);
                    fclose($pipes[2]);

                    if (proc_close($proc) === 0) {
                        return [
                            'filename'   => $safeName,
                            'statements' => 'all via mysql CLI',
                        ];
                    }
                }
            }

            $handle = $isGz ? gzopen($targetPath, 'rb') : fopen($targetPath, 'rb');
            if ($handle === false) {
                throw new \RuntimeException('Unable to read backup file.');
            }

            $executed = 0;
            $buffer   = '';

            $db->query('SET FOREIGN_KEY_CHECKS = 0');
            try {
                while (($line = ($isGz ? gzgets($handle) : fgets($handle))) !== false) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*')) {
                        continue;
                    }

                    $buffer .= $line;
                    if (str_ends_with(rtrim($trimmed), ';')) {
                        $sql = trim($buffer);
                        $buffer = '';
                        if ($sql !== '') {
                            $db->query($sql);
                            $executed++;
                        }
                    }
                }

                if (trim($buffer) !== '') {
                    $db->query(trim($buffer));
                    $executed++;
                }
            } finally {
                $isGz ? gzclose($handle) : fclose($handle);
                $db->query('SET FOREIGN_KEY_CHECKS = 1');
            }

            return [
                'filename'   => $safeName,
                'statements' => $executed,
            ];
        } finally {
            if ($tempSqlPath !== null && is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
        }
    }

    /**
     * Ensure composite indexes exist on `specimens` table for 200k+ row scalability.
     * Guarded by a flag in `system_settings` so it runs once with zero ongoing overhead.
     */
    public static function ensureSpecimenIndexes(BaseConnection $db): void
    {
        try {
            $flag = $db->table('system_settings')
                ->where('setting_key', 'specimens_indexes_v1')
                ->get()
                ->getRow();

            if ($flag && $flag->setting_value === '1') {
                return;
            }

            if (!$db->tableExists('specimens')) {
                return;
            }

            $existingRows = $db->query('SHOW INDEX FROM `specimens`')->getResultArray();
            $existingNames = array_unique(array_column($existingRows, 'Key_name'));

            $desiredIndexes = [
                'idx_specimens_status_created'      => '(`status`, `created_at`)',
                'idx_specimens_unit_status_created' => '(`units_id`, `status`, `created_at`)',
                'idx_specimens_container_status'    => '(`container_id`, `status`, `slot_no`)',
                'idx_specimens_code'                => '(`specimens_code`)',
                'idx_specimens_expiry_status'       => '(`status`, `expiry_date`)',
            ];

            foreach ($desiredIndexes as $idxName => $cols) {
                if (!in_array($idxName, $existingNames, true)) {
                    $db->query("ALTER TABLE `specimens` ADD INDEX `{$idxName}` {$cols}");
                }
            }

            self::upsertSetting($db, 'specimens_indexes_v1', '1');
        } catch (\Throwable $e) {
            log_message('error', 'ensureSpecimenIndexes failed: ' . $e->getMessage());
        }
    }
}
