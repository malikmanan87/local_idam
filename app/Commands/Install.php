<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database as DbConfig;
use Config\Services as AppServices;
use RuntimeException;
use Throwable;

/**
 * Penyediaan pangkalan data i-DAM dalam satu arahan:
 *   1. Cipta pangkalan data jika belum wujud.
 *   2. Jalankan semua migration.
 *   3. Jalankan InitialSeeder (data asas).
 *
 * Menggantikan create_db.php lama. Selamat dijalankan berulang kali.
 */
class Install extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'idam:install';
    protected $description = 'Cipta pangkalan data i-DAM, jalankan migration, dan seed data asas.';
    protected $usage       = 'idam:install [-g group] [--force] [--no-seed]';
    protected $options     = [
        '-g'        => 'Kumpulan sambungan DB dalam app/Config/Database.php (lalai: default)',
        '--force'   => 'Benarkan arahan ini pada kumpulan DB lalai (produksi)',
        '--no-seed' => 'Hanya cipta DB dan jalankan migration, tanpa seed',
    ];

    public function run(array $params)
    {
        $config = config(DbConfig::class);

        $group = CLI::getOption('g') ?? ($params['g'] ?? null) ?? $config->defaultGroup;

        if (! isset($config->{$group}) || ! is_array($config->{$group})) {
            throw new RuntimeException("Kumpulan DB '{$group}' tidak wujud dalam app/Config/Database.php.");
        }

        $force  = (bool) CLI::getOption('force');
        $noSeed = (bool) CLI::getOption('no-seed');

        $dbConfig = $config->{$group};
        $dbName   = (string) ($dbConfig['database'] ?? '');

        if ($dbName === '' || preg_match('/^[A-Za-z0-9_]+$/', $dbName) !== 1) {
            throw new RuntimeException("Nama pangkalan data tidak sah untuk kumpulan '{$group}': '{$dbName}'.");
        }

        // Perlindungan: jangan sentuh kumpulan lalai (produksi) tanpa --force.
        if ($group === $config->defaultGroup && ! $force) {
            throw new RuntimeException(
                "Kumpulan '{$group}' ialah kumpulan lalai (produksi). Jika benar-benar mahu, jalankan semula dengan --force."
            );
        }

        CLI::write('Kumpulan DB : ' . $group, 'white');
        CLI::write('Hos         : ' . ($dbConfig['hostname'] ?? '-'), 'white');
        CLI::write('Pangkalan   : ' . $dbName, 'white');
        CLI::newLine();

        // ------------------------------------------------------------------
        // Langkah 1: Cipta pangkalan data (sambung tanpa memilih DB)
        // ------------------------------------------------------------------
        $bootstrapConfig             = $dbConfig;
        $bootstrapConfig['database'] = '';

        try {
            $bootstrap = DbConfig::connect($bootstrapConfig, false);
            $bootstrap->query(
                "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $bootstrap->close();
            CLI::write("[1/3] Pangkalan data `{$dbName}` sedia.", 'green');
        } catch (Throwable $e) {
            throw new RuntimeException('Gagal mencipta pangkalan data: ' . $e->getMessage(), 0, $e);
        }

        // ------------------------------------------------------------------
        // Langkah 2: Jalankan migration
        // ------------------------------------------------------------------
        try {
            // Sambungan eksplisit diperlukan kerana `service('migrations')` berkongsi
            // instance yang mungkin sudah terikat pada kumpulan lalai (produksi).
            $migrations = AppServices::migrations(null, DbConfig::connect($group), false);
            $result     = $migrations->latest($group);

            if ($result !== true) {
                throw new RuntimeException((string) $result);
            }

            CLI::write('[2/3] Migration selesai.', 'green');
        } catch (Throwable $e) {
            throw new RuntimeException('Gagal menjalankan migration: ' . $e->getMessage(), 0, $e);
        }

        // ------------------------------------------------------------------
        // Langkah 3: Seed data asas
        // ------------------------------------------------------------------
        if ($noSeed) {
            CLI::write('[3/3] Seed dilangkau (--no-seed).', 'yellow');
        } else {
            try {
                // Quirk CI4: Seeder membina Forge melalui kumpulan lalai, jadi
                // kumpulan lalai ditukar sementara kepada kumpulan sasaran.
                $originalGroup        = $config->defaultGroup;
                $config->defaultGroup = $group;

                try {
                    DbConfig::seeder($group)->call('InitialSeeder');
                } finally {
                    $config->defaultGroup = $originalGroup;
                }

                CLI::write('[3/3] Seed data asas selesai.', 'green');
            } catch (Throwable $e) {
                throw new RuntimeException('Gagal menjalankan seeder: ' . $e->getMessage(), 0, $e);
            }
        }

        // ------------------------------------------------------------------
        // Ringkasan
        // ------------------------------------------------------------------
        $db = DbConfig::connect($group);

        $summary = [
            'system_settings' => $db->table('system_settings')->countAllResults(),
            'units'           => $db->table('units')->countAllResults(),
            'users'           => $db->table('users')->countAllResults(),
            'storages'        => $db->table('storages')->countAllResults(),
            'containers'      => $db->table('containers')->countAllResults(),
        ];

        CLI::newLine();
        CLI::write('Ringkasan data:', 'white');

        foreach ($summary as $table => $count) {
            CLI::write(sprintf('  %-16s %s baris', $table, number_format($count)));
        }

        CLI::newLine();
        CLI::write('Selesai. Pangkalan data i-DAM sedia digunakan.', 'green');
    }
}
