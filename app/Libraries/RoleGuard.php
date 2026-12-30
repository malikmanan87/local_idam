<?php

namespace App\Libraries;

/**
 * RBM-195: Peraturan siapa boleh mengubah akaun siapa.
 *
 * - Tiada sesiapa boleh mengubah peranan, status atau unit akaun sendiri.
 * - Hanya Pemilik Sistem boleh memberi peranan Admin atau mengubah akaun Admin.
 * - Kuasa Pemilik dikunci semasa sesi impersonation.
 */
class RoleGuard
{
    public static function ownerEmail(): string
    {
        return strtolower(trim(config('SystemOwner')->email));
    }

    public static function isOwnerEmail(?string $email): bool
    {
        $owner = self::ownerEmail();

        return $owner !== '' && strtolower(trim((string) $email)) === $owner;
    }

    /**
     * True hanya untuk Pemilik yang log masuk sebagai dirinya sendiri (bukan impersonation).
     */
    public static function isOwnerSession(): bool
    {
        $session = session();

        return (int) $session->get('role') === 3
            && ! $session->has('impersonator')
            && self::isOwnerEmail($session->get('email'));
    }

    /**
     * Pulangkan sebab penolakan, atau null jika perubahan dibenarkan.
     *
     * @param array    $target  Rekod users sasaran
     * @param int|null $newRole Peranan baharu (hanya untuk pertukaran peranan)
     */
    public static function denyReason(array $target, ?int $newRole = null): ?string
    {
        if ((int) $target['user_id'] === (int) session()->get('user_id')) {
            return 'You cannot change your own account. To view the system as another role, use Settings > User Impersonation.';
        }

        if (((int) $target['role'] === 3 || $newRole === 3) && ! self::isOwnerSession()) {
            return 'Only the System Owner (' . self::ownerEmail() . ') can grant or remove Admin access, or change an Admin account.'
                . (session()->has('impersonator') ? ' Return to your admin account first.' : '');
        }

        return null;
    }
}
