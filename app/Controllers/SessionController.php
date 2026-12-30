<?php

namespace App\Controllers;

use App\Libraries\AuditTrailService;
use App\Libraries\SystemSettingsService;
use App\Libraries\UnitScope;
use App\Models\UsersModel;

class SessionController extends BaseController
{
    public function index()
    {
        return view('forms/session');
    }

    public function set()
    {
        // RBM-90: Semak header Referer — hanya terima SSO daripada iStaff
        $referer = $this->request->getServer('HTTP_REFERER') ?? '';

        if (empty($referer) || !str_contains($referer, 'istaff.unisza.edu.my')) {
            $clientIp = $this->request->getIPAddress();
            log_message('warning', '[SSO] Referer tidak sah: IP=' . $clientIp . ' Referer=' . $referer);
            return redirect()->to(base_url('forms/session'))
                ->with('error', 'Please log in through iStaff.');
        }

        $rawInput = trim($this->request->getVar('idpengguna') ?? '');

        if (empty($rawInput)) {
            return redirect()->to(base_url('forms/session'))
                ->with('error', 'Authentication failed: Missing identification token from external provider.');
        }

        $usernamePrefix = str_replace('@unisza.edu.my', '', $rawInput);
        $email = strtolower($usernamePrefix . '@unisza.edu.my');

        $userModel = new UsersModel();
        $user = $userModel->where('email', $email)->first();

        // If NEW USER (Not found in DB) -> Redirect straight to newuser form
        if (!$user) {
            return redirect()->to(base_url('newuser'))
                ->withInput()
                ->with('error', 'Account "' . esc($email) . '" is not registered. Please submit an access request using the form below.');
        }

        // If user exists but is pending/inactive (Status 0) -> Redirect to newuser page
        if ((int)$user['status'] !== 1) {
            return redirect()->to(base_url('newuser'))
                ->with('error', 'Your access request for account "' . esc($email) . '" is currently pending Administrator approval.');
        }

        // Data Normalization Pipeline
        $rawUnitIds = $user['unit_id'] ?? [];
        $normalizedUnitArray = [];

        if (is_array($rawUnitIds)) {
            $normalizedUnitArray = $rawUnitIds;
        } elseif (is_string($rawUnitIds) && strpos($rawUnitIds, ',') !== false) {
            $normalizedUnitArray = explode(',', $rawUnitIds);
        } elseif (!empty($rawUnitIds)) {
            $normalizedUnitArray = [$rawUnitIds];
        }

        $finalSessionUnits = array_map('intval', array_map('trim', $normalizedUnitArray));

        // Set Active Session Storage Parameters
        session()->set([
            'user_id'   => $user['user_id'],
            'email'     => $user['email'],
            'username'  => $usernamePrefix,
            'role'      => (int)$user['role'],
            'unit_id'   => $finalSessionUnits,
            'status'    => (int)$user['status'],
            'logged_in' => true
        ]);
        UnitScope::setAdminUnits([]); // RBM-196: log masuk baharu bermula dengan All Units

        AuditTrailService::log('AUTH', 'LOGIN', "User {$user['email']} logged in (Role {$user['role']})", "user:{$user['user_id']}");

        return redirect()->to(base_url('/'))
            ->with('success', 'Welcome back! Session synchronized successfully.');
    }

    /**
     * Clears all session traces and renders standalone English instructions view
     */
    // public function logoutPage()
    // {
    //     session()->destroy();
    //     return view('forms/logout');
    // }

    public function logoutPage()
    {
        $session = session();

        $infoMessage = $session->getFlashdata('info') ?? $session->getFlashdata('error');
        $flashReason = $session->getFlashdata('logout_reason');
        $queryReason = $this->request->getGet('reason');

        // Tentukan sebab sebenar pengguna sampai ke halaman ini supaya mesej
        // yang dipaparkan tepat (manual / timeout / maintenance).
        $allowedReasons = ['manual', 'timeout', 'maintenance'];
        $reason         = 'manual';

        if (is_string($queryReason) && in_array($queryReason, $allowedReasons, true)) {
            $reason = $queryReason;
        } elseif (is_string($flashReason) && in_array($flashReason, $allowedReasons, true)) {
            $reason = $flashReason;
        } elseif (! empty($infoMessage)) {
            $reason = 'timeout';
        }

        if ($session->has('user_id')) {
            AuditTrailService::log(
                'AUTH',
                'LOGOUT',
                'User ' . ($session->get('email') ?? 'unknown') . ' logged out (' . $reason . ')',
                'user:' . $session->get('user_id')
            );
        }

        $maintenanceReason = '';
        $maintenanceEta    = '';

        if ($reason === 'maintenance') {
            try {
                $state = SystemSettingsService::getMaintenanceState(\Config\Database::connect());
                $maintenanceReason = $state['reason'] ?? '';
                $maintenanceEta    = $state['eta'] ?? '';
            } catch (\Throwable $e) {
                log_message('error', 'logoutPage: gagal membaca state maintenance: ' . $e->getMessage());
            }
        }

        $session->destroy(); // 🌟 Memusnahkan semua data sesi (role, user_id dll)

        // Paparkan halaman logout dengan mesej mengikut sebab sebenar
        return view('forms/logout', [
            'reason'            => $reason,
            'infoMessage'       => $infoMessage,
            'maintenanceReason' => $maintenanceReason,
            'maintenanceEta'    => $maintenanceEta,
        ]);
    }

    /**
     * Serve user profile avatar safely from writable/uploads/avatars
     */
    public function avatar($userId)
    {
        $uid = (int) $userId;
        $matches = glob(WRITEPATH . 'uploads/avatars/avatar_' . $uid . '.*') ?: [];
        if (empty($matches) || !is_file($matches[0])) {
            return $this->response->setStatusCode(404);
        }

        $filePath = $matches[0];
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody(file_get_contents($filePath));
    }

    /**
     * Upload / Update user profile avatar (stored in writable/uploads/avatars without DB schema changes)
     */
    public function uploadAvatar()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request method.']);
        }

        $userId = (int)(session('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['session_expired' => true]);
        }

        $file = $this->request->getFile('avatar');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            $errDetail = $file ? $file->getErrorString() : 'No file received';
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Invalid image file: ' . $errDetail,
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Image size must not exceed 2MB.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower($file->getExtension() ?: $file->guessExtension());
        if (!in_array($ext, $allowedExt, true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Only JPG, PNG, or WEBP images are allowed.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $uploadDir = WRITEPATH . 'uploads/avatars/';
        try {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Remove any previous avatar file for this user
            foreach (glob($uploadDir . 'avatar_' . $userId . '.*') ?: [] as $oldFile) {
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            $newName = 'avatar_' . $userId . '.' . $ext;
            $file->move($uploadDir, $newName);

            return $this->response->setJSON([
                'success'    => true,
                'message'    => 'Profile picture updated successfully.',
                'avatar_url' => base_url('profile/avatar/' . $userId) . '?v=' . time(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[uploadAvatar] ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Server failed to save avatar: ' . $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Remove user profile avatar and revert to default icon
     */
    public function removeAvatar()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request method.']);
        }

        $userId = (int)(session('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['session_expired' => true]);
        }

        $uploadDir = WRITEPATH . 'uploads/avatars/';
        foreach (glob($uploadDir . 'avatar_' . $userId . '.*') ?: [] as $oldFile) {
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        return $this->response->setJSON([
            'success'    => true,
            'message'    => 'Profile picture removed.',
            'csrf_token' => csrf_token(),
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    /**
     * Save the user's wallpaper preference (preset key or original video)
     */
    public function setWallpaper()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request method.']);
        }

        $userId = (int)(session('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['session_expired' => true]);
        }

        $allowedKeys = ['video', 'wp-01', 'wp-02', 'wp-03', 'wp-04', 'wp-05', 'wp-06', 'wp-07', 'wp-08', 'wp-09', 'wp-10', 'wp-11', 'wp-12'];
        $key = trim((string)($this->request->getPost('key') ?? ''));

        if (!in_array($key, $allowedKeys, true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Invalid wallpaper selection.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $dir = WRITEPATH . 'uploads/wallpapers/';
        try {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $payload = json_encode([
                'key'        => $key,
                'updated_at' => date('Y-m-d H:i:s'),
            ], JSON_PRETTY_PRINT);

            if (file_put_contents($dir . 'user_' . $userId . '.json', $payload) === false) {
                throw new \RuntimeException('Unable to write wallpaper preference file.');
            }

            return $this->response->setJSON([
                'success'       => true,
                'message'       => 'Wallpaper updated successfully.',
                'key'           => $key,
                'wallpaper_url' => $key === 'video' ? '' : base_url('assets/wallpapers/' . $key . '.svg'),
                'csrf_token'    => csrf_token(),
                'csrf_hash'     => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[setWallpaper] ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Failed to save wallpaper: ' . $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Extend active session lifetime without reloading the page
     */
    public function refreshSession()
    {
        if (!session('user_id')) {
            return $this->response->setStatusCode(401)->setJSON(['session_expired' => true]);
        }

        // Touch session data to guarantee timestamp refresh
        session()->set('last_refreshed_at', date('Y-m-d H:i:s'));

        return $this->response->setJSON([
            'success'     => true,
            'message'     => 'Your session has been refreshed for another 30 minutes.',
            'server_time' => date('h:i A'),
        ]);
    }
}
