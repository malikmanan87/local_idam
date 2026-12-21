<?php

namespace App\Controllers;

use App\Libraries\AuditTrailService;
use App\Models\UnitsModel;
use App\Models\StoragesModel;
use App\Models\ContainersModel;
use App\Models\SpecimensModel;

class SpecimenController extends BaseController
{
    protected $maxSlots = 100;

    // Unit/Specimen statuses
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE   = 1;
    const STATUS_DISPOSED = 2;

    /**
     * DISPLAY BULK REGISTRATION WORKSPACE & WORKSPACE REGISTRY HISTORY
     */
    public function index()
    {
        $unitsModel = new \App\Models\UnitsModel();
        $specimensModel = new \App\Models\SpecimensModel();

        // Mengambil data senarai unit untuk paparan butang pilihan di borang atas
        $data['units'] = $unitsModel->orderBy('units_name', 'ASC')->findAll();

        // ============================================================
        // ROLE-BASED SESSION FILTERING & ACCESSIBILITY MATRIX
        // ============================================================
        $role = (int) session()->get('role');
        $rawSessionUnits = session()->get('unit_id') ?? [];

        // Normalisasi data unit_id dari sesi kepada bentuk Array Integer yang bersih
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        // Membina Query Asas bagi Pautan Sejarah Pendaftaran (48 Jam Terakhir)
        $query = $specimensModel
            ->select('specimens.*, units.units_name, containers.container_label, storages.storage_name')
            ->join('units', 'specimens.units_id = units.units_id', 'left')
            ->join('containers', 'specimens.container_id = containers.container_id', 'left')
            ->join('storages', 'containers.storage_id = storages.storage_id', 'left')
            ->where('specimens.created_at >=', date('Y-m-d H:i:s', strtotime('-48 hours')));

        // SEKATAN KESELAMATAN: Jika BUKAN Superuser (2) atau Admin (3), tapis data ikut skop unit pengguna sahaja
        if ($role !== 2 && $role !== 3) {
            if (!empty($sessionUnitIds)) {
                $query->whereIn('specimens.units_id', $sessionUnitIds);
            } else {
                // Skenario sandaran keselamatan: Sekiranya data sesi tidak sah, sekat semua rekod (pulangkan kosong)
                $query->where('specimens.units_id', 0);
            }
        }

        // Susun hasil akhir: Spesimen paling baru didaftarkan akan sentiasa berada di baris atas sekali (DESC)
        $data['recentHistory'] = $query->orderBy('specimens.created_at', 'DESC')->findAll();

        // Pulangkan data lengkap ke paparan View bulk_registration
        return view('forms/bulk_registration', $data);
    }

    // -----------------------------
    // AJAX: storages by unit
    // -----------------------------
    public function getStorages($units_code)
    {
        $unit = (new UnitsModel())->where('units_code', $units_code)->where('status', 1)->first();

        if (!$unit) {
            return $this->response->setJSON([]);
        }

        $storages = (new StoragesModel())
            ->where('units_code', $units_code)
            ->where('status', 1) // Hanya storan aktif
            ->findAll();

        return $this->response->setJSON($storages);
    }

    // -----------------------------
    // AJAX: container numbers by storage (Active for target storage date)
    // -----------------------------
    public function getContainerNumbers($storage_id)
    {
        $storageDate = $this->request->getGet('storage_date');
        if ($storageDate && strtotime($storageDate)) {
            $minDate = date('Y-m-d', strtotime('-7 days'));
            $maxDate = date('Y-m-d');
            if ($storageDate < $minDate || $storageDate > $maxDate) {
                $storageDate = $maxDate;
            }
            $targetDay = (int) date('w', strtotime($storageDate));
        } else {
            $targetDay = (int) date('w');
        }

        $db = \Config\Database::connect();

        // GROUP BY container_number — hanya paparkan box number yang mempunyai container AKTIF (status=1) untuk HARI SASARAN
        $numbers = $db->table('containers c')
            ->select('c.container_number, MAX(c.status) as status')
            ->join('storages st', 'c.storage_id = st.storage_id', 'inner')
            ->where('c.storage_id', (int)$storage_id)
            ->where('c.container_day', $targetDay)
            ->where('c.status', 1) // Hanya container aktif hari sasaran
            ->where('st.status', 1) // Hanya jika storan induk aktif
            ->groupBy('c.container_number')
            ->orderBy('c.container_number', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON($numbers);
    }


    // -----------------------------
    // AJAX: containers by storage + number (ACTIVE STATUS 1 for target storage date)
    // -----------------------------
    public function getTodayContainers($storage_id, $container_number)
    {
        $storageDate = $this->request->getGet('storage_date');
        if ($storageDate && strtotime($storageDate)) {
            $minDate = date('Y-m-d', strtotime('-7 days'));
            $maxDate = date('Y-m-d');
            if ($storageDate < $minDate || $storageDate > $maxDate) {
                $storageDate = $maxDate;
            }
            $targetDay = (int) date('w', strtotime($storageDate));
        } else {
            $targetDay = (int) date('w');
        }

        $containersModel = new ContainersModel();

        $containers = $containersModel
            ->select('container_id, container_label, container_day, duration_id, status')
            ->where('storage_id', (int)$storage_id)
            ->where('container_number', (int)$container_number)
            ->where('container_day', $targetDay)
            ->where('status', 1) // Hanya container aktif dibenarkan untuk pendaftaran
            ->orderBy('container_id', 'ASC')
            ->findAll();

        return $this->response->setJSON($containers);
    }

    // -----------------------------
    // AJAX: specimen slots
    // -----------------------------
    public function getSpecimens($container_id)
    {
        $model = new SpecimensModel();

        $usedSlots = $model->select('slot_no')
            ->where('container_id', $container_id)
            ->where('status', self::STATUS_ACTIVE)
            ->findAll();

        $usedMap = array_column($usedSlots, 'slot_no', 'slot_no');

        $slots = [];
        for ($i = 1; $i <= $this->maxSlots; $i++) {
            $slots[] = [
                'slot_no' => $i,
                'display' => "Slot {$i}",
                'disabled' => isset($usedMap[$i])
            ];
        }

        return $this->response->setJSON([
            'used'  => count($usedMap),
            'max'   => $this->maxSlots,
            'slots' => $slots
        ]);
    }

    // -----------------------------
    // Save specimen
    // -----------------------------
    public function save()
    {
        $model = new SpecimensModel();
        $data  = $this->request->getPost();
        $isAjax = $this->request->isAJAX();

        // Validation
        $rules = [
            'specimens_code' => 'required|min_length[3]|max_length[50]',
            'unit_id'        => 'required|is_natural_no_zero',
            'container_id'   => 'required|is_natural_no_zero',
            'slot_no'        => 'required|is_natural_no_zero'
        ];

        if (! $this->validate($rules)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => implode(', ', $this->validator->getErrors())]);
            }
            return redirect()->back()->with('error', implode(', ', $this->validator->getErrors()));
        }

        // RBM-171: Lock container row before reading occupancy (serialize with relocate & other registrations)
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $container = $db->query(
                'SELECT * FROM containers WHERE container_id = ? FOR UPDATE',
                [(int)$data['container_id']]
            )->getRowArray();

            if (! $container) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Invalid container selected.']);
                }
                return redirect()->back()->with('error', 'Invalid container selected.');
            }

            if ((int)$container['status'] !== 1) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Selected container is not active.']);
                }
                return redirect()->back()->with('error', 'Selected container is not active.');
            }

            $today = (int) date('w');
            if ((int)$container['container_day'] !== $today) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Selected container is not valid for today.']);
                }
                return redirect()->back()->with('error', 'Selected container is not valid for today.');
            }

            // Check if specimen code already active (locking read = latest committed data)
            $activeSpecimen = $db->query(
                'SELECT specimens_id FROM specimens WHERE specimens_code = ? AND status = ? LIMIT 1 FOR UPDATE',
                [$data['specimens_code'], self::STATUS_ACTIVE]
            )->getRowArray();
            if ($activeSpecimen) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Specimen code already exists and is active.']);
                }
                return redirect()->back()->with('error', 'Specimen code already exists and is active.');
            }

            // Check if slot occupied (locking read)
            $slotOccupied = $db->query(
                'SELECT specimens_id FROM specimens WHERE container_id = ? AND slot_no = ? AND status = ? LIMIT 1 FOR UPDATE',
                [(int)$data['container_id'], (int)$data['slot_no'], self::STATUS_ACTIVE]
            )->getRowArray();
            if ($slotOccupied) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Slot already occupied by an active specimen. Please choose another slot or container.']);
                }
                return redirect()->back()->with('error', 'Slot already occupied.');
            }

            // Insert specimen
            $model->insert([
                'specimens_code' => $data['specimens_code'],
                'container_id'   => $data['container_id'],
                'slot_no'        => $data['slot_no'],
                'units_id'       => $data['unit_id'],
                'status'         => self::STATUS_ACTIVE,
                'created_by'     => session()->get('email') ?? 'system'
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Database layer lock error encountered.']);
                }
                return redirect()->back()->with('error', 'Database layer lock error encountered.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $errorMessage = $e->getMessage();
            // RBM-176: Paparkan mesej mesra pengguna untuk Duplicate entry slot aktif (ERROR 1062).
            if (str_contains($errorMessage, '1062') || str_contains($errorMessage, 'Duplicate entry')) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Slot already occupied by an active specimen. Please choose another slot or container.']);
                }
                return redirect()->back()->with('error', 'Slot already occupied by an active specimen. Please choose another slot or container.');
            }
            log_message('error', '[save] ' . $errorMessage);
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'A critical system error occurred during registration.']);
            }
            return redirect()->back()->with('error', 'A critical system error occurred during registration.');
        }

        AuditTrailService::log(
            'SPECIMEN',
            'REGISTER',
            "Registered specimen {$data['specimens_code']} in container #{$data['container_id']} slot {$data['slot_no']}",
            $data['specimens_code']
        );

        if ($isAjax) {
            return $this->response->setJSON(['success' => true, 'message' => 'Specimen registered successfully.', 'csrf_token' => csrf_token(), 'csrf_hash' => csrf_hash()]);
        }
        return redirect()->back()->with('success', 'Specimen registered successfully.');
    }

    /**
     * PROCESS HIGH-VOLUME SEQUENTIAL BULK REGISTRATION 
     */
    public function saveBulk()
    {
        $model = new SpecimensModel();

        $isAjax = $this->request->isAJAX();

        $unitId = $this->request->getPost('unit_id');
        $containerId = $this->request->getPost('container_id');
        $rawCodesText = $this->request->getPost('specimens_codes') ?? '';
        $storageDate = trim($this->request->getPost('storage_date') ?? '');

        // CR-06: Storage date validation (Backdated up to 7 days, no future dates allowed)
        $todayDateStr = date('Y-m-d');
        $minDateStr = date('Y-m-d', strtotime('-7 days'));
        $isBackdated = false;

        if (!empty($storageDate) && strtotime($storageDate)) {
            if ($storageDate > $todayDateStr) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Registration Blocked: Storage date cannot be in the future.']);
                }
                return redirect()->back()->withInput()->with('error', 'Registration Blocked: Storage date cannot be in the future.');
            }
            if ($storageDate < $minDateStr) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Registration Blocked: Backdated storage date cannot exceed 7 days in the past.']);
                }
                return redirect()->back()->withInput()->with('error', 'Registration Blocked: Backdated storage date cannot exceed 7 days in the past.');
            }
            if ($storageDate !== $todayDateStr) {
                $isBackdated = true;
            }
            $targetDay = (int) date('w', strtotime($storageDate));
        } else {
            $storageDate = $todayDateStr;
            $targetDay = (int) date('w');
        }

        if (!$unitId || !$containerId || empty(trim($rawCodesText))) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Required bulk parameters or code inputs are missing.']);
            }
            return redirect()->back()->with('error', 'Required bulk parameters or code inputs are missing.');
        }

        // Explode codes line-by-line, trim spaces, drop blanks, enforce uniqueness
        $codes = array_values(array_unique(array_filter(array_map('trim', explode("\n", $rawCodesText)), 'strlen')));

        if (empty($codes)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'No valid specimen strings found.']);
            }
            return redirect()->back()->with('error', 'No valid specimen strings found.');
        }

        $container = (new ContainersModel())->find($containerId);
        if (!$container) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Target container box identifier does not exist.']);
            }
            return redirect()->back()->with('error', 'Target container box identifier does not exist.');
        }

        // Semak status container — sekat jika inactive atau under maintenance
        if ((int)$container['status'] !== 1) {
            $statusLabel = (int)$container['status'] === 2 ? 'Inactive' : 'Under Maintenance';
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => "Registration Blocked: Container box is currently [{$statusLabel}] and cannot accept new specimens."]);
            }
            return redirect()->back()->with('error', "Registration Blocked: Container box is currently [{$statusLabel}] and cannot accept new specimens.");
        }

        // Semak status storage induk — sekat jika inactive atau under maintenance
        $storage = (new StoragesModel())->find($container['storage_id']);
        if (!$storage || (int)$storage['status'] !== 1) {
            $storageLabel = isset($storage['status']) && (int)$storage['status'] === 3 ? 'Under Maintenance' : 'Inactive';
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => "Registration Blocked: Parent storage [{$storage['storage_name']}] is currently [{$storageLabel}] and is locked from new registrations."]);
            }
            return redirect()->back()->with('error', "Registration Blocked: Parent storage [{$storage['storage_name']}] is currently [{$storageLabel}] and is locked from new registrations.");
        }

        if ((int)$container['container_day'] !== $targetDay) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Selected container box is invalid for the chosen storage date schedule.']);
            }
            return redirect()->back()->with('error', 'Selected container box is invalid for the chosen storage date schedule.');
        }

        // CR-05: Custom Days Retention (duration_id = 5) expiry date validation
        $expiryDateTime = null;
        if ((int)($container['duration_id'] ?? 0) === 5) {
            $rawExpiryDate = trim($this->request->getPost('expiry_date') ?? '');
            if (empty($rawExpiryDate) || !strtotime($rawExpiryDate)) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Registration Blocked: Target Disposal Date is required for Custom Days containers.']);
                }
                return redirect()->back()->withInput()->with('error', 'Registration Blocked: Target Disposal Date is required for Custom Days containers.');
            }
            if ($rawExpiryDate < $storageDate) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Registration Blocked: Target Disposal Date cannot be earlier than the storage date.']);
                }
                return redirect()->back()->withInput()->with('error', 'Registration Blocked: Target Disposal Date cannot be earlier than the storage date.');
            }
            $expiryDateTime = date('Y-m-d', strtotime($rawExpiryDate)) . ' 00:00:00';
        }

        // Execute transactions cleanly
        $db = \Config\Database::connect();
        $db->transBegin();

        $successCount = 0;
        $operatorEmail = session()->get('email') ?? 'system';
        $operatorName = explode('@', $operatorEmail)[0];
        $currentTimeStr = date('H:i:s');
        $createdAt = $isBackdated ? ($storageDate . ' ' . $currentTimeStr) : date('Y-m-d H:i:s');
        $auditRemark = $isBackdated ? ('Backdated entry: Stored on ' . date('d-m-Y', strtotime($storageDate)) . ' | Registered by ' . $operatorName . ' on ' . date('d-m-Y h:i A')) : null;

        try {
            // RBM-171: Lock container row before reading slot occupancy (serialize with relocate & other registrations)
            $lockedContainer = $db->query(
                'SELECT container_id, status FROM containers WHERE container_id = ? FOR UPDATE',
                [(int)$containerId]
            )->getRowArray();

            if (!$lockedContainer) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Target container box identifier does not exist.']);
                }
                return redirect()->back()->withInput()->with('error', 'Target container box identifier does not exist.');
            }

            if ((int)$lockedContainer['status'] !== 1) {
                $db->transRollback();
                $statusLabel = (int)$lockedContainer['status'] === 2 ? 'Inactive' : 'Under Maintenance';
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => "Registration Blocked: Container box is currently [{$statusLabel}] and cannot accept new specimens."]);
                }
                return redirect()->back()->withInput()->with('error', "Registration Blocked: Container box is currently [{$statusLabel}] and cannot accept new specimens.");
            }

            // Map consecutive unassigned slots within the target container (after container lock acquired)
            $occupiedRows = $db->query(
                'SELECT slot_no FROM specimens WHERE container_id = ? AND status = ? FOR UPDATE',
                [(int)$containerId, self::STATUS_ACTIVE]
            )->getResultArray();
            $occupiedMap = array_column($occupiedRows, 'slot_no', 'slot_no');

            $availableSlots = [];
            for ($slot = 1; $slot <= $this->maxSlots; $slot++) {
                if (!isset($occupiedMap[$slot])) {
                    $availableSlots[] = $slot;
                }
            }

            if (count($codes) > count($availableSlots)) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Batch size (' . count($codes) . ') exceeds available container load spaces (' . count($availableSlots) . ' slots left).']);
                }
                return redirect()->back()->withInput()->with('error', 'Batch size (' . count($codes) . ') exceeds available container load spaces (' . count($availableSlots) . ' slots left).');
            }

            foreach ($codes as $index => $specimenCode) {
                // Safeguard against active duplicates across any unit box (locking read = latest committed data)
                $isActive = $db->query(
                    'SELECT specimens_id FROM specimens WHERE specimens_code = ? AND status = ? LIMIT 1 FOR UPDATE',
                    [$specimenCode, self::STATUS_ACTIVE]
                )->getRowArray();

                if ($isActive) {
                    $db->transRollback();
                    if ($isAjax) {
                        return $this->response->setJSON(['success' => false, 'message' => 'Registration Aborted: Specimen Code "' . esc($specimenCode) . '" is already active inside a laboratory system rack.']);
                    }
                    return redirect()->back()->withInput()->with('error', 'Registration Aborted: Specimen Code "' . esc($specimenCode) . '" is already active inside a laboratory system rack.');
                }

                $targetSlotNo = $availableSlots[$index];

                $insertRecord = [
                    'specimens_code' => $specimenCode,
                    'container_id'   => $containerId,
                    'slot_no'        => $targetSlotNo,
                    'units_id'       => $unitId,
                    'status'         => self::STATUS_ACTIVE,
                    'created_by'     => $operatorEmail,
                    'created_at'     => $createdAt,
                    'expiry_date'    => $expiryDateTime,
                ];

                if ($auditRemark !== null) {
                    $insertRecord['remark'] = $auditRemark;
                }

                $model->insert($insertRecord);

                $successCount++;
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Database layer lock error encountered.']);
                }
                return redirect()->back()->withInput()->with('error', 'Database layer lock error encountered.');
            }

            $db->transCommit();
            $successMsg = 'Successfully registered ' . $successCount . ' specimen assets into consecutive coordinates.';
            if ($isBackdated) {
                $successMsg = 'Successfully registered ' . $successCount . ' specimen assets (Backdated: ' . date('d-m-Y', strtotime($storageDate)) . ').';
            }

            AuditTrailService::log(
                'SPECIMEN',
                'REGISTER_BULK',
                "Bulk registered {$successCount} specimen(s) in container #{$containerId}" . ($isBackdated ? " (Backdated: {$storageDate})" : ''),
                "container:{$containerId}"
            );

            if ($isAjax) {
                return $this->response->setJSON(['success' => true, 'message' => $successMsg, 'csrf_token' => csrf_token(), 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->to(base_url('specimen'))->with('success', $successMsg);
        } catch (\Throwable $e) {
            $db->transRollback();
            $errorMessage = $e->getMessage();
            // RBM-176: Paparkan mesej mesra pengguna untuk Duplicate entry slot aktif (ERROR 1062).
            if (str_contains($errorMessage, '1062') || str_contains($errorMessage, 'Duplicate entry')) {
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Slot already occupied by an active specimen. Batch registration aborted.']);
                }
                return redirect()->back()->withInput()->with('error', 'Slot already occupied by an active specimen. Batch registration aborted.');
            }
            log_message('error', '[saveBulk Exception Root Handler] ' . $errorMessage);
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'A critical system error occurred during batch writes.']);
            }
            return redirect()->back()->withInput()->with('error', 'A critical system error occurred during batch writes.');
        }
    }

    /**
     * ASYNCHRONOUS ENGINE: SOFT CANCEL SPECIMEN REGISTRATION (SET STATUS = 0)
     * KEMASKINI: Menggabungkan alasan pembatalan dengan emel pengguna ke dalam lajur remark
     */
    public function cancel()
    {
        // Hanya membenarkan request berbentuk AJAX POST sahaja demi keselamatan
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Direct script access validation failed.'
            ]);
        }

        $specimenCode = $this->request->getPost('code');
        $reason = trim($this->request->getPost('reason') ?? '');

        if (empty($specimenCode) || empty($reason)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Missing target parameters or cancellation logic.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        $model = new SpecimensModel();

        // Cari rekod spesimen aktif (status = 1) berdasarkan kod spesimen unik
        $specimen = $model->where('specimens_code', $specimenCode)
            ->where('status', self::STATUS_ACTIVE)
            ->first();

        if (!$specimen) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Specimen not found or already cancelled.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        // Ambil email pengguna daripada sesi active
        $fullEmail = session()->get('email') ?? 'system@unisza.edu.my';
        $operatorEmail = explode('@', $fullEmail)[0];

        // 🌟 DAPATKAN TARIKH & MASA SEMASA
        $currentDateTime = date('d/m/Y h:i A'); // Contoh hasil: 06/07/2026 12:46 PM

        // 🌟 GABUNGKAN ALASAN + EMAIL + WAKTU KE DALAM REMARK
        $finalRemark = "Reason : " . $reason . " | Cancel By : " . $operatorEmail . " At " . $currentDateTime;

        $updateData = [
            'cancelled_by' => $operatorEmail, // Rekod siapa yang membatalkan
            'status' => 0,            // Set status kepada inactive (0)
            'remark' => $finalRemark  // Kemaskini ruangan remark dengan format gabungan baharu
        ];

        $updated = $model->update($specimen['specimens_id'], $updateData);

        if ($updated) {
            AuditTrailService::log(
                'SPECIMEN',
                'CANCEL',
                "Cancelled specimen {$specimenCode} (Reason: {$reason})",
                $specimenCode
            );
        }

        // Sentiasa pulangkan hash CSRF baharu dalam respons JSON selepas data diproses
        return $this->response->setJSON([
            'success'    => (bool)$updated,
            'message'    => $updated ? 'Registration ledger for "' . esc($specimenCode) . '" successfully set to inactive.' : 'Database infrastructure write fault.',
            'csrf_token' => csrf_token(),
            'csrf_hash'  => csrf_hash()
        ]);
    }

    // -----------------------------
    // Global Specimen Tables View
    // -----------------------------
    public function all_list()
    {
        $db = \Config\Database::connect();
        \App\Libraries\SystemSettingsService::ensureSpecimenIndexes($db);

        // 1. Ambil data sekuriti peranan dan unit daripada sesi aktif pelayar
        $userRole = (int)(session()->get('role') ?? 0);
        $rawSessionUnits = session()->get('unit_id') ?? [];

        // Normalisasi data unit daripada string/array kepada tatanan array integer bersih
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        // 2. Query Builder ringan untuk Grid Matrix Visualizer (hanya 6 lajur diperlukan)
        $specimensQuery = $db->table('specimens s')
            ->select([
                's.specimens_code AS specimenCode',
                's.slot_no',
                's.container_id',
                'c.container_label',
                'st.storage_name',
                'c.duration_id',
            ])
            ->join('containers c', 's.container_id = c.container_id', 'left')
            ->join('storages st', 'c.storage_id = st.storage_id', 'left')
            ->where('s.status', self::STATUS_ACTIVE)
            ->where('s.container_id IS NOT NULL')
            ->where('s.slot_no IS NOT NULL')
            ->where('s.specimens_code !=', '');

        // SEKURITI SPESIMEN: Jika BUKAN Superuser/Admin (Role 3), hadkan ikut unit dalam sesi
        if ($userRole !== 3) {
            if (!empty($sessionUnitIds)) {
                $specimensQuery->whereIn('s.units_id', $sessionUnitIds);
            } else {
                $specimensQuery->where('s.units_id', -1); // Paksa kosong jika tiada unit bound pada akaun
            }
        }

        $specimens = $specimensQuery->get()->getResultArray();

        // 3. Query Builder untuk Senarai Kotak Kontena (Containers Grid)
        // Kekalkan kontena AKTIF, serta kontena Inactive/Maintenance yang masih mempunyai baki spesimen aktif
        $containersQuery = $db->table('containers c')
            ->select('c.container_id, c.container_label, c.duration_id, c.status as container_status, st.storage_name, st.status as storage_status, u.units_name, u.units_code, u.status as unit_status')
            ->join('storages st', 'c.storage_id = st.storage_id', 'left')
            ->join('units u', 'st.units_code = u.units_code', 'left');

        // SEKURITI KONTENA: Diubah ke u.units_id (Membaca alias jadual units yang di-join)
        if ($userRole !== 3) {
            if (!empty($sessionUnitIds)) {
                $containersQuery->whereIn('u.units_id', $sessionUnitIds);
            } else {
                $containersQuery->where('u.units_id', -1);
            }
        }

        $allContainersRaw = $containersQuery->orderBy('u.units_code', 'ASC')
            ->orderBy('c.container_id', 'ASC')
            ->get()
            ->getResultArray();

        // 4. Pemetaan Kedudukan Slot Aktif & Pengumpulan Kontena Mengikut Unit
        $occupiedMap = [];
        foreach ($specimens as $s) {
            if (!empty($s['container_id']) && !empty($s['slot_no'])) {
                $occupiedMap[$s['container_id']][$s['slot_no']] = $s['duration_id'];
            }
        }

        $containersByUnit = [];
        foreach ($allContainersRaw as $c) {
            $isActiveAll = ((int)$c['container_status'] === 1 && (int)$c['storage_status'] === 1 && (int)($c['unit_status'] ?? 1) === 1);
            $hasActiveSpecimens = !empty($occupiedMap[$c['container_id']]);

            // Paparkan jika aktif sepenuhnya ATAU masih mempunyai spesimen aktif di dalamnya
            if ($isActiveAll || $hasActiveSpecimens) {
                $containersByUnit[$c['units_code']][] = $c;
            }
        }

        // 5. Query Master Units untuk Menu Tab/Dropdown Penapis Atas
        $unitsQuery = $db->table('units')->select('units_code, units_name, status');

        // SEKURITI TAB DROPDOWN: Hadkan tab atas mengikut skop unit milik staf sahaja
        if ($userRole !== 3) {
            if (!empty($sessionUnitIds)) {
                $unitsQuery->whereIn('units_id', $sessionUnitIds);
            } else {
                $unitsQuery->where('units_id', -1);
            }
        }

        $allUnitsRaw = $unitsQuery->orderBy('units_code', 'ASC')->get()->getResultArray();
        $units = array_values(array_filter($allUnitsRaw, function ($u) use ($containersByUnit) {
            return (int)$u['status'] === 1 || !empty($containersByUnit[$u['units_code']]);
        }));

        // 6. Pulangkan Data ke Fail Paparan View
        return view('tables/all_list', [
            'allSpecimens'     => $specimens,
            'containersByUnit' => $containersByUnit,
            'occupiedMap'      => $occupiedMap,
            'units'            => $units
        ]);
    }

    // -----------------------------
    // AJAX: Server-Side DataTables for All Specimens
    // -----------------------------
    public function allSpecimensAjax()
    {
        $request = service('request');
        $db = \Config\Database::connect();
        \App\Libraries\SystemSettingsService::ensureSpecimenIndexes($db);

        // 1. Ambil data sekuriti peranan dan unit daripada sesi aktif pelayar
        $userRole = (int)(session()->get('role') ?? 0);
        $rawSessionUnits = session()->get('unit_id') ?? [];

        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        $statusMap = [
            0 => ['label' => 'Inactive', 'class' => 'bg-danger'],
            1 => ['label' => 'Active', 'class' => 'bg-success'],
            2 => ['label' => 'Disposed', 'class' => 'bg-secondary'],
        ];

        $tubeColors = [
            1 => '#1E90FF', // Chiller 7-day
            4 => '#00bcd4', // Chiller 14-day
            2 => '#FFD700', // Freezer 14-day
            3 => '#FF4500', // Freezer 21-day
            5 => '#6f42c1', // Custom Days
        ];
        $defaultColor = '#e9ecef';

        // Parameter DataTables
        $draw = (int)($request->getPost('draw') ?? 1);
        $start = (int)($request->getPost('start') ?? 0);
        $length = (int)($request->getPost('length') ?? 10);
        $searchValue = trim($request->getPost('search')['value'] ?? '');
        $order = $request->getPost('order') ?? [];
        $durationIdParam = $request->getPost('duration_id') ?? 'all';

        // Base query builder (Hanya paparkan status Active [1] dan Disposed [2])
        $baseBuilder = $db->table('specimens s')
            ->join('containers c', 's.container_id = c.container_id', 'left')
            ->join('storages st', 'c.storage_id = st.storage_id', 'left')
            ->join('units u', 's.units_id = u.units_id', 'left')
            ->whereIn('s.status', [self::STATUS_ACTIVE, self::STATUS_DISPOSED])
            ->where('s.specimens_code !=', '');

        // Penapisan Kategori / Tempoh Storan (Duration ID)
        if ($durationIdParam !== 'all' && !empty($durationIdParam)) {
            $baseBuilder->where('c.duration_id', (int)$durationIdParam);
        }

        // SEKURITI SPESIMEN: Role 1 & 2 terhad kepada unit sendiri, Role 3 (Admin) semua
        if ($userRole !== 3) {
            if (!empty($sessionUnitIds)) {
                $baseBuilder->whereIn('s.units_id', $sessionUnitIds);
            } else {
                $baseBuilder->where('s.units_id', -1);
            }
        }

        // Jumlah rekod keseluruhan sebelum filter carian
        $recordsTotal = (clone $baseBuilder)->countAllResults();

        // Penapisan Carian (Search)
        if ($searchValue !== '') {
            $baseBuilder->groupStart()
                ->like('s.specimens_code', $searchValue)
                ->orLike('s.slot_no', $searchValue)
                ->orLike('c.container_label', $searchValue)
                ->orLike('st.storage_name', $searchValue)
                ->orLike('u.units_name', $searchValue)
                ->orLike('s.created_by', $searchValue)
                ->orLike('s.remark', $searchValue);

            $searchLower = strtolower($searchValue);
            if (strpos('active', $searchLower) !== false) {
                $baseBuilder->orWhere('s.status', 1);
            }
            if (strpos('inactive', $searchLower) !== false) {
                $baseBuilder->orWhere('s.status', 0);
            }
            if (strpos('disposed', $searchLower) !== false) {
                $baseBuilder->orWhere('s.status', 2);
            }
            if (strpos($searchLower, 'chiller') !== false) {
                $baseBuilder->orWhereIn('c.duration_id', [1, 4]);
            }
            if (strpos($searchLower, 'freezer') !== false) {
                $baseBuilder->orWhereIn('c.duration_id', [2, 3]);
            }
            if (strpos($searchLower, '7-day') !== false || strpos($searchLower, '7 day') !== false) {
                $baseBuilder->orWhere('c.duration_id', 1);
            }
            if (strpos($searchLower, '14-day') !== false || strpos($searchLower, '14 day') !== false) {
                $baseBuilder->orWhereIn('c.duration_id', [2, 4]);
            }
            if (strpos($searchLower, '21-day') !== false || strpos($searchLower, '21 day') !== false) {
                $baseBuilder->orWhere('c.duration_id', 3);
            }

            $baseBuilder->groupEnd();
        }

        // Jumlah rekod selepas ditapis carian
        $recordsFiltered = (clone $baseBuilder)->countAllResults();

        // Pemetaan Lajur untuk Penyusunan (Ordering)
        $columnsMap = [
            0 => 's.specimens_id',
            1 => 's.specimens_code',
            2 => 's.slot_no',
            3 => 'c.container_label',
            4 => 'st.storage_name',
            5 => 'u.units_name',
            6 => 's.created_at',
            7 => 's.created_by',
            8 => 's.created_at',
            9 => 's.status',
            10 => 's.remark',
        ];

        if (!empty($order) && is_array($order)) {
            foreach ($order as $ord) {
                $colIdx = (int)($ord['column'] ?? 0);
                $colDir = strtoupper($ord['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
                if ($colIdx === 8) {
                    // Umur: umur bertambah jika tarikh dicipta lebih awal
                    $colDir = $colDir === 'DESC' ? 'ASC' : 'DESC';
                    $baseBuilder->orderBy('s.created_at', $colDir);
                } elseif ($colIdx === 9) {
                    // Susunan Khas Status: Active (1) -> Inactive (0) -> Disposed (2)
                    $statusOrderExpr = "CASE s.status WHEN 1 THEN 1 WHEN 0 THEN 2 WHEN 2 THEN 3 ELSE 4 END";
                    $baseBuilder->orderBy($statusOrderExpr, $colDir, false);
                    $baseBuilder->orderBy('s.created_at', 'DESC');
                } elseif (isset($columnsMap[$colIdx])) {
                    $baseBuilder->orderBy($columnsMap[$colIdx], $colDir);
                }
            }
        } else {
            $baseBuilder->orderBy("CASE s.status WHEN 1 THEN 1 WHEN 0 THEN 2 WHEN 2 THEN 3 ELSE 4 END", 'ASC', false)
                ->orderBy('s.created_at', 'DESC');
        }

        // Paginasi (Pagination)
        if ($length > 0) {
            $baseBuilder->limit($length, $start);
        }

        $records = $baseBuilder->select([
            's.specimens_id',
            's.specimens_code',
            's.slot_no',
            's.container_id',
            's.units_id',
            's.created_at',
            's.created_by',
            's.status',
            's.remark',
            'c.container_label',
            'st.storage_name',
            'u.units_name',
            'DATEDIFF(NOW(), s.created_at) AS age_days',
            'c.duration_id'
        ])->get()->getResultArray();

        $durationMetaMap = [
            1 => ['label' => '7-day (Chiller)', 'bg' => '#1E90FF', 'text' => '#fff'],
            4 => ['label' => '14-day (Chiller)', 'bg' => '#00bcd4', 'text' => '#000'],
            2 => ['label' => '14-day (Freezer)', 'bg' => '#FFD700', 'text' => '#000'],
            3 => ['label' => '21-day (Freezer)', 'bg' => '#FF4500', 'text' => '#fff'],
        ];

        $data = [];
        $i = $start + 1;
        foreach ($records as $s) {
            $durationId = $s['duration_id'] ?? null;
            $tubeColor = $tubeColors[$durationId] ?? $defaultColor;
            $specimenCode = trim($s['specimens_code'] ?? '-');

            $currentStatus = isset($s['status']) ? (int)$s['status'] : 0;
            $currentMeta = $statusMap[$currentStatus] ?? ['label' => 'Inactive', 'class' => 'bg-danger'];

            $dMeta = $durationMetaMap[$durationId] ?? null;
            $categoryBadge = $dMeta 
                ? '<div class="mt-1"><span class="badge" style="background:' . $dMeta['bg'] . '; color:' . $dMeta['text'] . '; font-size:0.7rem; font-weight:600;">' . $dMeta['label'] . '</span></div>' 
                : '';

            $svgHtml = '<svg width="120" height="34" viewBox="0 0 120 34" xmlns="http://www.w3.org/2000/svg" class="barcode-tube" style="cursor:pointer" '
                . 'role="img" '
                . 'aria-label="Specimen ' . esc($specimenCode) . '" '
                . 'data-specimen="' . esc($specimenCode, 'attr') . '">'
                . '<rect x="4" y="4" rx="14" ry="14" width="108" height="26" fill="#e9ecef" stroke="#adb5bd" stroke-width="1.5" />'
                . '<rect x="108" y="6" rx="6" ry="6" width="10" height="22" fill="#6c757d" />'
                . '<rect x="6" y="6" rx="12" ry="12" width="90" height="22" fill="' . $tubeColor . '" opacity="0.85" />'
                . '<text x="50" y="22" text-anchor="middle" font-size="9" fill="#fff" font-weight="700">' . esc($specimenCode) . '</text>'
                . '</svg>';

            $data[] = [
                $i++,
                $svgHtml,
                '<span class="fw-bold">' . esc($s['slot_no'] ?? '-') . '</span>',
                esc($s['container_label'] ?? '-'),
                '<small class="text-muted d-block"><i class="fa-solid fa-database me-1"></i>' . esc($s['storage_name'] ?? '-') . '</small>' . $categoryBadge,
                '<span class="badge bg-light text-dark border py-1 px-2">' . esc($s['units_name'] ?? '-') . '</span>',
                !empty($s['created_at']) ? date('d-m-Y h:i A', strtotime($s['created_at'])) : '-',
                !empty($s['created_by']) ? esc(explode('@', $s['created_by'])[0]) : '-',
                '<span class="badge bg-secondary">' . esc($s['age_days'] ?? '-') . '</span>',
                '<span class="badge ' . $currentMeta['class'] . '">' . $currentMeta['label'] . '</span>',
                !empty($s['remark']) ? '<span style="max-width: 180px; word-wrap: break-word; display: inline-block;">' . esc(preg_replace('/@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '', $s['remark'])) . '</span>' : '<span class="text-center d-block">-</span>',
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    // -----------------------------
    // Disposal List View Execution
    // UPGRADE: Data dimuatkan via AJAX on-demand (disposalAjax)
    // -----------------------------
    public function disposal()
    {
        $role = (int) session()->get('role');
        return view('forms/disposal_list', ['role' => $role]);
    }

    // -----------------------------
    // AJAX: Server-Side DataTables for Disposal List (7/14/21-day queues)
    // -----------------------------
    public function disposalAjax()
    {
        try {
        $days         = (int)($this->request->getPost('days') ?? 7);
        $durationMap  = [7 => [1], 14 => [2, 4], 21 => [3], 5 => [5]];
        $thresholdMap = [7 => 6, 14 => 13, 21 => 20, 5 => 0]; // min age (days) before appearing in queue
        $colorMap     = [1 => '#0d6efd', 2 => '#ffc107', 3 => '#dc3545', 4 => '#00bcd4', 5 => '#6f42c1'];

        $durationIds = $durationMap[$days]  ?? [1];
        $minAgeDays = $thresholdMap[$days] ?? 6;
        $tubeColor  = $colorMap[$durationIds[0]] ?? '#0d6efd';

        // Session role & unit filtering
        $role            = (int)(session()->get('role') ?? 0);
        $rawSessionUnits = session()->get('unit_id') ?? [];

        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        // DataTables standard parameters
        $draw        = (int)($this->request->getPost('draw') ?? 1);
        $start       = (int)($this->request->getPost('start') ?? 0);
        $length      = (int)($this->request->getPost('length') ?? 10);
        $searchValue = trim($this->request->getPost('search')['value'] ?? '');
        $order       = $this->request->getPost('order') ?? [];

        $db = \Config\Database::connect();
        \App\Libraries\SystemSettingsService::ensureSpecimenIndexes($db);

        // Base query — mirrors original disposal() join pattern
        $baseBuilder = $db->table('specimens s')
            ->join('containers c', 's.container_id = c.container_id')
            ->join('storages st', 'c.storage_id = st.storage_id')
            ->join('units u', 'st.units_code = u.units_code')
            ->where('s.status', self::STATUS_ACTIVE)
            ->whereIn('c.duration_id', $durationIds);

        if ($days === 5) {
            $baseBuilder->where('s.expiry_date IS NOT NULL')
                ->where('s.expiry_date <=', date('Y-m-d H:i:s'));
        } else {
            $baseBuilder->where('s.created_at <=', date('Y-m-d H:i:s', strtotime("-{$minAgeDays} days")));
        }

        // Role-based access control (Role 3 = Admin sees all units)
        if ($role !== 3) {
            if (!empty($sessionUnitIds)) {
                $baseBuilder->whereIn('u.units_id', $sessionUnitIds);
            } else {
                $baseBuilder->where('u.units_id', -1); // Force empty — no unit bound
            }
        }

        // Total records before search filter
        $recordsTotal = (clone $baseBuilder)->countAllResults();

        // Count specimens NOT yet requested (request_to_dispose_at IS NULL) — used by frontend
        // to show/hide the "Request to Dispose" button for this queue
        $unrequestedCount = (clone $baseBuilder)->where('s.request_to_dispose_at', null)->countAllResults();

        // Apply search filter
        if ($searchValue !== '') {
            $baseBuilder->groupStart()
                ->like('s.specimens_code', $searchValue)
                ->orLike('s.slot_no', $searchValue)
                ->orLike('c.container_label', $searchValue)
                ->orLike('st.storage_name', $searchValue)
                ->orLike('u.units_name', $searchValue)
            ->groupEnd();
        }

        // Total records after search filter
        $recordsFiltered = (clone $baseBuilder)->countAllResults();

        // Column map for ordering (column index => SQL expression)
        // Column 7 (Age) uses created_at as proxy — created_at ASC = oldest = most days old
        // DATEDIFF() expression avoided: CI4 QueryBuilder splits on comma inside parentheses → SQL error
        $columnsMap = [
            2 => 's.slot_no',
            3 => 'c.container_label',
            4 => 'st.storage_name',
            5 => 'u.units_name',
            6 => 's.created_at',
            7 => 's.created_at', // proxy for age: ASC = oldest first
            8 => 's.request_to_dispose_at',
        ];

        if (!empty($order) && is_array($order)) {
            foreach ($order as $ord) {
                $colIdx = (int)($ord['column'] ?? 7);
                $colDir = strtoupper($ord['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
                if (isset($columnsMap[$colIdx])) {
                    // Column 7 = Age: invert direction (age DESC = oldest = created_at ASC)
                    $sortDir = ($colIdx === 7) ? ($colDir === 'DESC' ? 'ASC' : 'DESC') : $colDir;
                    $baseBuilder->orderBy($columnsMap[$colIdx], $sortDir);
                }
            }
        } else {
            $baseBuilder->orderBy('s.created_at', 'ASC'); // default: oldest (most days) first
        }


        // Apply pagination
        if ($length > 0) {
            $baseBuilder->limit($length, $start);
        }

        $records = $baseBuilder->select([
            's.specimens_code',
            's.slot_no',
            's.created_at',
            's.request_to_dispose_at',
            's.request_to_dispose_by',
            'c.container_label',
            'st.storage_name',
            'u.units_name',
            'DATEDIFF(NOW(), s.created_at) AS age_days',
        ])->get()->getResultArray();

        // Build DataTables row data with rendered HTML cells
        $data = [];
        $i    = $start + 1;

        foreach ($records as $spec) {
            $specimenCode = trim($spec['specimens_code'] ?? '');
            $ageDays      = (int)($spec['age_days'] ?? 0);
            $isRequested  = !empty($spec['request_to_dispose_at']);

            // Specimen tube SVG
            $svgHtml = '<svg width="120" height="34" viewBox="0 0 120 34" xmlns="http://www.w3.org/2000/svg" class="barcode-tube" style="cursor:pointer" data-specimen="' . esc($specimenCode, 'attr') . '">'
                . '<rect x="4" y="4" rx="14" ry="14" width="108" height="26" fill="#e9ecef" stroke="#adb5bd" stroke-width="1.5"/>'
                . '<rect x="108" y="6" rx="6" ry="6" width="10" height="22" fill="#6c757d"/>'
                . '<rect x="6" y="6" rx="12" ry="12" width="90" height="22" fill="' . $tubeColor . '" opacity="0.85"/>'
                . '<text x="50" y="22" text-anchor="middle" font-size="9" font-weight="700" fill="#fff">' . esc($specimenCode) . '</text>'
                . '</svg>';

            // Request status badge
            if ($isRequested) {
                $statusHtml = '<span class="badge bg-info text-wrap text-start p-2" style="line-height:1.3;">'
                    . 'Requested<br>'
                    . esc(date('d-m-Y h:i A', strtotime($spec['request_to_dispose_at']))) . '<br>'
                    . '<small>by ' . esc($spec['request_to_dispose_by'] ?? 'system') . '</small>'
                    . '</span>';
            } else {
                $statusHtml = '<span class="text-muted small">Not requested</span>';
            }

            // Action column — checkbox or status indicator
            if ($role === 1 && $isRequested) {
                $actionHtml = '<span class="text-muted small">Awaiting approval</span>';
            } elseif ($role === 1 && !$isRequested) {
                // Role 1 can select specimens for request disposal
                $actionHtml = '<input type="checkbox" class="form-check-input dispose-checkbox"'
                    . ' value="' . esc($specimenCode, 'attr') . '"'
                    . ' style="transform:scale(1.3);cursor:pointer;">';
            } elseif (in_array($role, [2, 3], true)) {
                // RBM-144: Role 2 & 3 can Request (unchecked) or Dispose (checked)
                $checked = $isRequested ? ' checked' : '';
                $actionHtml = '<input type="checkbox" class="form-check-input dispose-checkbox"'
                    . ' value="' . esc($specimenCode, 'attr') . '"'
                    . ' style="transform:scale(1.3);cursor:pointer;"' . $checked . '>';
            } else {
                $actionHtml = '<input type="checkbox" class="form-check-input" style="transform:scale(1.1);" disabled>';
            }

            $data[] = [
                $i++,
                $svgHtml,
                esc($spec['slot_no'] ?? '-'),
                esc($spec['container_label'] ?? '-'),
                esc($spec['storage_name'] ?? '-'),
                '<span class="badge bg-light text-dark border">' . esc($spec['units_name'] ?? '-') . '</span>',
                !empty($spec['created_at']) ? esc(date('d-m-Y h:i A', strtotime($spec['created_at']))) : '-',
                '<span class="badge bg-secondary">' . $ageDays . '</span>',
                $statusHtml,
                $actionHtml,
            ];
        }

        return $this->response->setJSON([
                'draw'             => $draw,
                'recordsTotal'     => $recordsTotal,
                'recordsFiltered'  => $recordsFiltered,
                'data'             => $data,
                'unrequestedCount' => $unrequestedCount,
            ]);

        } catch (\Throwable $e) {
            log_message('error', '[disposalAjax] ' . $e->getMessage() . ' | File: ' . $e->getFile() . ':' . $e->getLine());
            return $this->response->setStatusCode(500)->setJSON([
                'draw'            => 1,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => '[DEBUG] ' . $e->getMessage() . ' | ' . basename($e->getFile()) . ':' . $e->getLine(),
            ]);
        }
    }

    // -----------------------------
    // Request Disposal Action (Bulk Execution Sync)
    // -----------------------------
    public function requestDisposeAll()
    {
        $role = (int)(session()->get('role') ?? 0);
        if (!in_array($role, [1, 2, 3], true)) {
            return redirect()->back()->with('error', 'Unauthorized access.');
        }

        $days   = (int) ($this->request->getPost('days') ?? 7);
        $reason = trim($this->request->getPost('reason') ?? '');

        if ($reason === '') {
            return redirect()->back()->with('error', 'Disposal reason is required.');
        }

        $eligibleDays = $days - 1;
        $durationMap  = [7 => [1], 14 => [2, 4], 21 => [3], 5 => [5]];

        $durationIds = $durationMap[$days] ?? null;
        if (!$durationIds) {
            return redirect()->back()->with('error', 'Invalid duration.');
        }

        $db = \Config\Database::connect();
        $fullEmail = session()->get('email') ?? 'system';
        $email = explode('@', $fullEmail)[0];

        // Session role & unit filtering — sekat request disposal kepada unit milik pengguna sahaja
        $role            = (int)(session()->get('role') ?? 0);
        $rawSessionUnits = session()->get('unit_id') ?? [];
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        // Perform standard update on remaining unrequested items
        $updateQuery = $db->table('specimens')
            ->where('status', self::STATUS_ACTIVE)
            ->where('request_to_dispose_at', null);

        if ($days === 5) {
            $updateQuery->where('expiry_date IS NOT NULL')
                ->where('expiry_date <=', date('Y-m-d H:i:s'));
        } else {
            $updateQuery->where('created_at <=', date("Y-m-d H:i:s", strtotime("-{$eligibleDays} days")));
        }

        $updateQuery->whereIn('container_id', function ($sub) use ($durationIds, $role, $sessionUnitIds) {
                $sub->select('c.container_id')
                    ->from('containers c')
                    ->join('storages st', 'c.storage_id = st.storage_id')
                    ->join('units u', 'st.units_code = u.units_code')
                    ->whereIn('c.duration_id', $durationIds);

                // Role 3 (Admin) nampai semua unit; pelainya sekat kepada unit milik akaun
                if ($role !== 3) {
                    if (!empty($sessionUnitIds)) {
                        $sub->whereIn('u.units_id', $sessionUnitIds);
                    } else {
                        $sub->where('u.units_id', -1); // Paksa kosong — tiada unit bound
                    }
                }
            })
            ->update([
                'request_to_dispose_at' => date('Y-m-d H:i:s'),
                'request_to_dispose_by' => $email,
                'remark'                => $reason,
            ]);

        // RBM-141: kiraan sebenar baris yang berubah (bukan andaian)
        $affected = $db->affectedRows();

        if ($affected <= 0) {
            return redirect()->back()->with(
                'error',
                "No new specimens to request in the {$days}-day queue — all of them already have a disposal request."
            );
        }

        AuditTrailService::log(
            'DISPOSAL',
            'REQUEST_DISPOSE',
            "Submitted disposal request for {$affected} specimen(s) in the {$days}-day queue (Reason: {$reason})",
            "queue:{$days}d"
        );

        return redirect()->back()->with(
            'success',
            "Disposal request submitted for {$affected} specimen(s) in the {$days}-day queue. Specimens already requested were skipped."
        );
    }

    /**
     * REQUEST DISPOSAL FOR SELECTED SPECIMENS (Role 1, 2 & 3)
     * Set request_to_dispose_at & by for selected specimen codes only.
     * Does NOT change status to Disposed — only marks request timestamp.
     * RBM-143: Role 1/2/3 dibenarkan. Unit scope ditekarkan — specimen di luar
     * unit sesi pengguna akan dilangkau (tidak akan diminta untuk unit lain).
     */
    public function requestDisposeSelected()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Direct script access validation failed.']);
        }

        $role = (int)(session()->get('role') ?? 0);
        if (!in_array($role, [1, 2, 3], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access. Only Users, Superusers and Admins can request disposal.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        $specimenCodes = $this->request->getPost('specimen_codes');

        if (empty($specimenCodes) || !is_array($specimenCodes)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No specimens were selected for the disposal request.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        // Unit scope — Role 3 nampai semua unit, Role 1/2 terhad kepada unit sesi
        $rawSessionUnits = session()->get('unit_id') ?? [];
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));
        $scopeSql = ($role !== 3 && !empty($sessionUnitIds))
            ? 'EXISTS (SELECT 1 FROM containers c JOIN storages st ON c.storage_id = st.storage_id JOIN units u ON st.units_code = u.units_code WHERE c.container_id = s.container_id AND u.units_id IN (' . implode(',', array_fill(0, count($sessionUnitIds), '?')) . '))'
            : ($role !== 3 ? '1 = 0' : '1 = 1');

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $currentUserId = session()->get('user_email') ?? session()->get('email');
            $currentDateTime = date('Y-m-d H:i:s');
            $reason = 'Request to Dispose Selected via user selection';

            $requestedCodes = [];
            $skippedCodes   = [];
            $outOfScopeCodes = [];

            foreach ($specimenCodes as $code) {
                $builder = $db->table('specimens s')
                    ->where('s.specimens_code', $code)
                    ->where('s.status', 1) // Hanya specimen Active
                    ->where('s.request_to_dispose_at', null); // Belum pernah direquest

                if ($role !== 3 && !empty($sessionUnitIds)) {
                    $builder->join('containers c', 'c.container_id = s.container_id')
                        ->join('storages st', 'st.storage_id = c.storage_id')
                        ->join('units u', 'u.units_code = st.units_code')
                        ->whereIn('u.units_id', $sessionUnitIds);
                } elseif ($role !== 3) {
                    // Role 1/2 tanpa unit di sesi — tidak boleh mengakses apa-apa specimen
                    $outOfScopeCodes[] = $code;
                    continue;
                }

                $builder->update([
                    'request_to_dispose_at' => $currentDateTime,
                    'request_to_dispose_by' => $currentUserId,
                    'remark'                => $reason
                ]);

                // RBM-141: kira baris yang benar-benar berubah
                if ($db->affectedRows() > 0) {
                    $requestedCodes[] = $code;
                } else {
                    $skippedCodes[] = $code;
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database transaction error.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            $db->transCommit();

            $requestedCount = count($requestedCodes);
            $skippedCount   = count($skippedCodes);
            $outOfScopeCount = count($outOfScopeCodes);

            // RBM-141 (E): tiada satu pun baru — jangan dakwa berjaya
            if ($requestedCount === 0) {
                $parts = [];
                if ($skippedCount > 0) {
                    $parts[] = 'all ' . $skippedCount . ' selected specimen(s) already have a disposal request (or are no longer active)';
                }
                if ($outOfScopeCount > 0) {
                    $parts[] = $outOfScopeCount . ' specimen(s) outside your unit scope';
                }
                return $this->response->setJSON([
                    'success'         => false,
                    'message'         => 'No changes were made: ' . implode('; ', $parts) . '.',
                    'requested_count' => 0,
                    'skipped_count'   => $skippedCount,
                    'out_of_scope_count' => $outOfScopeCount,
                    'csrf_token'      => csrf_token(),
                    'csrf_hash'       => csrf_hash()
                ]);
            }

            // RBM-141 (C): audit trail mesti merekod kiraan sebenar
            AuditTrailService::log(
                'DISPOSAL',
                'REQUEST_DISPOSE_SELECTED',
                'Disposal request submitted for ' . $requestedCount . ' specimen(s)'
                    . ($skippedCount > 0 ? ' (' . $skippedCount . ' skipped: already requested/inactive)' : '')
                    . ($outOfScopeCount > 0 ? ' (' . $outOfScopeCount . ' out of unit scope)' : ''),
                implode(',', array_slice($specimenCodes, 0, 5))
            );

            $message = 'Disposal request submitted for ' . $requestedCount . ' specimen(s).';
            if ($skippedCount > 0) {
                $message .= ' ' . $skippedCount . ' specimen(s) were skipped because they already have a disposal request.';
            }
            if ($outOfScopeCount > 0) {
                $message .= ' ' . $outOfScopeCount . ' specimen(s) were skipped because they are outside your unit scope.';
            }

            return $this->response->setJSON([
                'success'         => true,
                'message'         => $message,
                'requested_count' => $requestedCount,
                'skipped_count'   => $skippedCount,
                'out_of_scope_count' => $outOfScopeCount,
                'csrf_token'      => csrf_token(),
                'csrf_hash'       => csrf_hash()
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[requestDisposeSelected] ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }
    }

    /**
     * PROCESS BULK BATCH DISPOSAL DESTRUCTION VIA AJAX POST (SET STATUS = 2)
     * RBM-143: Hanya Role 2 & 3. Setiap specimen mesti sudah mempunyai
     * request_to_dispose_at (telah diminta) dan berada dalam unit scope sesi.
     * Pilihan bercampur (ada yang belum diminta / luar unit) ditolak SELURUHAN.
     */
    public function disposeSelectedAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Direct script access validation failed.']);
        }

        $role = (int)(session()->get('role') ?? 0);
        if (!in_array($role, [2, 3], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access. Only Superusers and Admins can dispose selected specimens.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        $specimenCodes = $this->request->getPost('specimen_codes');

        if (empty($specimenCodes) || !is_array($specimenCodes)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No valid specimen data packages identified for destructive write operations.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        // Unit scope — Role 3 nampai semua unit, Role 2 terhad kepada unit sesi
        $rawSessionUnits = session()->get('unit_id') ?? [];
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // 🌟 AMBIL DATA SESI AKTIF (Siapa yang sedang tekan butang pelupusan)
            $currentUserId = session()->get('user_email') ?? session()->get('email');
            $currentDateTime = date('Y-m-d H:i:s');

            // 1. Semak semua specimen ada & aktif & sudah diminta & dalam unit scope
            $eligibleCodes  = [];
            $ineligibleReasons = [];

            foreach ($specimenCodes as $code) {
                $builder = $db->table('specimens s')
                    ->select('s.specimens_code, s.request_to_dispose_at')
                    ->where('s.specimens_code', $code)
                    ->where('s.status', 1);

                if ($role !== 3) {
                    if (empty($sessionUnitIds)) {
                        $ineligibleReasons[$code] = 'no unit scope in session';
                        continue;
                    }
                    $builder->join('containers c', 'c.container_id = s.container_id')
                        ->join('storages st', 'st.storage_id = c.storage_id')
                        ->join('units u', 'u.units_code = st.units_code')
                        ->whereIn('u.units_id', $sessionUnitIds);
                }

                $row = $builder->get()->getRowArray();
                if (!$row) {
                    $ineligibleReasons[$code] = 'not found / not active / outside unit scope';
                    continue;
                }
                if (empty($row['request_to_dispose_at'])) {
                    $ineligibleReasons[$code] = 'not yet requested for disposal';
                    continue;
                }

                $eligibleCodes[] = $code;
            }

            // RBM-143 D1: pilihan bercampur ditolak seluruhnya — tidak ada pemrosesan separuh jalan
            if (!empty($ineligibleReasons)) {
                $db->transRollback();
                $firstCode = array_key_first($ineligibleReasons);
                $firstReason = reset($ineligibleReasons);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Rejected: ' . count($ineligibleReasons) . ' of ' . count($specimenCodes)
                        . ' selected specimen(s) cannot be disposed (' . $firstCode . ': ' . $firstReason . '). '
                        . 'Request disposal first, or untick ineligible specimen(s).',
                    'rejected_count' => count($ineligibleReasons),
                    'eligible_count' => count($eligibleCodes),
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            // 2. Semua layak — proceed with destructive disposal
            foreach ($eligibleCodes as $code) {
                $db->table('specimens')
                    ->where('specimens_code', $code)
                    ->where('status', 1)
                    ->update([
                        'status'      => 2,                // Status 2 = Disposed
                        'disposed_at' => $currentDateTime,
                        'disposed_by' => $currentUserId,
                        'remark'      => 'Aged Sample',
                    ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database layer transactional lock error encountered.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            $db->transCommit();

            AuditTrailService::log(
                'DISPOSAL',
                'DISPOSE_SELECTED',
                'Disposed ' . count($eligibleCodes) . ' selected specimen(s)',
                implode(',', array_slice($eligibleCodes, 0, 5))
            );

            return $this->response->setJSON([
                'success'    => true,
                'message'    => 'Successfully disposed ' . count($eligibleCodes) . ' selected specimen(s).',
                'disposed_count' => count($eligibleCodes),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'A critical backend exception system error occurred.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }
    }

    /**
     * PROCESS BULK BATCH DISPOSAL OF ENTIRE QUEUE VIA AJAX POST (SET STATUS = 2)
     * For Role 2 (SuperUser) and Role 3 (Admin).
     * Disposes ALL eligible active specimens in this retention queue matching the user's unit scope across all pages.
     */
    public function disposeAllQueueAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Direct script access validation failed.']);
        }

        $role = (int)(session()->get('role') ?? 0);
        if (!in_array($role, [2, 3], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access. Only Superusers and Admins can perform bulk queue disposal.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        $days = (int)($this->request->getPost('days') ?? 0);
        $durationMap  = [7 => [1], 14 => [2, 4], 21 => [3], 5 => [5]];
        $thresholdMap = [7 => 6, 14 => 13, 21 => 20, 5 => 0];

        $durationIds = $durationMap[$days] ?? null;
        $minAgeDays  = $thresholdMap[$days] ?? null;

        if (!$durationIds || $minAgeDays === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid queue duration parameter.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }

        // Session role & unit filtering
        $rawSessionUnits = session()->get('unit_id') ?? [];
        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $currentUserId = session()->get('user_email') ?? session()->get('email') ?? 'system';
            $currentDateTime = date('Y-m-d H:i:s');
            $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$minAgeDays} days"));

            // 1. Identify container IDs belonging to the allowed unit scope and duration
            $containersBuilder = $db->table('containers c')
                ->select('c.container_id')
                ->join('storages st', 'c.storage_id = st.storage_id')
                ->join('units u', 'st.units_code = u.units_code')
                ->whereIn('c.duration_id', $durationIds);

            if ($role !== 3) {
                if (!empty($sessionUnitIds)) {
                    $containersBuilder->whereIn('u.units_id', $sessionUnitIds);
                } else {
                    $containersBuilder->where('u.units_id', -1);
                }
            }

            $allowedContainers = $containersBuilder->get()->getResultArray();
            $containerIds = array_column($allowedContainers, 'container_id');

            if (empty($containerIds)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No matching containers found for this queue within your unit scope.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            // 2. Query eligible active specimens in this queue
            $eligibleBuilder = $db->table('specimens')
                ->select('specimens_id, specimens_code, request_to_dispose_at')
                ->where('status', self::STATUS_ACTIVE)
                ->whereIn('container_id', $containerIds);

            if ($days === 5) {
                $eligibleBuilder->where('expiry_date IS NOT NULL')
                    ->where('expiry_date <=', $currentDateTime);
            } else {
                $eligibleBuilder->where('created_at <=', $cutoffDate);
            }

            $eligibleSpecimens = $eligibleBuilder->get()->getResultArray();

            $totalEligible = count($eligibleSpecimens);

            if ($totalEligible === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No eligible active specimens found in this queue for disposal.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            // RBM-147: Hanya specimen yang sudah dimitra akan dilupus; yang belum dimitra dilawak
            $requestedSpecimens = array_filter($eligibleSpecimens, function ($s) {
                return !empty($s['request_to_dispose_at']);
            });
            $unrequestedSpecimens = array_filter($eligibleSpecimens, function ($s) {
                return empty($s['request_to_dispose_at']);
            });

            $requestedCount = count($requestedSpecimens);
            $skippedCount   = count($unrequestedSpecimens);

            if ($requestedCount === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No specimens to dispose in this queue — all ' . $totalEligible
                        . ' specimen(s) have not been requested yet. Request disposal first.',
                    'requested_count' => 0,
                    'skipped_count'   => $skippedCount,
                    'csrf_token'      => csrf_token(),
                    'csrf_hash'       => csrf_hash()
                ]);
            }

            $specimenIds = array_column($requestedSpecimens, 'specimens_id');

            // 3. Batch update status to 2 (Disposed), fill disposed_at & disposed_by
            $chunkSize = 500;
            foreach (array_chunk($specimenIds, $chunkSize) as $chunk) {
                // Update status to 2 (Disposed)
                $db->table('specimens')
                    ->whereIn('specimens_id', $chunk)
                    ->update([
                        'status'      => 2,
                        'disposed_at' => $currentDateTime,
                        'disposed_by' => $currentUserId,
                    ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database layer transactional lock error encountered during bulk queue disposal.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash()
                ]);
            }

            $db->transCommit();

            AuditTrailService::log(
                'DISPOSAL',
                'DISPOSE_QUEUE',
                "Disposed {$requestedCount} of {$totalEligible} specimen(s) in {$days}-day queue ({$skippedCount} skipped: not yet requested)",
                "queue:{$days}d"
            );

            return $this->response->setJSON([
                'success'    => true,
                'message'    => "Successfully disposed {$requestedCount} specimen(s) in this {$days}-day queue. {$skippedCount} specimen(s) skipped: not yet requested for disposal.",
                'disposed_count' => $requestedCount,
                'skipped_count'  => $skippedCount,
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'A critical backend exception system error occurred: ' . $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash()
            ]);
        }
    }

    // -----------------------------
    // Dashboard Status Metrics Lookup
    // -----------------------------
    public function getReadyToDispose()
    {
        // ============================================================
        // ROLE-BASED UNIT FILTERING
        // ============================================================
        $role = (int) session()->get('role');
        $rawSessionUnits = session()->get('unit_id') ?? [];

        if (is_string($rawSessionUnits)) {
            $sessionUnitIds = explode(',', $rawSessionUnits);
        } elseif (is_numeric($rawSessionUnits)) {
            $sessionUnitIds = [(int)$rawSessionUnits];
        } else {
            $sessionUnitIds = (array)$rawSessionUnits;
        }
        $sessionUnitIds = array_map('intval', array_map('trim', $sessionUnitIds));

        $db = \Config\Database::connect();
        $builder = $db->table('specimens s')
            ->select('s.specimens_code, u.units_name as unit_name, u.units_id, st.storage_name, s.created_by, s.created_at, s.expiry_date, c.duration_id')
            ->join('containers c', 's.container_id = c.container_id')
            ->join('storages st', 'c.storage_id = st.storage_id')
            ->join('units u', 'st.units_code = u.units_code')
            ->where('s.status', self::STATUS_ACTIVE);

        // Tapis mengikut unit jika Role 2 (Superuser), Role 3 (Admin) nampak semua
        if ($role !== 3) {
            if (!empty($sessionUnitIds)) {
                $builder->whereIn('u.units_id', $sessionUnitIds);
            } else {
                $builder->where('u.units_id', 0); // Sekat semua jika tiada unit
            }
        }

        $specimens = $builder->orderBy('s.created_at', 'DESC')->get()->getResultArray();

        $thresholds = [1 => 6, 4 => 13, 2 => 13, 3 => 20];
        $readyToDispose = [];
        $today = new \DateTime();

        foreach ($specimens as $s) {
            if (!empty($s['created_at'])) {
                $created = new \DateTime($s['created_at']);
                $ageDays = $today->diff($created)->days;
                $durationId = (int) $s['duration_id'];

                $isCustomDue = ($durationId === 5 && !empty($s['expiry_date']) && strtotime($s['expiry_date']) <= time());
                $isStandardDue = (isset($thresholds[$durationId]) && $ageDays >= $thresholds[$durationId]);

                if ($isCustomDue || $isStandardDue) {
                    $s['age_days'] = $ageDays;
                    $readyToDispose[$durationId][] = $s;
                }
            }
        }

        return $this->response->setJSON($readyToDispose);
    }
}
