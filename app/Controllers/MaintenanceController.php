<?php

namespace App\Controllers;

use App\Libraries\AuditTrailService;
use App\Libraries\SystemSettingsService;
use App\Models\StoragesModel;
use App\Models\ContainersModel;
use App\Models\UnitsModel;

class MaintenanceController extends BaseController
{
    protected $storagesModel;
    protected $containersModel;
    protected $unitsModel;

    public function __construct()
    {
        $this->storagesModel   = new StoragesModel();
        $this->containersModel = new ContainersModel();
        $this->unitsModel      = new UnitsModel();
    }

    // ------------------- VIEW -------------------
    public function index()
    {
        $db = \Config\Database::connect();
        $data['units'] = $this->unitsModel->orderBy('units_code', 'ASC')->findAll();
        $data['storages'] = $this->storagesModel->orderBy('units_code', 'ASC')->findAll();

        // RBM-162: Allowed unit codes for relocate dropdown
        // Role 2 restricted to assigned units; Role 3 (Admin) sees all units.
        // Frontend uses restrictUnits flag (fail-closed when empty).
        $role = (int)(session()->get('role') ?? 0);
        $allowedUnitCodes = [];

        if ($role !== 3) {
            try {
                $rawSessionUnits = session()->get('unit_id') ?? [];
                if (is_array($rawSessionUnits)) {
                    $sessionUnitIds = $rawSessionUnits;
                } elseif (is_string($rawSessionUnits)) {
                    $sessionUnitIds = explode(',', $rawSessionUnits);
                } elseif (is_numeric($rawSessionUnits)) {
                    $sessionUnitIds = [(int)$rawSessionUnits];
                } else {
                    $sessionUnitIds = [];
                }

                $sessionUnitIds = array_values(array_unique(array_filter(array_map(
                    static function ($v) {
                        return (int) trim((string) $v);
                    },
                    $sessionUnitIds
                ), static function ($v) {
                    return $v > 0;
                })));

                if (!empty($sessionUnitIds)) {
                    // NOTE: CI4 has no pluck(); use getResultArray() + array_column()
                    $rows = $this->unitsModel
                        ->select('units_code')
                        ->whereIn('units_id', $sessionUnitIds)
                        ->findAll();
                    $allowedUnitCodes = array_column($rows, 'units_code');
                }
            } catch (\Throwable $e) {
                log_message('error', '[MaintenanceController] allowedUnitCodes error: ' . $e->getMessage());
                $allowedUnitCodes = [];
            }
        }

        $data['allowedUnitCodes'] = $allowedUnitCodes;

        // RBM-173: Relocate button lock controlled by Admin-only setting (default locked when absent).
        $allSettings = SystemSettingsService::getAllSettings($db);
        $data['relocateEnabled'] = (($allSettings['relocate_enabled'] ?? '0') === '1');

        // Containers with storage info
        $builder = $this->containersModel
            ->select('containers.*, storages.storage_name, storages.units_code')
            ->join('storages', 'containers.storage_id = storages.storage_id', 'left')
            ->orderBy('storages.units_code')
            ->orderBy('containers.container_number')
            ->get();

        $data['containers'] = $builder->getResultArray();

        // Count active specimens (status = 1) per unit, storage, and container for safety warnings
        $activeByUnit = [];
        foreach ($db->table('specimens')->select('units_id, COUNT(*) as total')->where('status', 1)->groupBy('units_id')->get()->getResultArray() as $r) {
            $activeByUnit[(int)$r['units_id']] = (int)$r['total'];
        }

        $activeByStorage = [];
        foreach ($db->table('specimens s')->select('c.storage_id, COUNT(*) as total')->join('containers c', 's.container_id = c.container_id', 'inner')->where('s.status', 1)->groupBy('c.storage_id')->get()->getResultArray() as $r) {
            $activeByStorage[(int)$r['storage_id']] = (int)$r['total'];
        }

        // Eligible for relocation: active and not requested for disposal
        $eligibleByStorage = [];
        foreach ($db->table('specimens s')
            ->select('c.storage_id, COUNT(*) as total')
            ->join('containers c', 's.container_id = c.container_id', 'inner')
            ->where('s.status', 1)
            ->where('s.request_to_dispose_at', null)
            ->groupBy('c.storage_id')
            ->get()->getResultArray() as $r) {
            $eligibleByStorage[(int)$r['storage_id']] = (int)$r['total'];
        }

        // RBM-167: eligible specimens by container day per storage (same concept as destination free slots by day)
        $eligibleByDay = [];
        foreach ($db->table('specimens s')
            ->select('c.storage_id, c.container_day, COUNT(*) as total')
            ->join('containers c', 's.container_id = c.container_id', 'inner')
            ->where('s.status', 1)
            ->where('s.request_to_dispose_at', null)
            ->groupBy('c.storage_id, c.container_day')
            ->get()->getResultArray() as $r) {
            $sid = (int)$r['storage_id'];
            $day = (int)$r['container_day'];
            if (!isset($eligibleByDay[$sid])) {
                $eligibleByDay[$sid] = array_fill(0, 7, 0);
            }
            if ($day >= 0 && $day <= 6) {
                $eligibleByDay[$sid][$day] += (int)$r['total'];
            }
        }

        $activeByContainer = [];
        foreach ($db->table('specimens')->select('container_id, COUNT(*) as total')->where('status', 1)->groupBy('container_id')->get()->getResultArray() as $r) {
            $activeByContainer[(int)$r['container_id']] = (int)$r['total'];
        }

        // Used slots per container (active specimens only) for relocate capacity display
        $usedSlotsByContainer = [];
        $slotUsageRows = $db->table('specimens')
            ->select('container_id, COUNT(DISTINCT slot_no) AS total')
            ->where('status', 1)
            ->where('slot_no IS NOT NULL', null, false)
            ->where('slot_no >=', 1)
            ->where('slot_no <=', 100)
            ->groupBy('container_id')
            ->get()->getResultArray();
        foreach ($slotUsageRows as $r) {
            $usedSlotsByContainer[(int)$r['container_id']] = (int)$r['total'];
        }

        $relocateContainers = [];
        foreach ($data['containers'] as $c) {
            $relocateContainers[] = [
                'container_id' => (int)$c['container_id'],
                'storage_id'   => (int)$c['storage_id'],
                'duration_id'  => (int)$c['duration_id'],
                'day'          => (int)$c['container_day'],
                'status'       => (int)$c['status'],
                'used_slots'   => $usedSlotsByContainer[(int)$c['container_id']] ?? 0,
            ];
        }

        $data['activeByUnit']         = $activeByUnit;
        $data['activeByStorage']      = $activeByStorage;
        $data['eligibleByStorage']    = $eligibleByStorage;
        $data['eligibleByDay']        = $eligibleByDay;
        $data['activeByContainer']    = $activeByContainer;
        $data['usedSlotsByContainer'] = $usedSlotsByContainer;
        $data['relocateContainers']   = $relocateContainers;

        return view('tables/maintenance', $data);
    }

    // ------------------- UPDATE STATUS -------------------
    public function updateStatus($id)
    {
        $status = (int) $this->request->getPost('status');
        $type   = $this->request->getPost('type');
        $remark = $this->request->getPost('remark') ?? '';

        switch ($type) {
            case 'unit':
            case 'storage':
            case 'container':
                if (!in_array($status, [1, 2, 3])) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Invalid status option']);
                }

                $data = ['status' => $status];
                if ($status != 1 && $remark) $data['remark'] = $remark;

                if ($type === 'unit') $this->unitsModel->update($id, $data);
                elseif ($type === 'storage') $this->storagesModel->update($id, $data);
                else $this->containersModel->update($id, $data);
                break;

            default:
                return $this->response->setJSON(['success' => false, 'message' => 'Unknown category type']);
        }

        $statusLabels = [1 => 'Active', 2 => 'Inactive', 3 => 'Maintenance'];
        AuditTrailService::log(
            'MAINTENANCE',
            'STATUS_CHANGE',
            "Changed {$type} #{$id} status to " . ($statusLabels[$status] ?? $status) . ($remark !== '' ? " (Remark: {$remark})" : ''),
            "{$type}:{$id}"
        );

        return $this->response->setJSON(['success' => true, 'message' => 'Status modified successfully']);
    }

    // ------------------- CREATE NEW UNIT -------------------
    public function createUnit()
    {
        $units_code = strtoupper($this->request->getPost('units_code'));
        $units_name = $this->request->getPost('units_name');
        $status     = (int) $this->request->getPost('status');
        $remark     = $this->request->getPost('remark') ?? '';

        if (empty($units_code)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code is required']);
        }
        if (empty($units_name)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Name is required']);
        }
        if (!in_array($status, [1, 2])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid status setup configuration']);
        }

        // Check for duplicate unit code
        $exists = $this->unitsModel->where('units_code', $units_code)->first();
        if ($exists) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code already exists']);
        }

        $data = [
            'units_code' => $units_code,
            'units_name' => $units_name,
            'status'     => $status,
            'remark'     => $remark
        ];

        if ($this->unitsModel->insert($data)) {
            AuditTrailService::log('MAINTENANCE', 'CREATE_UNIT', "Created unit {$units_code} ({$units_name})", $units_code);
            return $this->response->setJSON(['success' => true, 'message' => 'Unit created successfully']);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to create unit workspace']);
        }
    }

    // ------------------- UPDATE EXISTING UNIT -------------------
    public function updateUnit($id)
    {
        $id = (int) $id;
        $unit = $this->unitsModel->find($id);

        if (!$unit) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit not found']);
        }

        $units_code = strtoupper(trim($this->request->getPost('units_code') ?? ''));
        $units_name = trim($this->request->getPost('units_name') ?? '');
        $status     = (int) $this->request->getPost('status');
        $remark     = trim($this->request->getPost('remark') ?? '');

        if (empty($units_code)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code is required']);
        }
        if (empty($units_name)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Name is required']);
        }
        if (!in_array($status, [1, 2])) {
            $status = 1;
        }

        // Semak jika Unit Code bertindih dengan rekod unit yang lain
        $exists = $this->unitsModel
            ->where('units_code', $units_code)
            ->where('units_id !=', $id)
            ->first();

        if ($exists) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code already exists in another unit']);
        }

        $oldUnitsCode = $unit['units_code'];

        $data = [
            'units_code' => $units_code,
            'units_name' => $units_name,
            'status'     => $status,
            'remark'     => $remark
        ];

        if ($this->unitsModel->update($id, $data)) {
            // Jika kod unit berubah, selaraskan units_code dalam jadual storages berkaitan
            if ($oldUnitsCode !== $units_code) {
                $db = \Config\Database::connect();
                $db->table('storages')
                    ->where('units_code', $oldUnitsCode)
                    ->update(['units_code' => $units_code]);
            }

            AuditTrailService::log('MAINTENANCE', 'UPDATE_UNIT', "Updated unit #{$id} ({$units_code} - {$units_name})", "unit:{$id}");

            return $this->response->setJSON(['success' => true, 'message' => 'Unit updated successfully']);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to update unit']);
        }
    }

    // ------------------- CREATE NEW STORAGE (FREETEXT COMPATIBLE) -------------------
    public function createStorage()
    {
        $units_code   = $this->request->getPost('units_code');
        $duration_id  = (int) $this->request->getPost('duration_id');
        $storage_type = $this->request->getPost('storage_type');

        // 🌟 FIX 1: Ambil nama kustom (freetext) yang ditaip oleh pengguna dari input borang
        $storage_name = trim($this->request->getPost('storage_name') ?? '');
        $remark       = $this->request->getPost('remark') ?? '';

        if (!$units_code) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code required']);
        }

        $unit = $this->unitsModel->where('units_code', $units_code)->first();
        if (!$unit) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid Unit Code']);
        }

        if (!in_array($duration_id, [1, 2, 3, 4, 5])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid duration parameters']);
        }

        if (!in_array($storage_type, ['Chiller', 'Freezer'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid storage type classification']);
        }

        if ($duration_id !== 5) {
            if (in_array($duration_id, [1, 4]) && $storage_type !== 'Chiller') {
                return $this->response->setJSON(['success' => false, 'message' => 'Duration 1 and 4 must be Chiller']);
            }
            if (in_array($duration_id, [2, 3]) && $storage_type !== 'Freezer') {
                return $this->response->setJSON(['success' => false, 'message' => 'Duration 2/3 must be Freezer']);
            }
        }

        // 🌟 FIX 2: Validasi bagi memastikan kotak teks freetext tidak dihantar kosong
        if (empty($storage_name)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage Identifier Title cannot be empty']);
        }

        // 🌟 FIX 3: Semak pendua menggunakan nilai freetext kustom yang dimasukkan pengguna
        $exists = $this->storagesModel
            ->where('units_code', $units_code)
            ->where('storage_name', $storage_name)
            ->first();

        if ($exists) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage profile title already exists in this unit']);
        }

        $data = [
            'units_code'   => $units_code,
            'duration_id'  => $duration_id,
            'storage_type' => $storage_type,
            'storage_name' => $storage_name, // Simpan teks kustom pengguna ke dalam database
            'remark'       => $remark,
            'status'       => 1
        ];

        $this->storagesModel->insert($data);
        AuditTrailService::log('MAINTENANCE', 'CREATE_STORAGE', "Created storage {$storage_name} ({$storage_type}) in unit {$units_code}", $storage_name);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Storage configuration created successfully'
        ]);
    }

    // ------------------- UPDATE EXISTING STORAGE -------------------
    public function updateStorage($id)
    {
        $id = (int) $id;
        $storage = $this->storagesModel->find($id);

        if (!$storage) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage not found']);
        }

        $units_code   = $this->request->getPost('units_code');
        $duration_id  = (int) $this->request->getPost('duration_id');
        $storage_type = $this->request->getPost('storage_type');
        $storage_name = trim($this->request->getPost('storage_name') ?? '');
        $status       = (int) $this->request->getPost('status');
        $remark       = trim($this->request->getPost('remark') ?? '');

        if (!$units_code) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unit Code is required']);
        }

        $unit = $this->unitsModel->where('units_code', $units_code)->first();
        if (!$unit) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid Unit Code']);
        }

        if (!in_array($duration_id, [1, 2, 3, 4, 5])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid duration parameters']);
        }

        if (!in_array($storage_type, ['Chiller', 'Freezer'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid storage type classification']);
        }

        if ($duration_id !== 5) {
            if (in_array($duration_id, [1, 4]) && $storage_type !== 'Chiller') {
                return $this->response->setJSON(['success' => false, 'message' => 'Duration 1 and 4 must be Chiller']);
            }
            if (in_array($duration_id, [2, 3]) && $storage_type !== 'Freezer') {
                return $this->response->setJSON(['success' => false, 'message' => 'Duration 2/3 must be Freezer']);
            }
        }

        if (empty($storage_name)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage Identifier Title cannot be empty']);
        }

        if (!in_array($status, [1, 2, 3])) {
            $status = 1;
        }

        // Semak pendua menggunakan nilai freetext kustom yang dimasukkan pengguna (kecuali rekod semasa)
        $exists = $this->storagesModel
            ->where('units_code', $units_code)
            ->where('storage_name', $storage_name)
            ->where('storage_id !=', $id)
            ->first();

        if ($exists) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage profile title already exists in this unit']);
        }

        $data = [
            'units_id'     => $unit['units_id'],
            'units_code'   => $units_code,
            'duration_id'  => $duration_id,
            'storage_type' => $storage_type,
            'storage_name' => $storage_name,
            'status'       => $status,
            'remark'       => $remark
        ];

        if ($this->storagesModel->update($id, $data)) {
            AuditTrailService::log('MAINTENANCE', 'UPDATE_STORAGE', "Updated storage #{$id} ({$storage_name}, duration_id={$duration_id}, status={$status})", "storage:{$id}");
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Storage configuration updated successfully'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update storage configuration'
            ]);
        }
    }

    /* ===================== RELOCATE SAMPLES BETWEEN STORAGE ===================== */
    /**
     * RBM-167: Baki spesimen layak (aktif, belum diminta pelupusan) di storan sumber
     * dipecahkan mengikut hari container (0=Ahad .. 6=Sabtu).
     */
    private function buildSourceRemainingByDay($db, int $sourceStorageId): array
    {
        $byDay = array_fill(0, 7, 0);
        $rows = $db->table('specimens s')
            ->select('c.container_day, COUNT(*) as total')
            ->join('containers c', 's.container_id = c.container_id', 'inner')
            ->where('c.storage_id', $sourceStorageId)
            ->where('s.status', 1)
            ->where('s.request_to_dispose_at', null)
            ->groupBy('c.container_day')
            ->get()->getResultArray();
        foreach ($rows as $r) {
            $day = (int)$r['container_day'];
            if ($day >= 0 && $day <= 6) {
                $byDay[$day] = (int)$r['total'];
            }
        }
        return $byDay;
    }

    /**
     * RBM-165: Senarai storan destinasi sepadan (jenis + durasi sama, aktif, dalam skop unit)
     * beserta bilangan slot kosong terkini (container aktif x 100 - slot digunakan status=1).
     */
    private function buildRelocateDestinations($db, array $sourceStorage, int $sourceStorageId, int $role, array $sessionUnitIds): array
    {
        $sourceType     = (string)($sourceStorage['storage_type'] ?? '');
        $sourceDuration = (int)($sourceStorage['duration_id'] ?? 0);

        $candidates = $db->table('storages s')
            ->select('s.storage_id, s.storage_name, s.units_code')
            ->where('s.status', 1)
            ->where('s.storage_id !=', $sourceStorageId)
            ->where('s.storage_type', $sourceType)
            ->where('s.duration_id', $sourceDuration)
            ->orderBy('s.units_code', 'ASC')
            ->orderBy('s.storage_name', 'ASC')
            ->get()->getResultArray();

        if (empty($candidates)) {
            return [];
        }

        if ($role !== 3) {
            if (empty($sessionUnitIds)) {
                return [];
            }
            $allowedIds = [];
            foreach ($db->table('storages s')
                ->select('s.storage_id')
                ->join('units u', 's.units_code = u.units_code')
                ->whereIn('u.units_id', $sessionUnitIds)
                ->get()->getResultArray() as $row) {
                $allowedIds[(int)$row['storage_id']] = true;
            }
            $candidates = array_values(array_filter($candidates, static function ($c) use ($allowedIds) {
                return isset($allowedIds[(int)$c['storage_id']]);
            }));
            if (empty($candidates)) {
                return [];
            }
        }

        $candidateIds = array_map('intval', array_column($candidates, 'storage_id'));
        $placeholders = implode(',', array_fill(0, count($candidateIds), '?'));

        $containerRows = $db->query(
            "SELECT container_id, storage_id, duration_id, container_day
             FROM containers
             WHERE storage_id IN ({$placeholders})
               AND status = 1
               AND duration_id = ?
             ORDER BY container_id ASC",
            array_merge($candidateIds, [$sourceDuration])
        )->getResultArray();

        $containersByStorage = [];
        $containerIds        = [];
        foreach ($containerRows as $c) {
            $cid = (int)$c['container_id'];
            $sid = (int)$c['storage_id'];
            $day = (int)$c['container_day'];
            $containersByStorage[$sid][] = ['container_id' => $cid, 'day' => $day];
            $containerIds[] = $cid;
        }

        $usedByContainer = [];
        if (!empty($containerIds)) {
            $cPlaceholders = implode(',', array_fill(0, count($containerIds), '?'));
            $usedRows = $db->query(
                "SELECT container_id, COUNT(DISTINCT slot_no) AS used_slots
                 FROM specimens
                 WHERE status = 1
                   AND slot_no BETWEEN 1 AND 100
                   AND container_id IN ({$cPlaceholders})
                 GROUP BY container_id",
                $containerIds
            )->getResultArray();
            foreach ($usedRows as $row) {
                $usedByContainer[(int)$row['container_id']] = (int)$row['used_slots'];
            }
        }

        $result = [];
        foreach ($candidates as $c) {
            $sid  = (int)$c['storage_id'];
            $cids = $containersByStorage[$sid] ?? [];
            $free = 0;
            $freeByDay = array_fill(0, 7, 0);
            foreach ($cids as $container) {
                $cid  = (int)$container['container_id'];
                $day  = (int)$container['day'];
                $slot = max(0, 100 - ($usedByContainer[$cid] ?? 0));
                $free += $slot;
                if ($day >= 0 && $day <= 6) {
                    $freeByDay[$day] += $slot;
                }
            }
            $result[] = [
                'storage_id'        => $sid,
                'storage_name'      => $c['storage_name'],
                'units_code'        => $c['units_code'],
                'free_slots'        => $free,
                'active_containers' => count($cids),
                'free_by_day'       => $freeByDay,
            ];
        }

        return $result;
    }

    public function relocateStorage()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Direct script access validation failed.']);
        }

        $role = (int)(session()->get('role') ?? 0);
        if (!in_array($role, [2, 3], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        // RBM-173: Server-side gate for Admin-only relocate switch (default locked when absent).
        $allSettings = SystemSettingsService::getAllSettings(\Config\Database::connect());
        if (($allSettings['relocate_enabled'] ?? '0') !== '1') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Storage relocation is currently locked. Please contact an Administrator to enable it in Settings.',
            ]);
        }

        $sourceStorageId = (int)($this->request->getPost('source_storage_id') ?? 0);
        $destStorageId   = (int)($this->request->getPost('dest_storage_id') ?? 0);
        $reason          = trim($this->request->getPost('reason') ?? '');

        if ($sourceStorageId <= 0 || $destStorageId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid storage selection.']);
        }

        if ($sourceStorageId === $destStorageId) {
            return $this->response->setJSON(['success' => false, 'message' => 'Source and destination storage must be different.']);
        }

        if (empty($reason)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Reason is required.']);
        }

        // RBM-172: Optional selected_days (comma-separated or array). Omitted = all days (backward compatible).
        $rawSelectedDays = $this->request->getPost('selected_days');
        $selectedDays = [0, 1, 2, 3, 4, 5, 6];
        if ($rawSelectedDays !== null) {
            if (!is_array($rawSelectedDays) && trim((string)$rawSelectedDays) === '') {
                return $this->response->setJSON(['success' => false, 'message' => 'Please select at least one day to relocate.']);
            }
            $tokens = is_array($rawSelectedDays) ? $rawSelectedDays : explode(',', (string)$rawSelectedDays);
            $parsedDays = [];
            foreach ($tokens as $token) {
                $token = trim((string)$token);
                if ($token === '' || !ctype_digit($token) || (int)$token < 0 || (int)$token > 6) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Invalid day selection.']);
                }
                $parsedDays[(int)$token] = (int)$token;
            }
            if (empty($parsedDays)) {
                return $this->response->setJSON(['success' => false, 'message' => 'Please select at least one day to relocate.']);
            }
            ksort($parsedDays);
            $selectedDays = array_values($parsedDays);
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // RBM-172: Lock source & destination storage rows in ascending ID order so metadata/status
            // cannot change mid-relocation and lock acquisition order stays deterministic.
            $lockStorageIds = [$sourceStorageId, $destStorageId];
            sort($lockStorageIds, SORT_NUMERIC);
            $storageRows = [];
            foreach ($lockStorageIds as $lockStorageId) {
                $lockedStorage = $db->query(
                    'SELECT * FROM storages WHERE storage_id = ? FOR UPDATE',
                    [(int)$lockStorageId]
                )->getRowArray();
                if ($lockedStorage) {
                    $storageRows[(int)$lockStorageId] = $lockedStorage;
                }
            }

            // Validate source storage exists
            $sourceStorage = $storageRows[$sourceStorageId] ?? null;
            if (!$sourceStorage) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'Source storage not found.']);
            }

            // Validate destination storage exists and is active
            $destStorage = $storageRows[$destStorageId] ?? null;
            if (!$destStorage || (int)$destStorage['status'] !== 1) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'Destination storage not found or not active.']);
            }

            // Strict type and retention duration match (source vs destination storage)
            $sourceType     = (string)($sourceStorage['storage_type'] ?? '');
            $sourceDuration = (int)($sourceStorage['duration_id'] ?? 0);
            if ((string)($destStorage['storage_type'] ?? '') !== $sourceType
                || (int)($destStorage['duration_id'] ?? 0) !== $sourceDuration) {
                $durationLabels = [1 => '7 days', 2 => '14 days', 3 => '21 days', 4 => '14 days', 5 => 'Custom Days'];
                $sourceDurationLabel = $durationLabels[$sourceDuration] ?? ($sourceDuration . ' days');
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => "Destination storage must match source type and retention duration ({$sourceType}, {$sourceDurationLabel}).",
                ]);
            }

            // Unit scope check for Role 2 (RBM-162: robust parsing + fail-closed)
            $rawSessionUnits = session()->get('unit_id') ?? [];
            if (is_array($rawSessionUnits)) {
                $sessionUnitIds = $rawSessionUnits;
            } elseif (is_string($rawSessionUnits)) {
                $sessionUnitIds = explode(',', $rawSessionUnits);
            } elseif (is_numeric($rawSessionUnits)) {
                $sessionUnitIds = [(int)$rawSessionUnits];
            } else {
                $sessionUnitIds = [];
            }
            $sessionUnitIds = array_values(array_unique(array_filter(array_map(
                static function ($v) {
                    return (int) trim((string) $v);
                },
                $sessionUnitIds
            ), static function ($v) {
                return $v > 0;
            })));

            if ($role !== 3) {
                if (empty($sessionUnitIds)) {
                    $db->transRollback();
                    return $this->response->setJSON(['success' => false, 'message' => 'Your account has no assigned unit. Relocation is not permitted.']);
                }
                $sourceUnit = $db->table('storages s')
                    ->join('units u', 's.units_code = u.units_code')
                    ->where('s.storage_id', $sourceStorageId)
                    ->whereIn('u.units_id', $sessionUnitIds)
                    ->get()->getRowArray();
                if (!$sourceUnit) {
                    $db->transRollback();
                    return $this->response->setJSON(['success' => false, 'message' => 'Source storage outside your unit scope.']);
                }
                $destUnit = $db->table('storages s')
                    ->join('units u', 's.units_code = u.units_code')
                    ->where('s.storage_id', $destStorageId)
                    ->whereIn('u.units_id', $sessionUnitIds)
                    ->get()->getRowArray();
                if (!$destUnit) {
                    $db->transRollback();
                    return $this->response->setJSON(['success' => false, 'message' => 'Destination storage outside your unit scope.']);
                }
            }

            // RBM-172: Lock containers one by one in ascending container_id order for deterministic lock ordering.
            $containerIdRows = $db->query(
                'SELECT container_id FROM containers
                 WHERE storage_id = ? OR storage_id = ?
                 ORDER BY container_id ASC',
                [$sourceStorageId, $destStorageId]
            )->getResultArray();

            $sourceContainerIds = [];
            $destContainers     = [];
            foreach ($containerIdRows as $containerIdRow) {
                $cid = (int)$containerIdRow['container_id'];
                $c = $db->query(
                    'SELECT container_id, storage_id, duration_id, container_day, container_label, container_number, status
                     FROM containers
                     WHERE container_id = ?
                     FOR UPDATE',
                    [$cid]
                )->getRowArray();
                if (!$c) {
                    continue;
                }
                if ((int)$c['storage_id'] === $sourceStorageId) {
                    $sourceContainerIds[] = $cid;
                } elseif ((int)$c['storage_id'] === $destStorageId
                    && (int)$c['status'] === 1
                    && (int)$c['duration_id'] === $sourceDuration) {
                    $destContainers[] = $c;
                }
            }

            if (empty($destContainers)) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'No active containers with matching retention duration in destination storage.']);
            }

            if (empty($sourceContainerIds)) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'No containers in source storage.']);
            }

            // Lock eligible source specimens (oldest first / FIFO) together with source container day
            $sourcePlaceholders = implode(',', array_fill(0, count($sourceContainerIds), '?'));
            $allSourceSpecimens = $db->query(
                "SELECT s.specimens_id, s.container_id, s.slot_no, s.remark, c.container_day
                 FROM specimens s
                 JOIN containers c ON s.container_id = c.container_id
                 WHERE s.container_id IN ({$sourcePlaceholders})
                   AND s.status = 1
                   AND s.request_to_dispose_at IS NULL
                 ORDER BY s.specimens_id ASC
                 FOR UPDATE",
                $sourceContainerIds
            )->getResultArray();

            // RBM-172: Relocate only specimens whose day category is ticked/selected.
            $specimens = [];
            foreach ($allSourceSpecimens as $specimenRow) {
                if (in_array((int)$specimenRow['container_day'], $selectedDays, true)) {
                    $specimens[] = $specimenRow;
                }
            }

            if (empty($specimens)) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'No active, unrequested specimens to relocate for the selected day(s).']);
            }

            // Lock destination specimens and compute occupied slots (active status=1 only)
            $destContainerIds   = array_map('intval', array_column($destContainers, 'container_id'));
            $destPlaceholders   = implode(',', array_fill(0, count($destContainerIds), '?'));
            $occupiedRows = $db->query(
                "SELECT container_id, slot_no
                 FROM specimens
                 WHERE container_id IN ({$destPlaceholders})
                   AND status = 1
                   AND slot_no IS NOT NULL
                 ORDER BY container_id ASC, slot_no ASC
                 FOR UPDATE",
                $destContainerIds
            )->getResultArray();

            $occupiedSlots = [];
            foreach ($occupiedRows as $row) {
                $cid  = (int)$row['container_id'];
                $slot = (int)$row['slot_no'];
                if ($slot >= 1 && $slot <= 100) {
                    $occupiedSlots[$cid][$slot] = true;
                }
            }

            // Build free slots per day: day => [container_id ASC, slot_no ASC] (max 100 slots per container)
            // RBM-166: destination container must match source container day category (container_day).
            $freeSlotsByDay = [];
            foreach ($destContainers as $c) {
                $cid = (int)$c['container_id'];
                $day = (int)$c['container_day'];
                for ($slot = 1; $slot <= 100; $slot++) {
                    if (empty($occupiedSlots[$cid][$slot])) {
                        $freeSlotsByDay[$day][] = ['container_id' => $cid, 'slot_no' => $slot];
                    }
                }
            }

            $requiredSlots  = count($specimens);
            $availableSlots = 0;
            foreach ($freeSlotsByDay as $daySlots) {
                $availableSlots += count($daySlots);
            }
            if ($availableSlots <= 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Destination storage has no free slots.',
                ]);
            }

            // Assign each eligible specimen to a free slot on the same day category.
            // Specimens whose day has no active container / no free slot in destination are skipped (remain).
            $assignments = [];
            $dayCursor   = [];
            foreach ($specimens as $spec) {
                $day = (int)$spec['container_day'];
                $idx = $dayCursor[$day] ?? 0;
                if (empty($freeSlotsByDay[$day]) || !isset($freeSlotsByDay[$day][$idx])) {
                    continue;
                }
                $target = $freeSlotsByDay[$day][$idx];
                $dayCursor[$day] = $idx + 1;
                $assignments[] = [
                    'specimens_id'    => $spec['specimens_id'],
                    'container_id'    => $target['container_id'],
                    'slot_no'         => $target['slot_no'],
                    'previous_remark' => $spec['remark'] ?? '',
                ];
            }

            $relocatedCount = count($assignments);
            if ($relocatedCount === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Destination storage has no free slots for the source specimen day(s).',
                ]);
            }

            $remainingCount = $requiredSlots - $relocatedCount;

            $currentDateTime = date('Y-m-d H:i:s');
            $currentUserId   = session()->get('user_email') ?? session()->get('email') ?? 'system';

            foreach ($assignments as $assignment) {
                // RBM-172: Append relocation note instead of overwriting prior history.
                $relocationNote = 'Relocated from storage ' . esc($sourceStorage['storage_name']) . ' (' . $sourceStorageId . ') to ' . esc($destStorage['storage_name']) . ' (' . $destStorageId . ') by ' . esc($currentUserId) . ' on ' . $currentDateTime . (empty($reason) ? '' : ' - Reason: ' . esc($reason));
                $previousRemark = trim((string)($assignment['previous_remark'] ?? ''));
                $newRemark = $previousRemark !== '' ? ($previousRemark . ' | ' . $relocationNote) : $relocationNote;

                $db->table('specimens')
                    ->where('specimens_id', $assignment['specimens_id'])
                    ->update([
                        'container_id' => $assignment['container_id'],
                        'slot_no'      => $assignment['slot_no'],
                        'remark'       => $newRemark,
                    ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'Database transaction error.']);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $errorMessage = $e->getMessage();
            // RBM-177: Tangani ERROR 1062 Duplicate entry dari DB (slot aktif sudah dihuni).
            if (str_contains($errorMessage, '1062') || str_contains($errorMessage, 'Duplicate entry')) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Slot already occupied by an active specimen. Relocation aborted.',
                ]);
            }
            log_message('error', '[relocateStorage] ' . $errorMessage);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Server error. Please try again.',
            ]);
        }

        // RBM-172: Post-commit work is isolated so logging/response query failure never reports
        // a committed relocation as failed.
        try {
            AuditTrailService::log(
                'MAINTENANCE',
                'STORAGE_RELOCATE',
                "Relocated {$relocatedCount} specimen(s) from storage {$sourceStorage['storage_name']} (#{$sourceStorageId}) to storage {$destStorage['storage_name']} (#{$destStorageId})"
                    . ($remainingCount > 0 ? " - {$remainingCount} specimen(s) remaining in source" : '')
                    . ($reason !== '' ? " - Reason: {$reason}" : ''),
                "storage:{$sourceStorageId}:{$destStorageId}"
            );
        } catch (\Throwable $e) {
            log_message('error', '[relocateStorage][audit] ' . $e->getMessage());
        }

        $destinations = [];
        try {
            $destinations = $this->buildRelocateDestinations($db, $sourceStorage, $sourceStorageId, $role, $sessionUnitIds);
        } catch (\Throwable $e) {
            log_message('error', '[relocateStorage][destinations] ' . $e->getMessage());
        }

        $sourceByDay = array_fill(0, 7, 0);
        try {
            $sourceByDay = $this->buildSourceRemainingByDay($db, $sourceStorageId);
        } catch (\Throwable $e) {
            log_message('error', '[relocateStorage][source_by_day] ' . $e->getMessage());
        }

        // Selected-day breakdown keeps partial-relocation preview consistent with remaining_count.
        $selectedByDay = $sourceByDay;
        foreach ([0, 1, 2, 3, 4, 5, 6] as $dayIdx) {
            if (!in_array($dayIdx, $selectedDays, true)) {
                $selectedByDay[$dayIdx] = 0;
            }
        }

        $message = $remainingCount > 0
            ? "Relocated {$relocatedCount} of {$requiredSlots} selected specimen(s) from {$sourceStorage['storage_name']} to {$destStorage['storage_name']}. {$remainingCount} selected specimen(s) still remaining."
            : "Successfully relocated {$relocatedCount} selected specimen(s) from {$sourceStorage['storage_name']} to {$destStorage['storage_name']}.";

        return $this->response->setJSON([
            'success'              => true,
            'message'              => $message,
            'partial'              => $remainingCount > 0,
            'relocated_count'      => $relocatedCount,
            'remaining_count'      => $remainingCount,
            'remaining_free_slots' => $availableSlots - $relocatedCount,
            'destinations'         => $destinations,
            'source_by_day'        => $sourceByDay,
            'selected_by_day'      => $selectedByDay,
            'selected_days'        => $selectedDays,
        ]);
    }

    /* ===================== UPDATE CONTAINER ===================== */
    public function updateContainer($id)
    {
        $id        = (int) $id;
        $container = $this->containersModel->find($id);

        if (!$container) {
            return $this->response->setJSON(['success' => false, 'message' => 'Container not found.']);
        }

        $number     = (int) $this->request->getPost('container_number');
        $label      = trim($this->request->getPost('container_label') ?? '');
        $day        = (int) $this->request->getPost('container_day');
        $durationId = (int) $this->request->getPost('duration_id');
        $status     = (int) $this->request->getPost('status');
        $remark     = trim($this->request->getPost('remark') ?? '');

        if ($number < 1) {
            return $this->response->setJSON(['success' => false, 'message' => 'Container number must be at least 1.']);
        }
        if (empty($label)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Container label is required.']);
        }
        if (!in_array($durationId, [1, 2, 3, 4, 5], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid duration.']);
        }
        if (!in_array($status, [1, 2, 3])) {
            $status = 1;
        }
        if (!in_array($day, [0, 1, 2, 3, 4, 5, 6])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid day selection.']);
        }

        // RBM-172: Container duration must match parent storage; day cannot change while active specimens exist.
        $storage = $this->storagesModel->find((int)$container['storage_id']);
        if (!$storage) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parent storage not found.']);
        }
        if ((int)$storage['duration_id'] !== $durationId) {
            return $this->response->setJSON(['success' => false, 'message' => 'Container duration must match parent storage retention duration.']);
        }
        if ($day !== (int)$container['container_day']) {
            $activeCount = \Config\Database::connect()->table('specimens')
                ->where('container_id', $id)
                ->where('status', 1)
                ->countAllResults();
            if ($activeCount > 0) {
                return $this->response->setJSON(['success' => false, 'message' => 'Cannot change day schedule while container has active specimens.']);
            }
        }

        // Semak pendua (container_number + container_day + storage_id) kecuali rekod semasa
        $duplicate = $this->containersModel
            ->where('storage_id',       $container['storage_id'])
            ->where('container_number', $number)
            ->where('container_day',    $day)
            ->where('container_id !=',  $id)
            ->first();

        if ($duplicate) {
            $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            return $this->response->setJSON([
                'success' => false,
                'message' => "Container No. {$number} already exists for " . ($dayNames[$day] ?? 'this day') . " in this storage."
            ]);
        }

        $updated = $this->containersModel->update($id, [
            'container_number' => $number,
            'container_label'  => $label,
            'container_day'    => $day,
            'duration_id'      => $durationId,
            'status'           => $status,
            'remark'           => $remark,
        ]);

        if ($updated) {
            AuditTrailService::log('MAINTENANCE', 'UPDATE_CONTAINER', "Updated container #{$id} ({$label}, duration_id={$durationId}, status={$status})", "container:{$id}");
            return $this->response->setJSON(['success' => true, 'message' => 'Container updated successfully.']);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Failed to update container.']);
    }

    /* ===================== CREATE CONTAINER (MULTI-DAY INSERT SUPPORT) ===================== */
    public function createContainer()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized entry format sequence context.'
            ]);
        }

        $storage_id       = (int)$this->request->getPost('storage_id');
        $duration_id      = (int)$this->request->getPost('duration_id');
        $container_number = (int)$this->request->getPost('container_number');
        $status           = (int)$this->request->getPost('status');
        $remark           = $this->request->getPost('remark');
        $days             = $this->request->getPost('container_day');

        if (!$storage_id)       return $this->response->setJSON(['success' => false, 'message' => 'Storage is required']);
        if (!$duration_id)      return $this->response->setJSON(['success' => false, 'message' => 'Duration parameter missing']);
        if (!$container_number) return $this->response->setJSON(['success' => false, 'message' => 'Container number tracker missing']);
        if (empty($days) || !is_array($days)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Select at least one workspace active schedule day']);
        }

        // RBM-172: Container duration must match parent storage retention duration.
        $storage = $this->storagesModel->find($storage_id);
        if (!$storage) {
            return $this->response->setJSON(['success' => false, 'message' => 'Storage not found']);
        }
        if (!in_array($duration_id, [1, 2, 3, 4, 5], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid duration']);
        }
        if ((int)$storage['duration_id'] !== $duration_id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Container duration must match parent storage retention duration.']);
        }

        $days = array_values(array_unique(array_map('intval', $days)));
        foreach ($days as $dayInt) {
            if ($dayInt < 0 || $dayInt > 6) {
                return $this->response->setJSON(['success' => false, 'message' => 'Invalid day selection']);
            }
        }

        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $db = \Config\Database::connect();

        // Comprehensive pre-check logic layout ensuring duplicate slots are blocked completely before writes loop starts
        foreach ($days as $day) {
            $duplicateCheck = $this->containersModel
                ->where('storage_id', $storage_id)
                ->where('container_number', $container_number)
                ->where('container_day', (int)$day)
                ->first();

            if ($duplicateCheck) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => "Container Number {$container_number} already mapped to " . ($dayNames[(int)$day] ?? 'Chosen Day') . " under this device setup."
                ]);
            }
        }

        $db->transBegin();

        try {
            foreach ($days as $day) {
                $dayInt = (int)$day;
                $label = 'No. ' . $container_number . ' - ' . ($dayNames[$dayInt] ?? '');

                $this->containersModel->insert([
                    'storage_id'       => $storage_id,
                    'duration_id'      => $duration_id,
                    'container_number' => $container_number,
                    'container_label'  => $label,
                    'container_day'    => $dayInt,
                    'status'           => $status,
                    'remark'           => $remark,
                    'created_at'       => date('Y-m-d H:i:s'),
                    'created_by'       => session('username') ?? session('email') ?? 'system'
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON(['success' => false, 'message' => 'Database transaction failed during generation loops.']);
            }

            $db->transCommit();
            AuditTrailService::log('MAINTENANCE', 'CREATE_CONTAINER', "Created container No. {$container_number} in storage #{$storage_id} for " . count($days) . ' day(s)', "storage:{$storage_id}");
            return $this->response->setJSON(['success' => true, 'message' => 'Containers successfully initialized across all target active workspace loop schedules.']);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[createContainer Engine Failure Block] ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Critical internal data processor failure.'
            ]);
        }
    }

    // ------------------- AJAX ENDPOINTS -------------------

    public function storages($unitCode)
    {
        $storages = $this->storagesModel
            ->where('units_code', $unitCode)
            ->orderBy('storage_name', 'ASC')
            ->findAll();

        return $this->response->setJSON($storages);
    }

    public function containerNumbers($storageId)
    {
        $containers = $this->containersModel
            ->select('DISTINCT(container_number) as container_number')
            ->where('storage_id', $storageId)
            ->orderBy('container_number', 'ASC')
            ->findAll();

        return $this->response->setJSON($containers);
    }

    // Kembalikan nombor container seterusnya (MAX + 1) bagi storage tertentu
    public function nextContainerNumber($storageId)
    {
        $storageId = (int) $storageId;

        $db     = \Config\Database::connect();
        $result = $db->table('containers')
            ->selectMax('container_number', 'max_num')
            ->where('storage_id', $storageId)
            ->get()
            ->getRowArray();

        $next = isset($result['max_num']) && $result['max_num'] !== null
            ? (int)$result['max_num'] + 1
            : 1;

        return $this->response->setJSON(['next' => $next]);
    }

    public function containersToday($storageId, $containerNumber)
    {
        $today = (int) date('w'); // Normalised numeric assignment representing contemporary weekday loop

        $containers = $this->containersModel
            ->where('storage_id', $storageId)
            ->where('container_number', $containerNumber)
            ->where('container_day', $today)
            ->orderBy('container_label', 'ASC')
            ->findAll();

        return $this->response->setJSON($containers);
    }

    public function slots($containerId)
    {
        $maxSlots = 100;

        $usedSlots = $this->containersModel->db->table('specimens')
            ->select('slot_no')
            ->where('container_id', $containerId)
            ->where('status', 1)
            ->get()->getResultArray();

        $used = array_column($usedSlots, 'slot_no');
        $slots = [];
        for ($i = 1; $i <= $maxSlots; $i++) {
            $slots[] = [
                'slot_no' => $i,
                'display' => $i,
                'disabled' => in_array($i, $used)
            ];
        }

        return $this->response->setJSON([
            'used' => count($used),
            'max' => $maxSlots,
            'slots' => $slots
        ]);
    }
}
