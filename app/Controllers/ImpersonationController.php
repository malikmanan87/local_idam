<?php

namespace App\Controllers;

use App\Libraries\AuditTrailService;
use App\Libraries\RoleGuard;
use App\Libraries\SystemSettingsService;

/**
 * RBM-119: User Impersonation (Admin Role 3 only, testing purpose).
 *
 * Allows an Administrator to start a temporary session as another active
 * user (including other Administrators). The original admin identity is kept
 * in session ('impersonator') so it can be restored at any time via
 * "Return to Admin".
 */
class ImpersonationController extends BaseController
{
    private const SETTING_KEY = 'impersonation_enabled';

    /**
     * Server-side DataTables endpoint for the User Impersonation tab.
     */
    public function list()
    {
        if ((int) session()->get('role') !== 3) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Access Denied.']);
        }

        $db = \Config\Database::connect();

        $draw         = (int) ($this->request->getPost('draw') ?? 1);
        $start        = max(0, (int) ($this->request->getPost('start') ?? 0));
        $length       = (int) ($this->request->getPost('length') ?? 25);
        $length       = ($length > 0 && $length <= 200) ? $length : 25;
        $searchValue  = trim((string) ($this->request->getPost('search')['value'] ?? ''));
        $roleFilter   = (int) ($this->request->getPost('role') ?? 0);
        $statusFilter = (string) ($this->request->getPost('status') ?? '');

        $recordsTotal = $db->table('users')->countAllResults();

        $builder = $db->table('users')->select('user_id, email, role, status, unit_id');

        if ($roleFilter > 0) {
            $builder->where('role', $roleFilter);
        }
        if ($statusFilter === '0' || $statusFilter === '1') {
            $builder->where('status', (int) $statusFilter);
        }
        if ($searchValue !== '') {
            $builder->like('email', $searchValue);
        }

        $recordsFiltered = $builder->countAllResults(false);

        $builder->orderBy('role', 'DESC')->orderBy('email', 'ASC');
        $builder->limit($length, $start);

        $rows = $builder->get()->getResultArray();

        $unitMap = [];
        if ($db->tableExists('units')) {
            foreach ($db->table('units')->select('units_id, units_name')->get()->getResultArray() as $u) {
                $unitMap[(int) $u['units_id']] = $u['units_name'];
            }
        }

        $roleNames = [1 => 'User', 2 => 'SuperUser', 3 => 'Admin'];
        $currentId = (int) session()->get('user_id');
        $data      = [];

        foreach ($rows as $r) {
            $userId   = (int) $r['user_id'];
            $roleId   = (int) $r['role'];
            $statusId = (int) $r['status'];

            $unitIds = array_filter(array_map('intval', explode(',', (string) ($r['unit_id'] ?? ''))));
            $unitNames = [];
            foreach ($unitIds as $uid) {
                $unitNames[] = $unitMap[$uid] ?? ('Unit #' . $uid);
            }

            $data[] = [
                'user_id'       => $userId,
                'email'         => $r['email'],
                'role'          => $roleId,
                'role_label'    => $roleNames[$roleId] ?? 'Unknown',
                'units'         => $roleId === 3 ? 'All Units' : (empty($unitNames) ? '-' : implode(', ', $unitNames)),
                'status'        => $statusId,
                'status_label'  => $statusId === 1 ? 'Active' : 'Pending',
                // Any active account except oneself and the System Owner (RBM-195) can be impersonated.
                'can_impersonate' => ($statusId === 1 && $userId !== $currentId && ! RoleGuard::isOwnerEmail($r['email'])),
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
     * Start impersonating the selected user.
     */
    public function start()
    {
        if ((int) session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Access Denied: Administrative clearance required.');
        }

        $tabUrl = base_url('admin/settings#tab-impersonation');

        if (session()->has('impersonator')) {
            return redirect()->to($tabUrl)->with('error', 'An impersonation session is already active. Return to your admin account first.');
        }

        $db       = \Config\Database::connect();
        $settings = SystemSettingsService::getAllSettings($db);

        if (($settings[self::SETTING_KEY] ?? '0') !== '1') {
            return redirect()->to($tabUrl)->with('error', 'User impersonation is disabled. Enable the master switch before testing.');
        }

        $targetId = (int) $this->request->getPost('user_id');
        $reason   = mb_substr(trim((string) $this->request->getPost('reason')), 0, 255);

        if ($targetId <= 0) {
            return redirect()->to($tabUrl)->with('error', 'Invalid user selected.');
        }

        $target = $db->table('users')->where('user_id', $targetId)->get()->getRowArray();

        if (! $target) {
            return redirect()->to($tabUrl)->with('error', 'User account not found.');
        }
        if ((int) $target['status'] !== 1) {
            return redirect()->to($tabUrl)->with('error', 'Only active user accounts can be impersonated.');
        }
        if ($targetId === (int) session()->get('user_id')) {
            return redirect()->to($tabUrl)->with('error', 'You are already logged in as this user.');
        }

        // RBM-195: Pemilik Sistem tidak boleh disamar oleh Admin lain
        if (RoleGuard::isOwnerEmail($target['email'])) {
            AuditTrailService::log('SECURITY', 'IMPERSONATION_DENIED', "Denied impersonation of System Owner {$target['email']}", 'user:' . $targetId);

            return redirect()->to($tabUrl)->with('error', 'The System Owner account cannot be impersonated.');
        }

        $adminId    = (int) session()->get('user_id');
        $adminEmail = session()->get('email') ?: 'unknown';
        $snapshot   = [
            'user_id'    => $adminId,
            'email'      => session()->get('email'),
            'username'   => session()->get('username'),
            'role'       => (int) session()->get('role'),
            'unit_id'    => session()->get('unit_id') ?? [],
            'status'     => (int) session()->get('status'),
            'started_at' => time(),
            'reason'     => $reason,
        ];

        $session = session();
        $session->set('impersonator', $snapshot);
        $session->set($this->buildSessionData($target));
        $session->regenerate(true);

        AuditTrailService::log(
            'SECURITY',
            'IMPERSONATION_START',
            "Admin {$adminEmail} logged in as {$target['email']} (Role " . (int) $target['role'] . ')'
                . ($reason !== '' ? " | Reason: {$reason}" : ''),
            'user:' . $targetId,
            ['performed_by' => $adminEmail, 'user_id' => $adminId, 'user_role' => 3]
        );

        return redirect()->to(base_url('/'))
            ->with('success', 'Impersonation started. You are now logged in as ' . $target['email'] . '.');
    }

    /**
     * Stop impersonating and restore the original Administrator session.
     */
    public function stop()
    {
        $session  = session();
        $snapshot = $session->get('impersonator');

        if (! is_array($snapshot) || empty($snapshot['user_id'])) {
            return redirect()->to(base_url('/'))->with('error', 'No impersonation session is active.');
        }

        $targetEmail = (string) ($session->get('email') ?? 'unknown');
        $adminEmail  = (string) ($snapshot['email'] ?? 'Administrator');

        $session->remove('impersonator');
        $session->set([
            'user_id'   => (int) $snapshot['user_id'],
            'email'     => $snapshot['email'],
            'username'  => $snapshot['username'],
            'role'      => (int) $snapshot['role'],
            'unit_id'   => $snapshot['unit_id'] ?? [],
            'status'    => (int) $snapshot['status'],
            'logged_in' => true,
        ]);
        $session->regenerate(true);

        AuditTrailService::log(
            'SECURITY',
            'IMPERSONATION_STOP',
            "Admin {$adminEmail} ended impersonation of {$targetEmail}",
            'user:' . (int) $snapshot['user_id'],
            ['performed_by' => $adminEmail, 'user_id' => (int) $snapshot['user_id'], 'user_role' => 3]
        );

        return redirect()->to(base_url('admin/settings#tab-impersonation'))
            ->with('success', 'Impersonation ended. Welcome back, ' . $adminEmail . '.');
    }

    /**
     * Enable/disable the impersonation master switch.
     */
    public function toggle()
    {
        if ((int) session()->get('role') !== 3) {
            return redirect()->to(base_url('/'))->with('error', 'Access Denied: Administrative clearance required.');
        }

        $db      = \Config\Database::connect();
        $enabled = $this->request->getPost('impersonation_enabled') ? '1' : '0';

        SystemSettingsService::upsertSetting($db, self::SETTING_KEY, $enabled);

        $actor  = session()->get('username') ?: (session()->get('email') ?: 'Admin');
        $userId = session()->get('user_id') ? (int) session()->get('user_id') : null;
        $label  = $enabled === '1' ? 'IMPERSONATION_ENABLED' : 'IMPERSONATION_DISABLED';

        SystemSettingsService::logAudit($db, $label, 'User impersonation master switch set to ' . strtoupper($enabled), $actor, $userId);
        AuditTrailService::log('SECURITY', $label, 'User impersonation master switch set to ' . strtoupper($enabled), 'impersonation_switch');

        return redirect()->to(base_url('admin/settings#tab-impersonation'))
            ->with('success', 'User impersonation is now ' . ($enabled === '1' ? 'ENABLED' : 'DISABLED') . '.');
    }

    /**
     * Build the session payload for a target user (mirrors SessionController::set()).
     */
    private function buildSessionData(array $user): array
    {
        $usernamePrefix = str_replace('@unisza.edu.my', '', (string) $user['email']);

        $rawUnitIds          = $user['unit_id'] ?? [];
        $normalizedUnitArray = [];

        if (is_array($rawUnitIds)) {
            $normalizedUnitArray = $rawUnitIds;
        } elseif (is_string($rawUnitIds) && str_contains($rawUnitIds, ',')) {
            $normalizedUnitArray = explode(',', $rawUnitIds);
        } elseif (! empty($rawUnitIds)) {
            $normalizedUnitArray = [$rawUnitIds];
        }

        return [
            'user_id'   => (int) $user['user_id'],
            'email'     => $user['email'],
            'username'  => $usernamePrefix,
            'role'      => (int) $user['role'],
            'unit_id'   => array_map('intval', array_map('trim', $normalizedUnitArray)),
            'status'    => (int) $user['status'],
            'logged_in' => true,
        ];
    }
}
