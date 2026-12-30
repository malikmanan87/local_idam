<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

/**
 * RBM-196: Satu tempat untuk menentukan skop unit sesi semasa.
 *
 * Role 1 & 2 : sentiasa terhad kepada unit yang ditetapkan pada akaun.
 * Role 3     : semua unit, melainkan Admin memilih satu atau lebih unit pada "Unit View".
 *
 * Unit View hanya mengubah skop data. Peranan dan kebenaran Admin tidak berubah,
 * dan tiada apa-apa disimpan pada jadual users.
 */
class UnitScope
{
    private const SESSION_KEY = 'admin_unit_view';

    /**
     * Unit yang dipilih oleh Admin semasa, atau [] jika semua unit.
     * Pilihan diikat pada user_id supaya tidak terbawa ke akaun lain semasa impersonation.
     *
     * @return int[]
     */
    public static function adminUnits(): array
    {
        if ((int) session()->get('role') !== 3) {
            return [];
        }

        $view = session()->get(self::SESSION_KEY);
        if (! is_array($view) || (int) ($view['user_id'] ?? 0) !== (int) session()->get('user_id')) {
            return [];
        }

        return $view['unit_ids'] ?? [];
    }

    /**
     * @param int[] $unitIds kosong = All Units
     */
    public static function setAdminUnits(array $unitIds): void
    {
        if ($unitIds === []) {
            session()->remove(self::SESSION_KEY);

            return;
        }

        session()->set(self::SESSION_KEY, [
            'user_id'  => (int) session()->get('user_id'),
            'unit_ids' => $unitIds,
        ]);
    }

    /**
     * Benar jika data mesti ditapis kepada ids(). ids() kosong bermaksud tiada unit dibenarkan.
     */
    public static function restricted(): bool
    {
        return (int) session()->get('role') !== 3 || self::adminUnits() !== [];
    }

    /**
     * @return int[]
     */
    public static function ids(): array
    {
        $adminUnits = self::adminUnits();
        if ($adminUnits !== []) {
            return $adminUnits;
        }

        $raw = session()->get('unit_id') ?? [];
        $raw = is_string($raw) ? explode(',', $raw) : (array) $raw;
        $ids = array_map(static fn ($id) => (int) trim((string) $id), $raw);

        return array_values(array_unique(array_filter($ids, static fn ($id) => $id > 0)));
    }

    /**
     * Penanda skop yang dibawa oleh halaman, untuk dibandingkan semasa tindakan pukal.
     */
    public static function token(): string
    {
        return self::restricted() ? 'units-' . implode(',', self::ids()) : 'all';
    }

    /**
     * Benar jika Admin menghantar tindakan dari halaman yang dibuka dengan skop berbeza
     * (contoh: Unit View ditukar pada tab lain). Tanpa semakan ini, "Dispose All" pada
     * tab lama boleh melibatkan unit yang tidak dipaparkan.
     */
    public static function isStale(IncomingRequest $request): bool
    {
        if ((int) session()->get('role') !== 3) {
            return false;
        }

        $sent = $request->getHeaderLine('X-Unit-View') ?: (string) $request->getPost('unit_view');

        return $sent !== '' && $sent !== self::token();
    }

    public const STALE_MESSAGE = 'The unit view was changed after this page was opened. No changes were made. Please reload the page and try again.';
}
