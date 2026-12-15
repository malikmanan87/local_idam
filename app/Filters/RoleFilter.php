<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        
        // 1. Dapatkan path URI semasa
        $uri = trim(service('uri')->getPath(), '/');

        // 2. Senarai laluan awam asas (Laluan '/' dikeluarkan agar Dashboard memerlukan sesi aktif)
        $isOpenRoute = url_is('login') ||
            url_is('newuser') ||
            url_is('newuser/*') ||
            url_is('forms/logout') ||
            url_is('forms/session') ||
            url_is('forms/session/*');

        // =========================================================================
        // 🛠️ SEMAKAN MOD PENYELENGGARAAN GLOBAL (HANYA ADMIN ROLE 3 DIBENARKAN)
        // =========================================================================
        $db = \Config\Database::connect();
        $maintenanceState = \App\Libraries\SystemSettingsService::getMaintenanceState($db);

        // RBM-119: Sesi yang sedang menyamar (impersonation) dikecualikan daripada
        // sekatan Maintenance Mode supaya admin boleh menamatkan penyamaran
        // (Return to Admin) walaupun sistem dikunci. Sekatan peranan biasa
        // di bawah masih terpakai.
        $isImpersonating = $session->has('impersonator');

        if ($maintenanceState['is_active'] && ! $isImpersonating) {
            $userRole = (int)($session->get('role') ?? 0);

            // Hanya Admin (Role 3) dibenarkan akses sistem semasa Maintenance Mode aktif
            if ($userRole !== 3) {
                $hasSession = $session->has('user_id') && $userRole !== 0;

                // Jika Force Logout diaktifkan dan bukan admin masih mempunyai sesi aktif, tamatkan sesi
                if ($hasSession && $maintenanceState['force_logout']) {
                    $session->destroy();
                    $hasSession = false;
                }

                if (!$hasSession) {
                    if (!url_is('forms/logout')) {
                        if ($request->isAJAX()) {
                            return service('response')->setStatusCode(401)->setJSON([
                                'session_expired' => true,
                                'logout_reason'   => 'maintenance',
                                'redirect' => base_url('forms/logout?reason=maintenance')
                            ]);
                        }
                        return redirect()->to(base_url('forms/logout?reason=maintenance'));
                    }

                    return;
                }

                $maintenanceAllowed = ['forms/logout', 'forms/session', 'forms/session/set'];
                if (!in_array($uri, $maintenanceAllowed, true)) {
                    if ($request->isAJAX()) {
                        return service('response')->setStatusCode(503)->setJSON([
                            'error' => 'System is currently in Maintenance Mode. Only Administrators have access.'
                        ]);
                    }

                    $data['reason'] = $maintenanceState['reason'];
                    $data['eta']    = $maintenanceState['eta'];

                    $response = service('response');
                    $response->setStatusCode(503);
                    $response->setBody(view('errors/html/production_maintenance', $data));
                    return $response;
                }
            }
        }
        // =========================================================================

        // 3. Jika laluan semasa adalah laluan awam (Mod Biasa), lepaskan terus
        if ($isOpenRoute) {
            return;
        }

        // 4. Sekatan jika tiada sesi aktif (Mod Biasa) -> Hantar ke forms/logout
        if (!$session->has('user_id')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'session_expired' => true,
                        'logout_reason' => 'timeout',
                        'message' => 'Your session expired due to inactivity. Please log in again.',
                        'redirect' => base_url('forms/logout?reason=timeout')
                    ]);
            }

            return redirect()->to(base_url('forms/logout'))
                ->with('logout_reason', 'timeout')
                ->with('info', 'Your session expired due to inactivity. Please log in again.');
        }

        // 5. Sekatan jika akaun masih pending (Status 0)
        if ((int)$session->get('status') === 0) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'error' => 'Your access request has already been submitted and is currently awaiting Administrator approval.'
                    ]);
            }

            return redirect()->to(base_url('newuser'))
                ->with('error', 'Your access request has already been submitted and is currently awaiting Administrator approval.');
        }

        // 6. Penguatkuasaan sekatan peranan berasaskan argumen routes
        if ($arguments) {
            $role = (int)$session->get('role');
            if (!in_array($role, array_map('intval', $arguments))) {
                if ($request->isAJAX()) {
                    return service('response')
                        ->setStatusCode(403)
                        ->setJSON([
                            'error' => 'Access Denied: You do not possess the required security clearance for that workstation.'
                        ]);
                }

                return redirect()->to(base_url('/'))->with('error', 'Access Denied: You do not possess the required security clearance for that workstation.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Disregard
    }
}