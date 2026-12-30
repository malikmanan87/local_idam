<?php

namespace App\Controllers;

use App\Libraries\AuditTrailService;
use App\Libraries\SystemSettingsService;

class AdminController extends BaseController
{
    /**
     * Memaparkan Halaman Tetapan Suis Admin, Pengumuman, Log Audit & Kesihatan Sistem
     */
    public function settings()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Access Denied: Administrative matrix clearance required.');
        }

        $db = \Config\Database::connect();
        SystemSettingsService::ensureAuditTable($db);

        $state = SystemSettingsService::getMaintenanceState($db);
        $allSettings = SystemSettingsService::getAllSettings($db);
        $auditLogs = $db->table('maintenance_audit_logs')
            ->orderBy('created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        // Auto-backup daily check: tampilkan banner jika tiada backup untuk hari ini
        $today       = date('Y-m-d');
        $lastBackup  = trim($allSettings['last_full_backup_at'] ?? '');
        $backupToday = false;

        if (!empty($lastBackup)) {
            $backupDate = date('Y-m-d', strtotime($lastBackup));
            if ($backupDate === $today) {
                $backupToday = true;
            }
        }

        $data = [
            'maintenance_active'   => $state['manual_active'] ? 1 : 0,
            'is_effective_active'  => $state['is_active'],
            'scheduled_active'     => $state['scheduled_active'],
            'current_reason'       => $state['settings']['maintenance_reason'] ?? '',
            'maintenance_eta'      => $state['eta'],
            'schedule_enabled'     => $state['schedule_enabled'] ? 1 : 0,
            'maintenance_start_at' => $state['start_at'],
            'maintenance_end_at'   => $state['end_at'],
            'force_logout'         => $state['force_logout'] ? 1 : 0,
            'announcement_active'  => $state['announcement_active'] ? 1 : 0,
            'announcement_type'    => $state['announcement_type'],
            'announcement_text'    => $state['announcement_text'],
            'audit_logs'           => $auditLogs,
            'system_health'        => SystemSettingsService::getSystemHealth($db),
            'reset_state'          => SystemSettingsService::getDataResetState($db),
            'impersonation_enabled' => ($allSettings['impersonation_enabled'] ?? '0') === '1',
            'relocate_enabled'     => ($allSettings['relocate_enabled'] ?? '0') === '1',
            'backup_today'         => $backupToday,
        ];

        return view('admin/settings', $data);
    }

    /**
     * Memproses Tetapan Maintenance Mode, Jadual, ETA & Force Logout
     */
    public function saveSettings()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized operation attempted.');
        }

        $db = \Config\Database::connect();
        $prevState = SystemSettingsService::getMaintenanceState($db);

        $modeValue       = $this->request->getPost('maintenance_mode') ? '1' : '0';
        $reasonValue     = trim((string)$this->request->getPost('maintenance_reason')) ?: 'The system is currently undergoing scheduled maintenance optimization.';
        $etaValue        = trim((string)$this->request->getPost('maintenance_eta'));
        $scheduleEnabled = $this->request->getPost('maintenance_schedule_enabled') ? '1' : '0';
        $startAt         = trim((string)$this->request->getPost('maintenance_start_at'));
        $endAt           = trim((string)$this->request->getPost('maintenance_end_at'));
        $forceLogout     = ($modeValue === '1' || $scheduleEnabled === '1') ? '1' : '0';

        SystemSettingsService::upsertSetting($db, 'maintenance_mode', $modeValue);
        SystemSettingsService::upsertSetting($db, 'maintenance_reason', $reasonValue);
        SystemSettingsService::upsertSetting($db, 'maintenance_eta', $etaValue);
        SystemSettingsService::upsertSetting($db, 'maintenance_schedule_enabled', $scheduleEnabled);
        SystemSettingsService::upsertSetting($db, 'maintenance_start_at', $startAt);
        SystemSettingsService::upsertSetting($db, 'maintenance_end_at', $endAt);
        SystemSettingsService::upsertSetting($db, 'maintenance_force_logout', $forceLogout);

        $actor = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;

        $actionLabel = $modeValue === '1'
            ? 'MAINTENANCE_ON'
            : ($prevState['manual_active'] ? 'MAINTENANCE_OFF' : 'SETTINGS_UPDATED');

        $detailParts = [
            'Mode: ' . ($modeValue === '1' ? 'ON' : 'OFF'),
            'Force Logout: ' . ($forceLogout === '1' ? 'Yes' : 'No'),
        ];
        if ($scheduleEnabled === '1' && $startAt !== '') {
            $detailParts[] = 'Schedule: ' . $startAt . ($endAt !== '' ? ' -> ' . $endAt : '');
        }
        if ($etaValue !== '') {
            $detailParts[] = 'ETA: ' . $etaValue;
        }
        $detailParts[] = 'Reason: ' . $reasonValue;

        SystemSettingsService::logAudit($db, $actionLabel, implode(' | ', $detailParts), $actor, $userId);
        AuditTrailService::log('SYSTEM', $actionLabel, implode(' | ', $detailParts), 'maintenance_mode');

        return redirect()->back()->with('success', 'Maintenance Mode configuration synchronized successfully.');
    }

    /**
     * RBM-173: Suis utama Relocate (Admin Role 3 sahaja).
     * Bila OFF (atau tiada rekod), butang Relocate dikunci dan endpoint relocateStorage ditolak.
     */
    public function saveRelocateSwitch()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized operation attempted.');
        }

        $db      = \Config\Database::connect();
        $enabled = $this->request->getPost('relocate_enabled') ? '1' : '0';

        SystemSettingsService::upsertSetting($db, 'relocate_enabled', $enabled);

        $actor  = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;
        $label  = $enabled === '1' ? 'RELOCATE_ENABLED' : 'RELOCATE_DISABLED';
        $stateText = $enabled === '1' ? 'ENABLED' : 'DISABLED';

        SystemSettingsService::logAudit($db, $label, 'Storage relocation master switch set to ' . $stateText, $actor, $userId);
        AuditTrailService::log('MAINTENANCE', $label, 'Storage relocation master switch set to ' . $stateText, 'relocate_switch');

        return redirect()->to(base_url('admin/settings#tab-maintenance'))
            ->with('success', 'Storage relocation is now ' . ($enabled === '1' ? 'ENABLED' : 'LOCKED') . '.');
    }

    /**
     * Memproses Tetapan Pengumuman Global (Global Announcement Banner)
     */
    public function saveAnnouncement()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized operation attempted.');
        }

        $db = \Config\Database::connect();

        $active = $this->request->getPost('system_announcement_active') ? '1' : '0';
        $type   = in_array($this->request->getPost('system_announcement_type'), ['info', 'warning', 'danger'], true)
            ? (string)$this->request->getPost('system_announcement_type')
            : 'info';
        $text   = trim((string)$this->request->getPost('system_announcement_text'));

        SystemSettingsService::upsertSetting($db, 'system_announcement_active', $active);
        SystemSettingsService::upsertSetting($db, 'system_announcement_type', $type);
        SystemSettingsService::upsertSetting($db, 'system_announcement_text', $text);

        $actor  = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;
        $action = $active === '1' ? 'ANNOUNCEMENT_ON' : 'ANNOUNCEMENT_OFF';

        SystemSettingsService::logAudit(
            $db,
            $action,
            'Type: ' . strtoupper($type) . ' | Message: ' . ($text !== '' ? $text : '(empty)'),
            $actor,
            $userId
        );
        AuditTrailService::log(
            'SYSTEM',
            $action,
            'Type: ' . strtoupper($type) . ' | Message: ' . ($text !== '' ? $text : '(empty)'),
            'system_announcement'
        );

        return redirect()->to(base_url('admin/settings#tab-announcement'))->with('success', 'Global announcement settings updated.');
    }

    /**
     * Memaparkan halaman Audit Trail Log berpusat (Role 2 & 3)
     */
    public function auditTrail()
    {
        if (!in_array((int)session()->get('role'), [2, 3], true)) {
            return redirect()->to(base_url('/'))->with('error', 'Access Denied.');
        }

        $db = \Config\Database::connect();
        AuditTrailService::ensureTable($db);

        return view('admin/audit_trail');
    }

    /**
     * Endpoint AJAX DataTables untuk Audit Trail Log berpusat
     */
    public function auditTrailAjax()
    {
        if (!in_array((int)session()->get('role'), [2, 3], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Access Denied.']);
        }

        $db = \Config\Database::connect();
        AuditTrailService::ensureTable($db);

        $draw        = (int)($this->request->getPost('draw') ?? 1);
        $start       = max(0, (int)($this->request->getPost('start') ?? 0));
        $length      = (int)($this->request->getPost('length') ?? 25);
        $searchValue = trim((string)($this->request->getPost('search')['value'] ?? ''));
        $module      = trim((string)($this->request->getPost('module') ?? 'ALL'));
        $startDate   = trim((string)($this->request->getPost('start_date') ?? ''));
        $endDate     = trim((string)($this->request->getPost('end_date') ?? ''));

        $builder = $db->table('system_audit_logs');
        $recordsTotal = $db->table('system_audit_logs')->countAllResults();

        if ($module !== '' && $module !== 'ALL') {
            $builder->where('module', strtoupper($module));
        }
        if ($startDate !== '') {
            $builder->where('created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $builder->where('created_at <=', $endDate . ' 23:59:59');
        }
        if ($searchValue !== '') {
            $builder->groupStart()
                ->like('module', $searchValue)
                ->orLike('action', $searchValue)
                ->orLike('target_id', $searchValue)
                ->orLike('description', $searchValue)
                ->orLike('performed_by', $searchValue)
                ->orLike('ip_address', $searchValue)
                ->groupEnd();
        }

        $recordsFiltered = $builder->countAllResults(false);

        $builder->orderBy('created_at', 'DESC');
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();
        $roleNames = [1 => 'User', 2 => 'SuperUser', 3 => 'Admin'];

        $data = [];
        foreach ($rows as $r) {
            $rInt = $r['user_role'] !== null ? (int)$r['user_role'] : 0;
            $data[] = [
                'id'           => (int)$r['id'],
                'created_at'   => date('d-m-Y H:i:s', strtotime($r['created_at'])),
                'module'       => $r['module'],
                'action'       => $r['action'],
                'target_id'    => $r['target_id'] ?: '-',
                'description'  => $r['description'],
                'performed_by' => $r['performed_by'],
                'user_role'    => $roleNames[$rInt] ?? 'Guest/System',
                'ip_address'   => $r['ip_address'] ?: '-',
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * Menjana Full Database Backup (.sql) ke writable/backups/
     */
    public function backupDatabase()
    {
        if ((int)session()->get('role') !== 3) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized.']);
        }

        $actor  = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;
        $role   = (int)session()->get('role');
        session_write_close();

        try {
            $db = \Config\Database::connect();
            $backup = SystemSettingsService::generateFullSqlBackup($db);

            AuditTrailService::log(
                'SYSTEM',
                'FULL_BACKUP',
                "Generated full database backup {$backup['filename']} ({$backup['size_kb']} KB)",
                $backup['filename'],
                ['performed_by' => $actor, 'user_id' => $userId, 'user_role' => $role]
            );

            return $this->response->setJSON([
                'success'      => true,
                'filename'     => $backup['filename'],
                'backup_at'    => $backup['backup_at'],
                'size_kb'      => $backup['size_kb'],
                'download_url' => parse_url(base_url('admin/downloadBackup/' . rawurlencode($backup['filename'])), PHP_URL_PATH),
                'csrf_token'   => csrf_token(),
                'csrf_hash'    => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'backupDatabase failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'success'    => false,
                'message'    => 'Backup failed: ' . $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Muat turun fail backup .sql secara selamat (Admin Role 3 sahaja)
     */
    public function downloadBackup(string $filename)
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized.');
        }

        session_write_close();

        $safeName = basename($filename);
        if (!preg_match('/^idam_backup_\d{8}_\d{6}(?:_[a-f0-9]{8})?\.(sql(\.gz)?|zip)$/', $safeName)) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Invalid backup filename.');
        }

        $path = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Backup file not found on server.');
        }

        @set_time_limit(0);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $mime = str_ends_with($safeName, '.zip')
            ? 'application/zip'
            : (str_ends_with($safeName, '.gz') ? 'application/gzip' : 'application/sql');
        header('X-Accel-Buffering: no');
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        $fp = fopen($path, 'rb');
        if ($fp !== false) {
            while (!feof($fp)) {
                echo fread($fp, 65536);
            }
            fclose($fp);
        }
        flush();
        exit;
    }

    /**
     * Melaksanakan Conditional Data Reset (Syarat: Role 3 + Maintenance Mode ON + Full Backup <= 30m + CONFIRM RESET)
     */
    public function executeDataReset()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized operation attempted.');
        }

        $db = \Config\Database::connect();
        $resetState = SystemSettingsService::getDataResetState($db);

        if (!$resetState['allow_reset']) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Data Reset module is disabled by server configuration (.env).');
        }
        if (!$resetState['maintenance_active']) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Precondition failed: Maintenance Mode must be ACTIVE before executing Data Reset.');
        }
        if (!$resetState['backup_valid']) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Precondition failed: A verified Full Database Backup within the last 30 minutes is required.');
        }

        $confirmPhrase = trim((string)$this->request->getPost('confirm_phrase'));
        if ($confirmPhrase !== 'CONFIRM RESET') {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Confirmation phrase mismatch. Data Reset aborted.');
        }

        $targets = $this->request->getPost('reset_targets') ?? [];
        if (!is_array($targets) || empty($targets)) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Please select at least one target to reset.');
        }

        $cleared = [];
        $db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            if (in_array('specimens', $targets, true) && $db->tableExists('specimens')) {
                $db->query('TRUNCATE TABLE `specimens`');
                $cleared[] = 'specimens';
            }
            if (in_array('system_audit_logs', $targets, true) && $db->tableExists('system_audit_logs')) {
                $db->query('TRUNCATE TABLE `system_audit_logs`');
                $cleared[] = 'system_audit_logs';
            }
            if (in_array('maintenance_audit_logs', $targets, true) && $db->tableExists('maintenance_audit_logs')) {
                $db->query('TRUNCATE TABLE `maintenance_audit_logs`');
                $cleared[] = 'maintenance_audit_logs';
            }
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS = 1');
        }

        if (in_array('log_files', $targets, true)) {
            $logFiles = glob(WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'log-*.log') ?: [];
            $deletedLogs = 0;
            foreach ($logFiles as $lf) {
                if (is_file($lf) && @unlink($lf)) {
                    $deletedLogs++;
                }
            }
            $cleared[] = "writable/logs ({$deletedLogs} file(s))";
        }

        $actor = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;
        $summary = 'Cleared: ' . implode(', ', $cleared) . ' | Backup Ref: ' . $resetState['backup_file'];

        SystemSettingsService::logAudit($db, 'DATA_RESET_COMPLETED', $summary, $actor, $userId);
        AuditTrailService::log('SYSTEM', 'DATA_RESET_COMPLETED', $summary, $resetState['backup_file']);

        return redirect()->to(base_url('admin/settings#tab-reset'))
            ->with('success', 'Conditional Data Reset completed safely. ' . $summary);
    }

    /**
     * Memulihkan pangkalan data daripada fail backup .sql (Syarat: Role 3 + Maintenance Mode ON + CONFIRM RESTORE)
     */
    public function restoreBackup()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized operation attempted.');
        }

        $db = \Config\Database::connect();
        $resetState = SystemSettingsService::getDataResetState($db);

        if (!$resetState['allow_reset']) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Data Reset & Restore module is disabled via .env.');
        }
        if (!$resetState['maintenance_active']) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Precondition failed: Maintenance Mode must be ACTIVE before restoring a backup.');
        }

        $confirmPhrase = trim((string)$this->request->getPost('confirm_phrase'));
        if ($confirmPhrase !== 'CONFIRM RESTORE') {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Confirmation phrase mismatch. Database restore aborted.');
        }

        $filename = trim((string)$this->request->getPost('backup_file'));

        try {
            $result = SystemSettingsService::restoreSqlBackup($db, $filename);

            $actor  = session()->get('username') ?: (session()->get('email') ?: 'Admin');
            $userId = session()->get('user_id') ? (int)session()->get('user_id') : null;
            $msg    = "Restored database from {$result['filename']} ({$result['statements']} SQL statements executed)";

            SystemSettingsService::logAudit($db, 'DATABASE_RESTORED', $msg, $actor, $userId);
            AuditTrailService::log('SYSTEM', 'DATABASE_RESTORED', $msg, $result['filename']);

            return redirect()->to(base_url('admin/settings#tab-reset'))->with('success', $msg);
        } catch (\Throwable $e) {
            log_message('error', 'restoreBackup failed: ' . $e->getMessage());
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    /**
     * Padam fail backup dari public/backups/ selepas dimuat turun
     */
    public function deleteBackup()
    {
        if ((int)session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Unauthorized.');
        }

        $safeName = basename(trim((string)$this->request->getPost('backup_file')));
        if (!preg_match('/^idam_backup_\d{8}_\d{6}(?:_[a-f0-9]{8})?\.(sql(\.gz)?|zip)$/', $safeName)) {
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Invalid backup filename.');
        }

        $path = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($path) && @unlink($path)) {
            AuditTrailService::log('SYSTEM', 'BACKUP_DELETED', "Deleted backup file {$safeName} from writable/backups/", $safeName);
            return redirect()->to(base_url('admin/settings#tab-reset'))->with('success', "Backup file {$safeName} deleted.");
        }

        return redirect()->to(base_url('admin/settings#tab-reset'))->with('error', 'Backup file not found.');
    }

    /**
     * RBM-127: Change Log — paparkan view Change Log (data dimuat melalui AJAX).
     * Role 3 sahaja.
     */
    public function changeLog()
    {
        if ((int) session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Access Denied: Administrative clearance required.');
        }

        return view('admin/change_log');
    }

    /**
     * RBM-127: Change Log AJAX — baca rules.md dan balik JSON entri RBM.
     * Role 3 sahaja. Tidak menggunakan shell_exec / git — selamat untuk server live.
     */
    public function changeLogAjax()
    {
        if ((int) session()->get('role') !== 3) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Access Denied.']);
        }

        $path = dirname(APPPATH) . DIRECTORY_SEPARATOR . 'rules.md';
        $entries = [];
        $error   = '';

        if (!is_file($path)) {
            $error = 'rules.md not found.';
        } else {
            try {
                $content = file_get_contents($path);
                foreach (explode("\n", $content) as $rawLine) {
                    $line = rtrim($rawLine, "\r");
                    // Format: | **RBM-114** | Tajuk | modul | status | commit |
                    // RBM-194: hanya nombor (boleh berhuruf, cth. 96b) dan tajuk disemak, supaya baris
                    // REVERTED / DIBATALKAN atau format status/commit yang berbeza tidak tercicir.
                    if (preg_match('/^\|\s*\*\*RBM-(\d+)([a-z]?)\*\*\s*\|(.+?)\|/', $line, $m)) {
                        // Buang penanda Markdown (**tebal**, *condong*, `kod`). Tajuk di-escape oleh view.
                        $title = str_replace('`', '', $m[3]);
                        $title = preg_replace('/(\*{1,2})(?=\S)(.+?)(?<=\S)\1/', '$2', $title) ?? $title;

                        $entries[] = [
                            'rbm'   => 'RBM-' . $m[1] . $m[2],
                            'num'   => (int) $m[1],
                            'title' => trim($title),
                        ];
                    }
                }
                usort($entries, fn($a, $b) => [$b['num'], $b['rbm']] <=> [$a['num'], $a['rbm']]);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON([
                'success' => empty($error),
                'error'   => $error,
                'entries' => $entries,
            ]);
    }
}
