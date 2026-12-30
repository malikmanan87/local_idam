<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * RBM-195: Pemilik Sistem (System Owner).
 *
 * Hanya akaun ini boleh memberi/menarik balik peranan Admin (Role 3) dan
 * mengubah akaun Admin. Sengaja disimpan dalam fail konfigurasi, bukan dalam
 * halaman Settings, supaya Admin lain tidak boleh menukarnya melalui sistem.
 */
class SystemOwner extends BaseConfig
{
    public string $email = 'malikmanan@unisza.edu.my';
}
