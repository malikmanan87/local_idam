<?php

namespace App\Controllers;

use App\Libraries\DailyBackup;

/**
 * RBM-198: Titik cetusan senyap untuk backup harian automatik.
 * Boleh dipanggil oleh semua peranan, jadi respons tidak mendedahkan nama fail atau butiran ralat.
 */
class DailyBackupController extends BaseController
{
    public function run()
    {
        // Lepaskan sesi supaya halaman lain pengguna ini tidak menunggu backup siap
        session_write_close();
        ignore_user_abort(true);

        try {
            $status = DailyBackup::run(\Config\Database::connect());
        } catch (\Throwable $e) {
            log_message('error', 'DailyBackupController failed: ' . $e->getMessage());
            $status = 'failed';
        }

        return $this->response->setJSON(['status' => $status]);
    }
}
