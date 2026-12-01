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
        $auditLogs = $db->table('maintenance_audit_logs')
            ->orderBy('created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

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
        $forceLogout     = $this->request->getPost('maintenance_force_logout') ? '1' : '0';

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
}
