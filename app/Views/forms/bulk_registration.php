<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<?php
// ============================================
// Session Normalization & Type Safety Handler
// ============================================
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
?>

<link rel="stylesheet" href="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.css') ?>">

<style>
    .card-header-tabs .nav-link {
        color: #495057;
        font-weight: 600;
        border-top-left-radius: 0.4rem;
        border-top-right-radius: 0.4rem;
        padding: 0.65rem 1.25rem;
        transition: all 0.2s ease-in-out;
    }
    .card-header-tabs .nav-link.active {
        color: #0d6efd !important;
        background-color: #fff;
        border-color: #dee2e6 #dee2e6 #fff;
        border-bottom: 2px solid #fff;
    }
    .card-header-tabs .nav-link:hover:not(.active) {
        color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.05);
        border-color: #e9ecef #e9ecef #dee2e6;
    }

    .slot-box {
        min-height: 40px !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        background-color: #ffffff;
        border: 1px solid #dee2e6;
        transition: all 0.15s ease-in-out;
    }

    .slot-occupied {
        background-color: #6c757d !important;
        color: #ffffff !important;
        cursor: not-allowed;
    }

    .slot-occupied label {
        color: #ffffff !important;
    }

    /* Highlight class for bulk auto-population tracking targets */
    .slot-bulk-targeted {
        background-color: #28a745 !important;
        color: #ffffff !important;
        border-color: #1e7e34 !important;
    }

    .slot-bulk-targeted label {
        color: #ffffff !important;
    }

    /* Pastikan kandungan pop-up SweetAlert2 (.swal2-html-container) sentiasa aktif & dipaparkan secara kemas */
    .swal2-html-container {
        display: block !important;
        text-align: left !important;
        margin-top: 0.5rem !important;
    }
</style>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Bulk Specimen Registration</h1>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Bulk Entry +</li>
                    </ol>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowBulkGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

            <?php if (empty($sessionUnitIds) && $userRole !== 3): ?>
                <div class="alert alert-warning border-0 shadow-sm p-3 mb-3">
                    <strong>⚠️ Data Access Configuration Alert:</strong><br>
                    Your user profile does not have any assigned Laboratory Units. Please contact an Administrator to bind your account to specific unit workspaces.
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
            <?php endif; ?>

            <!-- ======================================================== -->
            <!-- SINGLE OUTER CARD WITH HEADER TABS (STYLE SEPERTI /role) -->
            <!-- ======================================================== -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
                    <ul class="nav nav-tabs card-header-tabs" id="bulkSpecimenTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="tab-register-btn" data-bs-toggle="tab" data-bs-target="#tab-register-pane" type="button" role="tab" aria-controls="tab-register-pane" aria-selected="true">
                                <i class="fa-solid fa-vials text-primary me-2"></i>Registration Form
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-history-btn" data-bs-toggle="tab" data-bs-target="#tab-history-pane" type="button" role="tab" aria-controls="tab-history-pane" aria-selected="false">
                                <i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>Workspace Registry History (Last 48 Hours)
                                <?php if (!empty($recentHistory)): ?>
                                    <span class="badge bg-secondary rounded-pill ms-1"><?= count($recentHistory) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border rounded-pill ms-1">0</span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="bulkSpecimenTabsContent">

                        <!-- ========================================== -->
                        <!-- TAB 1: BULK SPECIMEN REGISTRATION FORM     -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade show active" id="tab-register-pane" role="tabpanel" aria-labelledby="tab-register-btn">
                            <form method="post" action="<?= base_url('specimen/saveBulk') ?>" id="specimenForm">
                                <?= csrf_field() ?>

                                <!-- Storage Date Selection (CR-06: Backdated Entry) -->
                                <div class="mb-3 p-3 bg-light rounded border">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <label class="form-label small fw-bold mb-0 text-dark">
                                            <i class="fa-regular fa-calendar-days text-primary me-1"></i> Storage Date Selection
                                        </label>
                                        <span id="storageDateBadge" class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="fa-solid fa-calendar-check me-1"></i> Today Batch (<?= date('l, d M Y') ?>)
                                        </span>
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-auto">
                                            <div class="btn-group" role="group" aria-label="Quick Date Selection">
                                                <button type="button" class="btn btn-primary date-quick-btn active" id="btnDateToday" data-date="<?= date('Y-m-d') ?>">
                                                    <i class="fa-solid fa-clock me-1"></i> Today
                                                </button>
                                                <button type="button" class="btn btn-outline-primary date-quick-btn" id="btnDateYesterday" data-date="<?= date('Y-m-d', strtotime('-1 day')) ?>">
                                                    <i class="fa-solid fa-backward-step me-1"></i> Yesterday
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white"><i class="fa-regular fa-calendar text-muted"></i></span>
                                                <input type="date" 
                                                       class="form-control fw-medium" 
                                                       id="storage_date" 
                                                       name="storage_date" 
                                                       value="<?= date('Y-m-d') ?>" 
                                                       min="<?= date('Y-m-d', strtotime('-7 days')) ?>" 
                                                       max="<?= date('Y-m-d') ?>"
                                                       style="max-width: 190px;">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-auto">
                                            <small class="text-muted" style="font-size: 0.8rem;">
                                                <i class="fa-solid fa-circle-info text-info me-1"></i> Backdating permitted up to 7 days prior.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Unit Workspace Selection</label>
                                    <div id="unitButtons" class="btn-group d-flex flex-wrap" role="group">
                                        <?php foreach ($units as $unit): ?>
                                            <?php
                                            $unitId = (int)$unit['units_id'];

                                            if ($userRole !== 3 && !in_array($unitId, $sessionUnitIds, true)) {
                                                continue;
                                            }

                                            $statusClass = $unit['status'] != 1 ? 'inactive-btn' : '';
                                            $badge = '';
                                            if ($unit['status'] == 2) $badge = '<span class="badge bg-danger ms-1">Inactive</span>';
                                            if ($unit['status'] == 3) $badge = '<span class="badge bg-warning ms-1">Maintenance</span>';
                                            ?>
                                            <button type="button"
                                                class="btn btn-outline-primary m-1 unit-btn <?= $statusClass ?>"
                                                data-id="<?= $unit['units_id'] ?>"
                                                data-code="<?= esc($unit['units_code']) ?>"
                                                data-status="<?= $unit['status'] ?>"
                                                data-name="<?= esc($unit['units_name']) ?>"
                                                data-remark="<?= esc($unit['remark'] ?? 'No remarks registered') ?>">
                                                <?= esc($unit['units_name']) ?> <?= $badge ?>
                                            </button>
                                        <?php endforeach ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Storage Equipment</label>
                                    <div id="storageButtons" class="btn-group d-flex flex-wrap" role="group"></div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Container Box Number</label>
                                    <div id="containerNumberButtons" class="btn-group d-flex flex-wrap" role="group"></div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Container Label (<span id="containerDateBatchLabel" class="text-primary">Today Valid Batch</span>)</label>
                                    <div id="containerButtons" class="btn-group d-flex flex-wrap" role="group"></div>
                                </div>

                                <!-- CR-05: Custom Days Retention Expiry Date Picker (Shown only for duration_id = 5) -->
                                <div class="mb-3 p-3 rounded border border-primary bg-light d-none" id="customExpirySection">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <label class="form-label small fw-bold mb-0 text-dark">
                                            <i class="fa-solid fa-calendar-plus text-primary me-1"></i> Custom Retention — Target Disposal Date
                                        </label>
                                        <span id="customDaysCountBadge" class="badge bg-primary text-white px-2 py-1">Select expiry date</span>
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-auto">
                                            <input type="date" class="form-control form-control-sm fw-medium" id="custom_expiry_date" name="expiry_date" min="<?= date('Y-m-d') ?>" style="max-width: 180px;">
                                        </div>
                                        <div class="col-auto">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-primary custom-days-preset" data-days="7">+7D</button>
                                                <button type="button" class="btn btn-outline-primary custom-days-preset" data-days="14">+14D</button>
                                                <button type="button" class="btn btn-outline-primary custom-days-preset" data-days="30">+30D</button>
                                                <button type="button" class="btn btn-outline-primary custom-days-preset" data-days="60">+60D</button>
                                                <button type="button" class="btn btn-outline-primary custom-days-preset" data-days="90">+90D</button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-auto">
                                            <small class="text-muted" style="font-size: 0.8rem;">
                                                <i class="fa-solid fa-circle-info text-primary me-1"></i> Samples will enter the <b>Custom Queue</b> on this date.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" name="unit_id" id="unit_id_hidden">
                                <input type="hidden" name="container_id" id="container_id_hidden">

                                <div class="mb-1 small text-danger fw-bold" id="slotCounter"></div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Specimen Matrix Slot Placement Grid (Auto-Populating)</label>
                                    <div class="mb-2 d-flex flex-wrap align-items-center gap-3">
                                        <div class="d-flex align-items-center gap-1">
                                            <div style="width:16px; height:16px; background-color:#6c757d; border-radius: 2px;"></div>
                                            <small class="ms-1 text-dark fw-medium">Occupied</small>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <div style="width:16px; height:16px; background-color:#28a745; border-radius: 2px;"></div>
                                            <small class="ms-1 text-dark fw-medium">Targeted for Bulk Input</small>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <div style="width:16px; height:16px; background-color:#ffffff; border:1px solid #ced4da; border-radius: 2px;"></div>
                                            <small class="ms-1 text-dark fw-medium">Available</small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnViewRegistered" disabled title="Select a container first">
                                            <i class="fa-solid fa-eye me-1"></i>View Registered
                                        </button>
                                    </div>

                                    <div id="specimenRadios" class="d-grid border rounded p-2 bg-light"
                                        style="grid-template-columns: repeat(10, 1fr); gap: 4px; max-height: 260px; overflow-y: auto;">
                                        <div class="text-muted small p-1 text-center w-100 py-4" id="fallbackRadioPlaceholder">
                                            <i class="fa-solid fa-box-open me-1"></i> Selection sequence context waiting. Please tap a container above.
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Scan / Input Multiple Specimen Codes (One code per line)</label>
                                    <textarea name="specimens_codes" id="specimens_codes" class="form-control" rows="6"
                                        placeholder="Scan barcodes or paste sample codes here...&#10;Example:&#10;SPEC-001&#10;SPEC-002" required disabled></textarea>
                                    <div class="form-text text-muted" id="bulkCountLabel">0 valid samples identified in entry stream pool.</div>
                                </div>

                                <button type="button" class="btn btn-success px-4 shadow-sm" id="submitBtn">
                                    <i class="fa-solid fa-circle-check me-1"></i> Register Specimen Batch Units
                                </button>
                            </form>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 2: WORKSPACE REGISTRY HISTORY TABLE    -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-history-pane" role="tabpanel" aria-labelledby="tab-history-btn">
                            <div class="table-responsive">
                                <table id="historyLogTable" class="table table-striped table-bordered align-middle w-100">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            <th>Specimen Code</th>
                                            <th>Laboratory Unit</th>
                                            <th>Placement Location (Storage - Box - Slot)</th>
                                            <th>Registered By</th>
                                            <th>Timestamp</th>
                                            <th>Status</th>
                                            <th style="width: 90px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $count = 1;
                                        if (!empty($recentHistory) && is_array($recentHistory)):
                                            foreach ($recentHistory as $log):
                                        ?>
                                                <tr class="text-center">
                                                    <td class="text-muted"><?= $count++ ?></td>
                                                    <td class="fw-bold text-primary"><?= esc($log['specimens_code']) ?></td>
                                                    <td><span class="badge bg-light text-dark border py-1 px-2"><?= esc($log['units_name']) ?></span></td>
                                                    <td class="text-start py-2">
                                                        <div style="font-size: 11px;" class="text-muted">
                                                            <i class="fa-solid fa-database me-1"></i><?= esc($log['storage_name']) ?>
                                                        </div>
                                                        <span class="fw-semibold"><?= esc($log['container_label']) ?></span>
                                                        <span class="badge bg-secondary p-1" style="font-size: 10px;">Slot <?= esc($log['slot_no']) ?></span>
                                                    </td>
                                                    <td class="text-muted fw-medium"><?= esc(explode('@', $log['created_by'])[0]) ?></td>
                                                    <td class="text-nowrap text-muted" style="font-size: 11px;">
                                                        <i class="fa-regular fa-clock me-1"></i><?= date('d-m-Y h:i A', strtotime($log['created_at'])) ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusVal = (int)$log['status'];
                                                        $statusBadge = match ($statusVal) {
                                                            0 => '<span class="badge bg-secondary">Cancelled</span>',
                                                            1 => '<span class="badge bg-success">Active</span>',
                                                            2 => '<span class="badge bg-warning text-dark">Disposed</span>',
                                                            default => '<span class="badge bg-light text-dark border">Unknown</span>'
                                                        };
                                                        echo $statusBadge;
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if ((int)$log['status'] !== 0): ?>
                                                            <button type="button"
                                                                class="btn btn-sm btn-outline-danger cancel-reg-btn py-1 px-2"
                                                                data-code="<?= esc($log['specimens_code']) ?>">
                                                                <i class="fa-solid fa-trash-can me-1"></i>Cancel
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="text-muted small">Not Available</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                        <?php
                                            endforeach;
                                        endif;
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- RBM-187: Registered List modal (Selected Container, Active specimens only) -->
<div class="modal fade" id="registeredListModal" tabindex="-1" aria-labelledby="registeredListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="registeredListModalLabel">Registered List</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="registeredListLoading" class="text-center text-muted py-3">
                    <i class="fa-solid fa-circle-notch fa-spin me-1"></i> Loading registered specimens...
                </div>
                <div id="registeredListError" class="alert alert-danger d-none mb-0" role="alert"></div>
                <div id="registeredListEmpty" class="alert alert-info d-none mb-0" role="status">No registered specimens in this container.</div>
                <div id="registeredListTableWrap" class="table-responsive d-none">
                    <table class="table table-sm table-striped table-bordered align-middle mb-0" id="registeredListTable">
                        <thead class="table-light">
                            <tr>
                                <th>Specimen ID</th>
                                <th class="text-center" style="width: 120px;">Slot No</th>
                            </tr>
                        </thead>
                        <tbody id="registeredListTableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('js/vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>

<script>
    let selectedUnitId = null;
    let selectedStorageId = null;
    let selectedContainerNumber = null;
    let selectedContainerId = null;
    let selectedContainerDurationId = 0;
    let availableSlotsList = [];
    let recentDataTableInstance = null;
    let registeredListModalInstance = null;
    let registeredListRequest = null;

    // CR-06: Storage Date Controls & Defaults
    const todayDateStr = '<?= date('Y-m-d') ?>';
    const yesterdayDateStr = '<?= date('Y-m-d', strtotime('-1 day')) ?>';
    const minStorageDateStr = '<?= date('Y-m-d', strtotime('-7 days')) ?>';
    let currentStorageDate = todayDateStr;

    function updateStorageDateUI(targetDate) {
        if (!targetDate) targetDate = todayDateStr;

        // Bounds enforcement (7 days backdated maximum, no future dates)
        if (targetDate > todayDateStr) {
            Swal.fire({
                icon: 'warning',
                title: 'Invalid Date',
                text: 'Future storage dates are not permitted.'
            });
            targetDate = todayDateStr;
        } else if (targetDate < minStorageDateStr) {
            Swal.fire({
                icon: 'warning',
                title: 'Limit Exceeded',
                text: 'Backdating is restricted to a maximum of 7 days prior.'
            });
            targetDate = minStorageDateStr;
        }

        currentStorageDate = targetDate;
        $('#storage_date').val(targetDate);

        // Update button states
        $('.date-quick-btn').removeClass('active btn-primary').addClass('btn-outline-primary');
        if (targetDate === todayDateStr) {
            $('#btnDateToday').addClass('active btn-primary').removeClass('btn-outline-primary');
        } else if (targetDate === yesterdayDateStr) {
            $('#btnDateYesterday').addClass('active btn-primary').removeClass('btn-outline-primary');
        }

        // Format date and weekday
        const parts = targetDate.split('-');
        const dateObj = new Date(parts[0], parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const dayName = dayNames[dateObj.getDay()];
        const formattedDisplay = dayName + ', ' + String(dateObj.getDate()).padStart(2, '0') + ' ' + monthNames[dateObj.getMonth()] + ' ' + dateObj.getFullYear();

        if (targetDate === todayDateStr) {
            $('#storageDateBadge')
                .removeClass('bg-warning-subtle text-dark border-warning')
                .addClass('bg-success-subtle text-success border-success-subtle')
                .html(`<i class="fa-solid fa-calendar-check me-1"></i> Today Batch (${formattedDisplay})`);
            $('#containerDateBatchLabel').text('Today Valid Batch');
        } else {
            const relText = (targetDate === yesterdayDateStr) ? 'Yesterday' : dayName;
            $('#storageDateBadge')
                .removeClass('bg-success-subtle text-success border-success-subtle')
                .addClass('bg-warning-subtle text-dark border-warning')
                .html(`<i class="fa-solid fa-clock-rotate-left me-1"></i> Backdated: ${relText} (${formattedDisplay})`);
            $('#containerDateBatchLabel').text('Valid for ' + dayName + ' Batch');

            // Makluman visual toast SweetAlert2 apabila tarikh backdated dipilih
            Swal.fire({
                icon: 'info',
                title: `Backdated Schedule: ${relText}`,
                html: `<small>Selected date: <b>${formattedDisplay}</b>.<br>System will load container box schedule for <b>${dayName}</b>.</small>`,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }

        // Reload containers if storage equipment is currently selected
        if (selectedStorageId) {
            reloadContainersForSelectedStorage();
        }
    }

    // RBM-192: Kedua-dua fungsi ini mesti berada dalam skop global kerana turut dipanggil oleh
    // reloadContainersForSelectedStorage() (tukar tarikh simpanan) di luar $(document).ready.
    function resetGridMatrix() {
        $('#specimenRadios').html('<div class="text-muted small p-1 text-center w-100 py-4"><i class="fa-solid fa-box-open me-1"></i> Waiting for container choice...</div>');
        $('#slotCounter').html('');
        $('#container_id_hidden').val('');
        selectedContainerDurationId = 0;
        $('#customExpirySection').addClass('d-none');
        $('#custom_expiry_date').val('');
        availableSlotsList = [];
        updateViewRegisteredButton();
    }

    function updateViewRegisteredButton() {
        const $btn = $('#btnViewRegistered');
        if (!$btn.length) return;
        const hasContainer = !!selectedContainerId;
        $btn.prop('disabled', !hasContainer)
            .attr('title', hasContainer ? 'View registered specimens in the selected container' : 'Select a container first');
    }

    function reloadContainersForSelectedStorage() {
        selectedContainerNumber = selectedContainerId = null;
        $('#containerNumberButtons, #containerButtons').html('');
        $('#specimens_codes').val('').prop('disabled', true);
        resetGridMatrix();

        $.get('<?= base_url('specimen/containers/numbers') ?>/' + selectedStorageId, { storage_date: currentStorageDate }, function(data) {
            if (!data || data.length === 0) {
                $('#containerNumberButtons').html('<small class="text-danger p-1">No containers configured for this date schedule.</small>');
                return;
            }
            data.forEach(row => {
                $('#containerNumberButtons').append(`<button type="button" class="btn btn-outline-primary m-1 container-number-btn" data-number="${row.container_number}">Box ${row.container_number}</button>`);
            });
        });
    }

    // SEKURITI PENINGKATAN: Memegang data token CSRF aktif secara global dalam memori Javascript
    let activeCsrfTokenName = '<?= csrf_token() ?>';
    let activeCsrfHashValue = '<?= csrf_hash() ?>';

    function processBulkAutoPopulationMapping() {
        const text = $('#specimens_codes').val();
        const lines = text.split('\n').map(line => line.trim());
        const codes = lines.filter(line => line.length > 0);
        const codeCount = codes.length;

        $('#bulkCountLabel').removeClass('text-danger').addClass('text-muted');
        $('#bulkCountLabel').html(`<strong class="text-primary">${codeCount}</strong> valid samples identified in entry stream pool.`);
        $('.slot-box').removeClass('slot-bulk-targeted');
        $('#specimens_codes').removeClass('is-invalid');

        if (codeCount === 0 || availableSlotsList.length === 0) {
            $('#submitBtn').prop('disabled', true).attr('title', 'Add specimen codes and select a container with free slots');
            return;
        }

        const seenCodes = new Set();
        const duplicateCodes = new Set();

        codes.forEach(code => {
            const lowerCode = code.toLowerCase();
            if (seenCodes.has(lowerCode)) {
                duplicateCodes.add(code);
            } else {
                seenCodes.add(lowerCode);
            }
        });

        if (duplicateCodes.size > 0) {
            const duplicateList = Array.from(duplicateCodes).join(', ');
            $('#specimens_codes').addClass('is-invalid');
            $('#bulkCountLabel').removeClass('text-muted').addClass('text-danger fw-bold');
            $('#bulkCountLabel').html(`
                <i class="fa-solid fa-triangle-exclamation"></i> Duplicate entries detected in your text area!<br>
                Please remove the repeated scans for: <span class="badge bg-danger">${escapeHtml(duplicateList)}</span>
            `);
            $('#submitBtn').prop('disabled', true).attr('title', 'Remove duplicate scans before registering');
            return;
        }

        $('#submitBtn').prop('disabled', false).removeAttr('title');

        const targetCount = Math.min(codeCount, availableSlotsList.length);
        for (let i = 0; i < targetCount; i++) {
            const slotNo = availableSlotsList[i];
            $(`#slot_wrapper_${slotNo}`).addClass('slot-bulk-targeted');
        }

        if (codeCount > availableSlotsList.length) {
            $('#bulkCountLabel').removeClass('text-muted').addClass('text-danger fw-bold');
            $('#bulkCountLabel').append(`<br><i class="fa-solid fa-circle-exclamation"></i> Warning: Entry exceeds container free capacity bounds by ${codeCount - availableSlotsList.length} slots!`);
        }
    }

    function escapeHtml(string) {
        return String(string).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    $(document).ready(function() {
        recentDataTableInstance = $('#historyLogTable').DataTable({
            responsive: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [
                [0, 'asc']
            ],
            columnDefs: [
                {
                    targets: [0, 1, 2, 4, 5, 6, 7],
                    className: 'text-center align-middle'
                },
                {
                    targets: 3,
                    className: 'text-start align-middle'
                },
                {
                    orderable: false,
                    targets: [7]
                }
            ],
            language: {
                emptyTable: "<i class='fa-solid fa-folder-open me-1'></i> No bulk batches registered across the system within the last 48 hours."
            }
        });

        // Tab switching: adjust DataTable columns and persist active tab in sessionStorage
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            sessionStorage.setItem('active_bulk_tab', $(e.target).attr('data-bs-target'));
            const visibleTables = $.fn.dataTable.tables({ visible: true, api: true });
            if (visibleTables) {
                visibleTables.columns.adjust();
                if (visibleTables.responsive && typeof visibleTables.responsive.recalc === 'function') {
                    visibleTables.responsive.recalc();
                }
            }
        });

        // Restore active tab from sessionStorage on page load if present
        const savedBulkTab = sessionStorage.getItem('active_bulk_tab');
        if (savedBulkTab && $(`button[data-bs-target="${savedBulkTab}"]`).length) {
            $(`button[data-bs-target="${savedBulkTab}"]`).tab('show');
        }

        // =========================================================================
        // SEKURITI MAKSIMUM: PIPELINE AJAK POST DENGAN REGENERASI CSRF DIKEMASKINI LIVE
        // =========================================================================
        $(document).on('click', '.cancel-reg-btn', function() {
            const targetBtn = $(this);
            const code = targetBtn.data('code');
            const row = targetBtn.closest('tr');

            Swal.fire({
                title: 'Revoke Registration Log?',
                html: `
                    <div class="text-start small text-dark">
                        Target Code: <b class="text-danger">${code}</b><br><br>
                        <label class="form-label fw-bold">Revocation Reason Statement (Required)</label>
                        <textarea id="undoReason" class="form-control mt-1" rows="3" placeholder="Enter justification logic..."></textarea>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Revoke Code Log',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc3545',
                preConfirm: () => {
                    const reason = document.getElementById('undoReason').value.trim();
                    if (reason.length < 5) {
                        Swal.showValidationMessage('Justification logs must be at least 5 alphanumeric characters');
                        return false;
                    }
                    return reason;
                }
            }).then((result) => {
                if (result.isConfirmed) {

                    // Membina payload POST dan menyuntik token CSRF yang terkini daripada memori global
                    let ajaxPayload = {
                        code: code,
                        reason: result.value
                    };
                    ajaxPayload[activeCsrfTokenName] = activeCsrfHashValue;

                    $.ajax({
                        url: "<?= base_url('specimen/cancel') ?>",
                        method: "POST",
                        dataType: "json",
                        data: ajaxPayload,
                        success: function(res) {
                            // SEKURITI TINGGI: Kemaskini token sekuriti baharu jika dihantar oleh backend pelayan
                            if (res.csrf_token) activeCsrfTokenName = res.csrf_token;
                            if (res.csrf_hash) activeCsrfHashValue = res.csrf_hash;

                            // Kemaskini juga pada elemen borang utama pendaftaran pukal
                            $('input[name="' + activeCsrfTokenName + '"]').val(activeCsrfHashValue);

                            if (res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Revoked',
                                    text: res.message,
                                    timer: 1200,
                                    showConfirmButton: false
                                });

                                row.css('background-color', 'rgba(220,53,69,0.15)');
                                setTimeout(() => {
                                    if (recentDataTableInstance) {
                                        recentDataTableInstance.row(row).remove().draw(false);
                                    } else {
                                        row.remove();
                                    }
                                }, 350);
                            } else {
                                Swal.fire('Execution Refused', res.message, 'error');
                            }
                        },
                        error: function(xhr) {
                            // JIKA SEKATAN BERLAKU (Contoh: Token Tamat Tempoh / Expired): 
                            // Cuba tangkap token segar dari pengepala respons jika ada bagi memulihkan fasa seterusnya
                            let newToken = xhr.getResponseHeader('X-CSRF-TOKEN-NAME');
                            let newHash = xhr.getResponseHeader('X-CSRF-TOKEN-HASH');
                            if (newToken) activeCsrfTokenName = newToken;
                            if (newHash) activeCsrfHashValue = newHash;

                            Swal.fire('Network Fault', 'Server data sync dropped out during command validation. Token security synchronized.', 'error');
                        }
                    });
                }
            });
        });

        $(document).on('input', '#specimens_codes', processBulkAutoPopulationMapping);

        $(document).on('click', '.inactive-btn', function() {
            Swal.fire({
                icon: 'warning',
                title: 'Equipment Warning Notice',
                html: `<strong>${$(this).data('name')}</strong><br>Status: ${$(this).data('status') == 2 ? 'Inactive' : 'Maintenance'}<br>Remarks: <i>${$(this).data('remark')}</i>`
            });
        });

        // CR-06: Quick Date and Date Picker triggers
        $(document).on('click', '.date-quick-btn', function() {
            const pickedDate = $(this).data('date');
            updateStorageDateUI(pickedDate);
        });

        $(document).on('change', '#storage_date', function() {
            updateStorageDateUI($(this).val());
        });

        // Step 1: Unit Node Trigger
        $(document).on('click', '.unit-btn:not(.inactive-btn)', function() {
            $('.unit-btn').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active btn-primary').removeClass('btn-outline-primary');

            selectedUnitId = $(this).data('id');
            selectedStorageId = selectedContainerNumber = selectedContainerId = null;
            $('#unit_id_hidden').val(selectedUnitId);
            $('#storageButtons, #containerNumberButtons, #containerButtons').html('');
            $('#specimens_codes').val('').prop('disabled', true);
            resetGridMatrix();

            $.get('<?= base_url('specimen/storages') ?>/' + $(this).data('code'), function(data) {
                $('#storageButtons').html('');
                if (!data || data.length === 0) {
                    $('#storageButtons').html('<small class="text-danger p-1">No active storage found.</small>');
                    return;
                }
                let renderedCount = 0;
                let seen = {};
                data.forEach(row => {
                    if (seen[row.storage_id]) return;
                    seen[row.storage_id] = true;

                    // Sembunyikan storan berstatus inactive (status == 2)
                    if (row.status == 2 || row.status === 'inactive' || row.status === 'Inactive') {
                        return;
                    }

                    renderedCount++;
                    let badge = row.status == 3 ? ' [Maintenance]' : '';
                    let cls = row.status != 1 ? 'inactive-btn' : '';
                    let durationBadge = row.duration_id == 5 ? ' <span class="badge bg-warning text-dark">CUSTOM</span>' : '';
                    $('#storageButtons').append(`<button type="button" class="btn btn-outline-primary m-1 storage-btn ${cls}" data-id="${row.storage_id}" data-name="${row.storage_name}" data-status="${row.status}" data-remark="${row.remark || ''}" data-duration="${row.duration_id}">${row.storage_name}${badge}${durationBadge}</button>`);
                });

                if (renderedCount === 0) {
                    $('#storageButtons').html('<small class="text-danger p-1">No active storage found.</small>');
                }
            });
        });

        // Step 2: Storage Trigger
        $(document).on('click', '.storage-btn:not(.inactive-btn)', function() {
            $('.storage-btn').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active btn-primary').removeClass('btn-outline-primary');

            selectedStorageId = $(this).data('id');
            selectedContainerNumber = selectedContainerId = null;
            $('#containerNumberButtons, #containerButtons').html('');
            $('#specimens_codes').val('').prop('disabled', true);
            resetGridMatrix();

            $.get('<?= base_url('specimen/containers/numbers') ?>/' + selectedStorageId, { storage_date: currentStorageDate }, function(data) {
                if (!data || data.length === 0) {
                    $('#containerNumberButtons').html('<small class="text-danger p-1">No containers configured for this date schedule.</small>');
                    return;
                }
                data.forEach(row => {
                    $('#containerNumberButtons').append(`<button type="button" class="btn btn-outline-primary m-1 container-number-btn" data-number="${row.container_number}">Box ${row.container_number}</button>`);
                });
            });
        });

        // Step 3: Box Number Trigger
        $(document).on('click', '.container-number-btn', function() {
            $('.container-number-btn').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active btn-primary').removeClass('btn-outline-primary');

            selectedContainerNumber = $(this).data('number');
            selectedContainerId = null;
            $('#containerButtons').html('');
            $('#specimens_codes').val('').prop('disabled', true);
            resetGridMatrix();

            $.get('<?= base_url('specimen/containers/today') ?>/' + selectedStorageId + '/' + selectedContainerNumber, { storage_date: currentStorageDate }, function(data) {
                if (!data || data.length === 0) {
                    $('#containerButtons').html('<small class="text-danger p-1">No active box assigned for this date schedule.</small>');
                    return;
                }
                let renderedContainers = 0;
                data.forEach(row => {
                    if (row.status == 1 || row.status === undefined) {
                        renderedContainers++;
                        $('#containerButtons').append(`<button type="button" class="btn btn-outline-primary m-1 container-btn" data-id="${row.container_id}" data-duration="${row.duration_id || 0}">${row.container_label}${row.duration_id == 5 ? ' <span class="badge bg-info text-dark ms-1">Custom</span>' : ''}</button>`);
                    }
                });
                if (renderedContainers === 0) {
                    $('#containerButtons').html('<small class="text-danger p-1">No active box assigned for this date schedule.</small>');
                }
            });
        });

        // Step 4: Container Box Render
        $(document).on('click', '.container-btn', function() {
            $('.container-btn').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active btn-primary').removeClass('btn-outline-primary');

            selectedContainerId = $(this).data('id');
            selectedContainerDurationId = parseInt($(this).data('duration') || 0, 10);
            $('#container_id_hidden').val(selectedContainerId);
            updateViewRegisteredButton();

            if (selectedContainerDurationId === 5) {
                $('#custom_expiry_date').attr('min', currentStorageDate);
                $('#customExpirySection').removeClass('d-none');
                updateCustomExpiryBadge();
            } else {
                $('#customExpirySection').addClass('d-none');
                $('#custom_expiry_date').val('');
            }
            $('#specimenRadios').html('<div class="text-center w-100 py-4 text-muted small"><i class="fa-solid fa-circle-notch fa-spin me-1"></i> Rendering grid...</div>');
            availableSlotsList = [];

            $.get('<?= base_url('specimen/specimens') ?>/' + selectedContainerId, function(res) {
                $('#slotCounter').html(`Capacity: ${res.used} / ${res.max} slots occupied`);
                $('#specimenRadios').html('');

                if (res.slots && res.slots.length > 0) {
                    res.slots.forEach(row => {
                        const cellCls = row.disabled ? 'slot-box slot-occupied' : 'slot-box';
                        if (!row.disabled) {
                            availableSlotsList.push(parseInt(row.slot_no));
                        }
                        $('#specimenRadios').append(`
                            <div class="${cellCls}" id="slot_wrapper_${row.slot_no}">
                                <label class="form-label small mb-0 fw-bold" style="font-size: 11px;">${row.slot_no}</label>
                            </div>
                        `);
                    });
                    $('#specimens_codes').prop('disabled', false).focus();
                    processBulkAutoPopulationMapping();
                }
            });
        });

        function updateCustomExpiryBadge() {
            const expVal = $('#custom_expiry_date').val();
            if (!expVal) {
                $('#customDaysCountBadge').text('Select expiry date').removeClass('bg-success').addClass('bg-primary');
                return;
            }
            const sParts = currentStorageDate.split('-');
            const eParts = expVal.split('-');
            const sDate = new Date(sParts[0], sParts[1] - 1, sParts[2]);
            const eDate = new Date(eParts[0], eParts[1] - 1, eParts[2]);
            const diffDays = Math.round((eDate - sDate) / (1000 * 60 * 60 * 24));
            if (diffDays < 0) {
                $('#customDaysCountBadge').text('Invalid (< storage date)').removeClass('bg-primary bg-success').addClass('bg-danger');
            } else {
                $('#customDaysCountBadge').text(`${diffDays} day(s) retention`).removeClass('bg-primary bg-danger').addClass('bg-success');
            }
        }

        $(document).on('change', '#custom_expiry_date', updateCustomExpiryBadge);

        $(document).on('click', '.custom-days-preset', function() {
            const addDays = parseInt($(this).data('days') || 0, 10);
            const sParts = currentStorageDate.split('-');
            const dt = new Date(sParts[0], sParts[1] - 1, sParts[2]);
            dt.setDate(dt.getDate() + addDays);
            const yyyy = dt.getFullYear();
            const mm = String(dt.getMonth() + 1).padStart(2, '0');
            const dd = String(dt.getDate()).padStart(2, '0');
            $('#custom_expiry_date').val(`${yyyy}-${mm}-${dd}`);
            updateCustomExpiryBadge();
        });

        function triggerBulkRegistrationConfirm() {
            if (!selectedUnitId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Unit Workspace Required',
                    text: 'Please select a Laboratory Unit Workspace from the buttons above.'
                });
                return;
            }

            if (!selectedStorageId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Storage Asset Required',
                    text: 'Please select an active Storage Equipment before proceeding.'
                });
                return;
            }

            if (!selectedContainerNumber) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Container Box Number Required',
                    text: 'Please choose a Container Box Number (e.g. Box 1, Box 2).'
                });
                return;
            }

            if (!selectedContainerId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Container Box Required',
                    text: 'Please select an active target Container Box label.'
                });
                return;
            }

            const customExpiryVal = $('#custom_expiry_date').val();
            if (selectedContainerDurationId === 5) {
                if (!customExpiryVal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Target Disposal Date Required',
                        text: 'This container uses Custom Days retention. Please select a Target Disposal Date.'
                    });
                    return;
                }
                if (customExpiryVal < currentStorageDate) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Invalid Disposal Date',
                        text: 'Target Disposal Date cannot be earlier than the selected storage date.'
                    });
                    return;
                }
            }

            const rawText = ($('#specimens_codes').val() || '').trim();
            const codeList = rawText.split('\n').map(l => l.trim()).filter(l => l.length > 0);
            const specimenTotal = codeList.length;

            if (specimenTotal === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Specimen Codes Required',
                    text: 'Please scan or enter at least one specimen barcode code into the text area.'
                });
                $('#specimens_codes').prop('disabled', false).focus();
                return;
            }

            if (specimenTotal > availableSlotsList.length) {
                Swal.fire({
                    icon: 'error',
                    title: 'Capacity Exceeded',
                    text: `Batch volume (${specimenTotal}) exceeds remaining free container load spaces (${availableSlotsList.length} slots left).`
                });
                return;
            }

            const isBackdated = (currentStorageDate !== todayDateStr);
            const unitName = $('.unit-btn.active').data('name') || 'Assigned Laboratory Unit';
            const storageName = $('.storage-btn.active').data('name') || 'Selected Storage';
            const boxNumber = $('.container-number-btn.active').text() || 'Box';
            const containerLabel = $('.container-btn.active').text() || 'Target Container';

            const parts = currentStorageDate.split('-');
            const dObj = new Date(parts[0], parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const dayName = dayNames[dObj.getDay()];
            const formattedDateStr = dayName + ', ' + String(dObj.getDate()).padStart(2, '0') + ' ' + monthNames[dObj.getMonth()] + ' ' + dObj.getFullYear();
            const relText = (currentStorageDate === yesterdayDateStr) ? 'Yesterday' : dayName;

            const nowObj = new Date();
            const nowTimeStr = nowObj.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
            const nowDateStr = String(nowObj.getDate()).padStart(2, '0') + '-' + String(nowObj.getMonth() + 1).padStart(2, '0') + '-' + nowObj.getFullYear();

            const noticeHtml = `
                <div class="text-start" style="font-size: 0.9rem;">
                    <!-- Schedule Summary Box -->
                    <div class="p-3 rounded-3 mb-3 ${isBackdated ? 'bg-warning-subtle border border-warning' : 'bg-light border'}">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold">Storage Schedule:</span>
                            <span class="badge ${isBackdated ? 'bg-warning text-dark border border-warning' : 'bg-success text-white'} px-2 py-1">
                                ${isBackdated ? '<i class="fa-solid fa-clock-rotate-left me-1"></i> BACKDATED ENTRY' : '<i class="fa-solid fa-calendar-check me-1"></i> TODAY BATCH'}
                            </span>
                        </div>
                        <div class="h6 mb-1 fw-bold ${isBackdated ? 'text-dark' : 'text-primary'}">
                            <i class="fa-regular fa-calendar-days me-1"></i> ${formattedDateStr}
                        </div>
                        ${isBackdated ? `
                            <div class="small text-danger fw-semibold mt-1">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Backdated entry: Container schedule active for <b>${dayName}</b>.
                            </div>
                            <div class="text-muted mt-2 pt-2 border-top border-warning-subtle small" style="font-size: 0.78rem;">
                                <i class="fa-solid fa-shield-halved me-1 text-primary"></i> <b>Audit Trail:</b> Stored on ${currentStorageDate} | Registered on ${nowDateStr} ${nowTimeStr} by <?= esc(explode('@', session()->get('email') ?? 'operator')[0]) ?>
                            </div>
                        ` : `
                            <small class="text-muted"><i class="fa-solid fa-circle-check text-success me-1"></i> Regular current date entry. Timestamp recorded as current time.</small>
                        `}
                    </div>

                    <!-- Destination Placement Coordinates -->
                    <table class="table table-sm table-bordered bg-white mb-3" style="font-size: 0.82rem;">
                        <tbody>
                            <tr>
                                <td class="bg-light text-muted fw-semibold" style="width: 38%;">Laboratory Unit</td>
                                <td class="fw-bold text-dark">${escapeHtml(unitName)}</td>
                            </tr>
                            <tr>
                                <td class="bg-light text-muted fw-semibold">Storage Asset</td>
                                <td class="fw-bold text-dark">${escapeHtml(storageName)}</td>
                            </tr>
                            <tr>
                                <td class="bg-light text-muted fw-semibold">Target Box</td>
                                <td class="fw-bold text-dark">${escapeHtml(boxNumber)} - ${escapeHtml(containerLabel)}</td>
                            </tr>
                            <tr>
                                <td class="bg-light text-muted fw-semibold">Batch Volume</td>
                                <td class="fw-bold text-primary">${specimenTotal} specimen item(s)</td>
                            </tr>
                            ${selectedContainerDurationId === 5 ? `
                            <tr>
                                <td class="bg-light text-muted fw-semibold">Custom Disposal Date</td>
                                <td class="fw-bold text-danger">${escapeHtml(customExpiryVal)} (${escapeHtml($('#customDaysCountBadge').text())})</td>
                            </tr>` : ''}
                        </tbody>
                    </table>

                    <p class="text-muted small mb-0 text-center">Confirm and commit these sequential coordinates into database?</p>
                </div>
            `;

            Swal.fire({
                title: 'Confirm Bulk Registration?',
                html: noticeHtml,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'Yes, register batch',
                cancelButtonText: 'Cancel',
                customClass: {
                    htmlContainer: 'd-block text-start'
                },
                didOpen: () => {
                    const el = document.getElementById('swal2-html-container') || document.querySelector('.swal2-html-container');
                    if (el) {
                        el.style.display = 'block';
                        el.style.visibility = 'visible';
                    }
                }
            }).then(result => {
                if (result.isConfirmed) {
                    // Show waiting alert while registration is processed
                    const waitSwal = Swal.fire({
                        title: 'Processing...',
                        html: 'Registering specimen batch into storage coordinates.<br>Please wait, do not close this page.',
                        icon: 'info',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    const formData = new FormData(document.getElementById('specimenForm'));

                    $.ajax({
                        url: '<?= base_url("specimen/saveBulk") ?>',
                        method: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        dataType: 'json',
                        success: function(res) {
                            waitSwal.close();
                            // Update CSRF token if returned by backend
                            if (res.csrf_token) activeCsrfTokenName = res.csrf_token;
                            if (res.csrf_hash) activeCsrfHashValue = res.csrf_hash;
                            $('input[name="' + activeCsrfTokenName + '"]').val(activeCsrfHashValue);

                            if (res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Registration Successful',
                                    text: res.message || 'Specimen batch registered successfully.',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Registration Failed',
                                    text: res.message || 'An error occurred during registration.',
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#dc3545'
                                });
                            }
                        },
                        error: function(xhr) {
                            waitSwal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Server Error',
                                text: 'Server did not respond. Please try again.',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    });
                }
            });
        }

        updateViewRegisteredButton();

        // RBM-187: View Registered — modal senarai specimen aktif (ID + Slot No) bagi container dipilih
        $(document).on('click', '#btnViewRegistered', function() {
            if (!selectedContainerId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Container Required',
                    text: 'Please select a container first.'
                });
                return;
            }

            const containerId = selectedContainerId;
            const modalEl = document.getElementById('registeredListModal');
            if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                Swal.fire({
                    icon: 'error',
                    title: 'Unavailable',
                    text: 'Registered list modal is not available.'
                });
                return;
            }

            // RBM-188: Pindahkan modal ke body supaya berada dalam stacking context yang sama
            // dengan .modal-backdrop (Bootstrap append backdrop ke body). Jika kekal dalam
            // #layoutSidenav (z-index: 1), backdrop (z-index: 1050) akan menutup modal & klik Close.
            if (modalEl.parentElement !== document.body) {
                document.body.appendChild(modalEl);
            }

            if (!registeredListModalInstance) {
                registeredListModalInstance = new bootstrap.Modal(modalEl);
            }

            $('#registeredListModalLabel').text('Registered List');
            $('#registeredListLoading').removeClass('d-none');
            $('#registeredListError').addClass('d-none').text('');
            $('#registeredListEmpty').addClass('d-none');
            $('#registeredListTableWrap').addClass('d-none');
            $('#registeredListTableBody').empty();
            registeredListModalInstance.show();

            if (registeredListRequest) {
                registeredListRequest.abort();
            }

            registeredListRequest = $.ajax({
                url: '<?= base_url('specimen/registeredList') ?>/' + containerId,
                method: 'GET',
                dataType: 'json',
                cache: false,
                success: function(res) {
                    $('#registeredListLoading').addClass('d-none');

                    if (!res || !res.success) {
                        $('#registeredListError')
                            .text((res && res.message) ? res.message : 'Unable to load registered list.')
                            .removeClass('d-none');
                        return;
                    }

                    const containerLabel = res.container_label ? String(res.container_label) : ('Container #' + containerId);
                    $('#registeredListModalLabel').text('Registered List — ' + containerLabel);

                    const specimens = Array.isArray(res.specimens) ? res.specimens : [];
                    if (specimens.length === 0) {
                        $('#registeredListEmpty').removeClass('d-none');
                        return;
                    }

                    const tbody = document.getElementById('registeredListTableBody');
                    specimens.forEach(function(item) {
                        const tr = document.createElement('tr');
                        const tdCode = document.createElement('td');
                        tdCode.className = 'fw-semibold text-primary';
                        const code = (item && item.specimen_code !== undefined && item.specimen_code !== null) ? String(item.specimen_code) : '';
                        tdCode.textContent = code !== '' ? code : '-';

                        const tdSlot = document.createElement('td');
                        tdSlot.className = 'text-center';
                        const slot = (item && item.slot_no !== undefined && item.slot_no !== null) ? String(item.slot_no) : '';
                        tdSlot.textContent = slot !== '' ? slot : '-';

                        tr.appendChild(tdCode);
                        tr.appendChild(tdSlot);
                        tbody.appendChild(tr);
                    });

                    $('#registeredListTableWrap').removeClass('d-none');
                },
                error: function(xhr, textStatus) {
                    if (textStatus === 'abort') {
                        return;
                    }
                    $('#registeredListLoading').addClass('d-none');
                    // RBM-192: RoleFilter memulangkan mesej dalam kunci `error` (403/503), endpoint dalam `message`
                    const payload = (xhr && xhr.responseJSON) || {};
                    const msg = String(payload.message || payload.error || 'Unable to load registered list. Please try again.');
                    $('#registeredListError').text(msg).removeClass('d-none');
                }
            });
        });

        $(document).on('click', '#submitBtn', function(e) {
            e.preventDefault();
            triggerBulkRegistrationConfirm();
        });

        $(document).on('submit', '#specimenForm', function(e) {
            e.preventDefault();
            triggerBulkRegistrationConfirm();
        });
    });

    // =========================================================================
    // NEW ENTRY OPERATIONS GUIDE — SweetAlert panduan (sekali per sesi & manual)
    // =========================================================================
    function showBulkOperationsGuide() {
        Swal.fire({
            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-vials text-primary me-2"></i>New Entry Operations Guide</div>',
            html: `
                <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                    <div class="p-2 bg-light border border-primary rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Backdated Entry (CR-06):</div>
                        <div class="small text-muted">
                            Default is <b>Today</b>. Select <b>Yesterday</b> or a calendar date up to <b>7 days prior</b> — containers auto-match that weekday with an audit trail logged.
                        </div>
                    </div>

                    <div class="p-2 bg-light border border-info rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-calendar-plus text-info me-1"></i> Custom Days Retention (CR-05):</div>
                        <div class="small text-muted">
                            Selecting a storage with the <span class="badge bg-warning text-dark">CUSTOM</span> badge opens the <b>Target Disposal Date</b> picker (or quick presets <b>+7D to +90D</b>).<br>
                            <span class="badge bg-warning text-dark">CUSTOM</span> = expiry date must be manually selected.<br>
                            Standard badges (7-day / 14-day / 21-day) = expiry auto-calculated from storage date.
                        </div>
                    </div>

                    <div class="p-2 bg-light border border-warning rounded mb-2 small text-muted">
                        <i class="fa-solid fa-building-shield text-warning me-1"></i>
                        <strong class="text-dark">Access Rule:</strong> <b>Users &amp; Superusers</b> register into assigned units only; <b>Admins</b> have cross-unit access.
                    </div>

                    <div class="d-flex flex-column gap-1 mb-2 small text-muted">
                        <div><span class="badge bg-secondary me-1">Step 1</span> Set <b>Storage Date</b> (Today, Yesterday, or up to -7 days).</div>
                        <div><span class="badge bg-secondary me-1">Step 2</span> Pick <b>Unit ➔ Storage ➔ Box ➔ Container</b> <i>(+ Target Disposal Date if Custom)</i>.</div>
                        <div><span class="badge bg-secondary me-1">Step 3</span> Scan/paste barcodes (1 per line) &amp; click <b>Register Specimen Batch Units</b>.</div>
                        <div><span class="badge bg-secondary me-1">Step 4</span> Review or revoke recent entries (48h) in the <b>Workspace Registry History</b> tab.</div>
                    </div>

                    <div class="p-2 bg-light border rounded text-muted small">
                        <i class="fa-solid fa-triangle-exclamation text-danger me-1"></i>
                        <strong>Notice:</strong> Duplicate active barcodes are blocked. Verify physical rack placement order.
                    </div>

                    <div class="p-2 bg-light border border-success rounded mb-2 small text-muted">
                        <i class="fa-solid fa-shield-halved text-success me-1"></i>
                        <strong class="text-dark">Slot Guard (Unique Active per Slot):</strong>
                        <div class="small mt-1">Only <b>one active specimen</b> is allowed per slot in a container. Disposed/pending specimens may share the same slot.</div>
                        <div class="small mt-1">If you try to register an active specimen to an occupied slot, the system will reject:<br>
                        <span class="badge bg-danger text-white">「Slot already occupied by an active specimen. Please choose another slot or container.」</span></div>
                    </div>
                </div>
            `,
            width: '520px',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Got It <i class="fa-solid fa-check ms-1" style="font-size: 11px;"></i>',
            customClass: {
                popup: 'shadow-lg border-0 rounded-3',
                actions: 'mt-1'
            }
        });
    }

    $(document).ready(function() {
        if (!sessionStorage.getItem('bulk_registration_guide_shown')) {
            sessionStorage.setItem('bulk_registration_guide_shown', 'true');
            showBulkOperationsGuide();
        }

        $(document).on('click', '#btnShowBulkGuide', function() {
            showBulkOperationsGuide();
        });

        let scanTimer;
        let isDeleting = false;
        const textarea = $('#specimens_codes');

        textarea.on('keydown', function(e) {
            if (e.key === 'Backspace' || e.key === 'Delete') {
                isDeleting = true;
            } else {
                isDeleting = false;
            }
        });

        textarea.on('input', function() {
            clearTimeout(scanTimer);

            if (isDeleting) {
                processBulkAutoPopulationMapping();
                return;
            }

            scanTimer = setTimeout(function() {
                const currentVal = textarea.val();
                const lines = currentVal.split('\n');
                const lastLine = lines[lines.length - 1].trim();

                if (lastLine.length > 0 && !currentVal.endsWith('\n')) {
                    textarea.val(currentVal + '\n');
                    textarea.scrollTop(textarea[0].scrollHeight);
                    processBulkAutoPopulationMapping();
                }
            }, 100);
        });
    });
</script>

<?= $this->endSection() ?>