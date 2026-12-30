<?php

namespace App\Controllers;

use App\Libraries\UnitScope;
use App\Models\UnitsModel;

/**
 * RBM-196: Admin (Role 3) memilih satu atau lebih unit yang dipaparkan tanpa menukar peranan atau akaun.
 */
class UnitViewController extends BaseController
{
    public function set()
    {
        // Hanya laluan dalaman; elak ubah hala ke laman luar
        $path = trim((string) $this->request->getPost('return_to'), '/');
        if (! preg_match('#^[A-Za-z0-9_\-/]*$#', $path) || str_contains($path, '//')) {
            $path = '';
        }
        $back = redirect()->to(base_url($path === '' ? '/' : $path));

        if ($this->request->getPost('all') !== null) {
            UnitScope::setAdminUnits([]);

            return $back;
        }

        // Butang "Only" memilih satu unit; "Apply" menghantar semua kotak yang ditanda
        $only   = $this->request->getPost('only');
        $chosen = array_map('intval', $only !== null ? [$only] : (array) ($this->request->getPost('units') ?? []));
        $valid  = array_map('intval', array_column((new UnitsModel())->select('units_id')->findAll(), 'units_id'));
        $chosen = array_values(array_unique($chosen));
        sort($chosen);

        // Pilihan kosong atau tidak sah tidak boleh meluaskan skop secara senyap
        if ($chosen === [] || array_diff($chosen, $valid) !== []) {
            return $back->with('error', 'Unit view not changed. Please select at least one valid unit, or choose All Units.');
        }

        UnitScope::setAdminUnits($chosen);

        return $back;
    }
}
