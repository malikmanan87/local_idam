<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">

            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Maintenance</h1>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Maintenance</li>
                    </ol>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowMaintenanceGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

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
            </style>

            <?php
            $statusMap   = [1 => 'Active', 2 => 'Inactive', 3 => 'Maintenance'];
            $statusClass = [1 => 'bg-success', 2 => 'bg-secondary', 3 => 'bg-warning text-dark'];
            $btnClass    = [1 => 'success', 2 => 'secondary', 3 => 'warning'];
            ?>

            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
                    <ul class="nav nav-tabs card-header-tabs" id="maintenanceTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="tab-units-btn" data-bs-toggle="tab" data-bs-target="#tab-units" type="button" role="tab" aria-controls="tab-units" aria-selected="true">
                                <i class="fas fa-building text-primary me-2"></i>Units
                                <span class="badge bg-secondary rounded-pill ms-1"><?= count($units) ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-storages-btn" data-bs-toggle="tab" data-bs-target="#tab-storages" type="button" role="tab" aria-controls="tab-storages" aria-selected="false">
                                <i class="fas fa-warehouse text-warning me-2"></i>Storages
                                <span class="badge bg-secondary rounded-pill ms-1"><?= count($storages) ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-containers-btn" data-bs-toggle="tab" data-bs-target="#tab-containers" type="button" role="tab" aria-controls="tab-containers" aria-selected="false">
                                <i class="fas fa-boxes text-success me-2"></i>Containers
                                <span class="badge bg-secondary rounded-pill ms-1"><?= count($containers) ?></span>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="maintenanceTabsContent">

                        <!-- ========================================== -->
                        <!-- TAB 1: UNITS                               -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade show active" id="tab-units" role="tabpanel" aria-labelledby="tab-units-btn">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="card-title mb-0 fw-bold text-secondary">
                                    <i class="fas fa-building text-primary me-2"></i>Units List
                                </h5>
                                <button class="btn btn-primary btn-sm" id="btnAddUnit">
                                    <i class="fas fa-plus me-1"></i> Add New Unit
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table id="unitTable" class="table table-striped table-bordered align-middle w-100">
                                <thead>
                                    <tr>
                                        <th>Unit Code</th>
                                        <th>Unit Name</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($units as $u): ?>
                                        <tr id="unit_<?= $u['units_id'] ?>" data-index-id="<?= $u['units_id'] ?>">
                                            <td><?= esc($u['units_code']) ?></td>
                                            <td><?= esc($u['units_name']) ?></td>
                                            <td class="unit-status" data-order="<?= $u['status'] ?>">
                                                <span class="badge <?= $statusClass[$u['status']] ?>">
                                                    <?= $statusMap[$u['status']] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-primary btnEditUnit"
                                                        data-id="<?= $u['units_id'] ?>"
                                                        data-code="<?= esc($u['units_code'], 'attr') ?>"
                                                        data-name="<?= esc($u['units_name'], 'attr') ?>"
                                                        data-status="<?= $u['status'] ?>"
                                                        data-remark="<?= esc($u['remark'] ?? '', 'attr') ?>"
                                                        title="Edit Unit">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <div class="btn-group btn-group-sm">
                                                        <?php foreach ([1, 2] as $st): ?>
                                                            <button class="btn btn-outline-<?= $btnClass[$st] ?> btnUpdateUnit <?= $u['status'] == $st ? 'active' : '' ?>"
                                                                data-id="<?= $u['units_id'] ?>"
                                                                data-status="<?= $st ?>"
                                                                data-active-count="<?= $activeByUnit[(int)$u['units_id']] ?? 0 ?>">
                                                                <?= $statusMap[$st] ?>
                                                            </button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 2: STORAGES                            -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-storages" role="tabpanel" aria-labelledby="tab-storages-btn">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0 fw-bold text-secondary">
                                <i class="fas fa-warehouse text-warning me-2"></i>Storage List
                            </h5>
                            <button class="btn btn-primary btn-sm" id="btnAddStorage">
                                <i class="fas fa-plus me-1"></i> Add New Storage
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="storageTable" class="table table-striped table-bordered align-middle w-100">
                                <thead>
                                    <tr>
                                        <th>Unit Code</th>
                                        <th>Storage Name</th>
                                        <th>Storage Type</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($storages as $s): ?>
                                        <tr id="storage_<?= $s['storage_id'] ?>" data-index-id="<?= $s['storage_id'] ?>">
                                            <td><?= esc($s['units_code']) ?></td>
                                            <td><?= esc($s['storage_name']) ?></td>
                                            <td><?= esc($s['storage_type']) ?></td>
                                            <td><?= esc($s['created_by']) ?></td>
                                            <td class="text-nowrap"><?= date('d-m-Y h:i A', strtotime($s['created_at'])) ?></td>
                                            <td class="storage-status" data-order="<?= $s['status'] ?>">
                                                <span class="badge <?= $statusClass[$s['status']] ?>">
                                                    <?= $statusMap[$s['status']] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-primary btnEditStorage"
                                                        data-id="<?= $s['storage_id'] ?>"
                                                        data-unit="<?= esc($s['units_code'], 'attr') ?>"
                                                        data-name="<?= esc($s['storage_name'], 'attr') ?>"
                                                        data-type="<?= esc($s['storage_type'], 'attr') ?>"
                                                        data-duration="<?= $s['duration_id'] ?? 1 ?>"
                                                        data-status="<?= $s['status'] ?>"
                                                        data-remark="<?= esc($s['remark'] ?? '', 'attr') ?>"
                                                        title="Edit Storage">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <div class="btn-group btn-group-sm">
                                                        <?php foreach ([1, 2, 3] as $st): ?>
                                                            <button class="btn btn-outline-<?= $btnClass[$st] ?> btnUpdateStorage <?= $s['status'] == $st ? 'active' : '' ?>"
                                                                data-id="<?= $s['storage_id'] ?>"
                                                                data-status="<?= $st ?>"
                                                                data-active-count="<?= $activeByStorage[(int)$s['storage_id']] ?? 0 ?>">
                                                                <?= $statusMap[$st] ?>
                                                            </button>
                                                        <?php endforeach; ?>
                                                        <?php $canRelocateStorage = (!\App\Libraries\UnitScope::restricted() || in_array($s['units_code'], $allowedUnitCodes ?? [], true))
                                                            && ((int)($eligibleByStorage[(int)$s['storage_id']] ?? 0) > 0); ?>
                                                        <?php if ($canRelocateStorage): ?>
                                                        <?php $relocateEnabled = !empty($relocateEnabled ?? false); ?>
                                                        <button type="button" class="btn btn-sm <?= $relocateEnabled ? 'btn-outline-info' : 'btn-outline-secondary' ?> btnRelocateStorage"
                                                            data-id="<?= $s['storage_id'] ?>"
                                                            data-name="<?= esc($s['storage_name'], 'attr') ?>"
                                                            data-active-count="<?= $eligibleByStorage[(int)$s['storage_id']] ?? 0 ?>"
                                                            title="<?= $relocateEnabled ? 'Relocate active specimens to another storage' : 'Storage relocation is locked. Enable it in Settings (Admin only).' ?>"
                                                            <?= $relocateEnabled ? '' : 'disabled aria-disabled="true"' ?>>
                                                            <?php if ($relocateEnabled): ?>
                                                                <i class="fa-solid fa-arrow-right me-1"></i> Relocate
                                                            <?php else: ?>
                                                                <i class="fa-solid fa-lock me-1"></i> Relocate
                                                            <?php endif; ?>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 3: CONTAINERS                          -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-containers" role="tabpanel" aria-labelledby="tab-containers-btn">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0 fw-bold text-secondary">
                                <i class="fas fa-boxes text-success me-2"></i>Container List
                            </h5>
                            <button class="btn btn-primary btn-sm" id="btnAddContainer">
                                <i class="fas fa-plus me-1"></i> Add New Container
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table id="containerTable" class="table table-striped table-bordered align-middle w-100">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Storage</th>
                                        <th>Duration</th>
                                        <th>Container No.</th>
                                        <th>Label</th>
                                        <th>Day</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $durations = [1 => 'Chiller (7 days)', 4 => 'Chiller (14 days)', 2 => 'Freezer (14 days)', 3 => 'Freezer (21 days)', 5 => 'Custom Days'];
                                    $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                                    foreach ($containers as $c):
                                    ?>
                                        <tr id="container_<?= $c['container_id'] ?>" data-index-id="<?= $c['container_id'] ?>">
                                            <td><?= $c['container_id'] ?></td>
                                            <td><?= esc($c['units_code'] . ' / ' . $c['storage_name']) ?></td>
                                            <td><?= $durations[$c['duration_id']] ?? '-' ?></td>
                                            <td><?= $c['container_number'] ?></td>
                                            <td><?= esc($c['container_label']) ?></td>
                                            <td><?= $days[$c['container_day']] ?? '-' ?></td>
                                            <td class="container-status" data-order="<?= $c['status'] ?>">
                                                <span class="badge <?= $statusClass[$c['status']] ?>">
                                                    <?= $statusMap[$c['status']] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-sm btn-outline-primary btnEditContainer"
                                                        data-id="<?= $c['container_id'] ?>"
                                                        data-storage="<?= $c['storage_id'] ?>"
                                                        data-storage-name="<?= esc($c['storage_name'], 'attr') ?>"
                                                        data-number="<?= $c['container_number'] ?>"
                                                        data-label="<?= esc($c['container_label'], 'attr') ?>"
                                                        data-day="<?= $c['container_day'] ?>"
                                                        data-duration="<?= $c['duration_id'] ?>"
                                                        data-status="<?= $c['status'] ?>"
                                                        data-remark="<?= esc($c['remark'] ?? '', 'attr') ?>"
                                                        title="Edit Container">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <div class="btn-group btn-group-sm">
                                                        <?php foreach ([1, 2] as $st): ?>
                                                            <button class="btn btn-outline-<?= $btnClass[$st] ?> btnUpdateContainer <?= $c['status'] == $st ? 'active' : '' ?>"
                                                                data-id="<?= $c['container_id'] ?>"
                                                                data-status="<?= $st ?>"
                                                                data-active-count="<?= $activeByContainer[(int)$c['container_id']] ?? 0 ?>">
                                                                <?= $statusMap[$st] ?>
                                                            </button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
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

<link rel="stylesheet" href="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.css') ?>">
<script src="<?= base_url('js/vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.js') ?>"></script>

<script>
    $(function() {
        const allStorages = <?= json_encode($storages ?? []) ?>;
        const allContainers = <?= json_encode($relocateContainers ?? []) ?>;
        const eligibleByDay = <?= json_encode($eligibleByDay ?? []) ?>;
        const restrictUnits = <?= \App\Libraries\UnitScope::restricted() ? 'true' : 'false' ?>;
        const allowedUnitCodes = <?= json_encode($allowedUnitCodes ?? []) ?>;

        const dtUnits = $('#unitTable').DataTable({ responsive: true, autoWidth: false });
        const dtStorages = $('#storageTable').DataTable({ responsive: true, autoWidth: false });
        const dtContainers = $('#containerTable').DataTable({ responsive: true, autoWidth: false });

        // Laraskan semula saiz ruangan DataTable apabila tab ditukar (elak header/lebar terhimpit)
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            sessionStorage.setItem('active_maintenance_tab', $(e.target).attr('data-bs-target'));
            const visibleTables = $.fn.dataTable.tables({ visible: true, api: true });
            if (visibleTables) {
                visibleTables.columns.adjust();
                if (visibleTables.responsive && typeof visibleTables.responsive.recalc === 'function') {
                    visibleTables.responsive.recalc();
                }
            }
        });

        function handleMaintenanceAjaxFail(xhr, fallbackMsg) {
            if (xhr && xhr.status === 401) return; // Global interceptor in page_layout.php handles session expiration
            if (xhr && xhr.status === 403) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Security Token Expired',
                    text: 'Your page security token has expired after being idle. Please reload the page to continue.',
                    confirmButtonText: 'Reload Page'
                }).then(() => location.reload());
                return;
            }
            Swal.fire('Error', fallbackMsg, 'error');
        }

        // Kekalkan tab yang aktif selepas reload (cth: selepas edit/tambah/kemaskini status)
        const savedTab = sessionStorage.getItem('active_maintenance_tab');
        if (savedTab && $(`button[data-bs-target="${savedTab}"]`).length) {
            var tabToActivate = new bootstrap.Tab(document.querySelector(`button[data-bs-target="${savedTab}"]`));
            tabToActivate.show();
        }

        const tablesMap = { 'unit': dtUnits, 'storage': dtStorages, 'container': dtContainers };

        function updateStatus(type, id, status, rowElement, remark = null) {
            const labels = { 1: 'Active', 2: 'Inactive', 3: 'Maintenance' };
            const classes = { 1: 'bg-success', 2: 'bg-secondary', 3: 'bg-warning text-dark' };
            const currentTableInstance = tablesMap[type];

            const dataPayload = { status: status, type: type, remark: remark };
            dataPayload['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

            $.post('<?= base_url("maintenance/updateStatus") ?>/' + id, dataPayload, function() {
                const targetCell = rowElement.find('.' + type + '-status');
                const badgeHtml = `<span class="badge ${classes[status]}">${labels[status]}</span>`;

                currentTableInstance.cell(targetCell).data(badgeHtml).draw(false);
                rowElement.find('button').removeClass('active').prop('disabled', false);
                rowElement.find(`[data-status="${status}"]`).addClass('active');

                Swal.fire('Success', `${type.charAt(0).toUpperCase() + type.slice(1)} configuration modified to ${labels[status]}.`, 'success');
            }).fail(function() {
                Swal.fire('Failure Context', 'The requested updates were rejected by security tokens policy.', 'error');
            });
        }

        function buildActiveSpecimenWarningHtml(entityType, activeCount, statusLabel) {
            if (!activeCount || activeCount <= 0) return '';
            const noun = activeCount === 1 ? 'specimen' : 'specimens';
            return `
                <div class="alert alert-warning text-start small border border-warning mb-2" style="font-size: 0.85rem;">
                    <div class="fw-bold text-dark mb-1">
                        <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>
                        Warning: This ${entityType} currently holds <span class="text-danger">${activeCount} active ${noun}</span>.
                    </div>
                    <div>Are you sure you want to set it to <b>${statusLabel}</b>?</div>
                    <div class="text-muted mt-1" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        <b>Recommendation:</b> Please ensure active samples are relocated to an alternative storage/container before proceeding.
                    </div>
                </div>
            `;
        }

        // UNITS Update Status
        $(document).on('click', '.btnUpdateUnit', function() {
            const row = $(this).closest('tr');
            const id = $(this).data('id');
            const status = $(this).data('status');
            const activeCount = parseInt($(this).data('active-count') || 0, 10);

            if (status === 2) {
                Swal.fire({
                    title: 'Set unit to Inactive',
                    icon: activeCount > 0 ? 'warning' : undefined,
                    html: buildActiveSpecimenWarningHtml('unit', activeCount, 'Inactive'),
                    input: 'text',
                    inputLabel: 'Reason for Inactivation',
                    inputPlaceholder: 'Type reason statement...',
                    inputValidator: value => !value ? 'Reason logging is mandatory' : null,
                    showCancelButton: true,
                    confirmButtonText: 'Submit'
                }).then(result => {
                    if (result.isConfirmed) updateStatus('unit', id, status, row, result.value);
                });
            } else {
                Swal.fire({
                    title: 'Set unit to Active?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Activate'
                }).then(r => {
                    if (r.isConfirmed) updateStatus('unit', id, status, row);
                });
            }
        });

        // STORAGES Update Status
        $(document).on('click', '.btnUpdateStorage', function() {
            const row = $(this).closest('tr');
            const id = $(this).data('id');
            const status = $(this).data('status');
            const activeCount = parseInt($(this).data('active-count') || 0, 10);

            if (status === 2 || status === 3) {
                const statusLabel = status === 2 ? 'Inactive' : 'Maintenance';
                Swal.fire({
                    title: `Set storage to ${statusLabel}`,
                    icon: activeCount > 0 ? 'warning' : undefined,
                    html: buildActiveSpecimenWarningHtml('storage', activeCount, statusLabel),
                    input: 'text',
                    inputLabel: 'Reason / Remark',
                    inputPlaceholder: 'Type explanation text...',
                    inputValidator: value => !value ? 'Reason context cannot be empty' : null,
                    showCancelButton: true,
                    confirmButtonText: 'Submit'
                }).then(result => {
                    if (result.isConfirmed) updateStatus('storage', id, status, row, result.value);
                });
            } else {
                Swal.fire({
                    title: 'Set storage to Active?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Restore'
                }).then(r => {
                    if (r.isConfirmed) updateStatus('storage', id, status, row);
                });
            }
        });

        // STORAGES Relocate Samples (RBM-165: partial relocate berperingkat; RBM-166: padanan hari container; RBM-167: pecahan hari sumber)
        const RELOCATE_DAY_LABELS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        const normalizeDayBreakdown = (byDay) => RELOCATE_DAY_LABELS
            .map((_, day) => parseInt((byDay && byDay[day]) ?? 0, 10) || 0);
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
        const dayMatchCapacity = (dest, sourceByDay) => {
            if (!dest || !dest.free_by_day) return 0;
            return normalizeDayBreakdown(sourceByDay).reduce((total, src, day) => {
                const free = parseInt((dest.free_by_day && dest.free_by_day[day]) ?? 0, 10) || 0;
                return total + Math.min(src, free);
            }, 0);
        };

        const buildRelocateTargets = (sourceId) => {
            const sourceStorage = allStorages.find(s => parseInt(s.storage_id, 10) === parseInt(sourceId, 10)) || null;
            if (!sourceStorage) return [];

            const targets = [];
            allStorages.forEach(s => {
                if (parseInt(s.status, 10) !== 1) return;
                if (parseInt(s.storage_id, 10) === parseInt(sourceId, 10)) return;
                // RBM-197: unit yang sama sahaja
                if (String(s.units_code).trim().toUpperCase() !== String(sourceStorage.units_code).trim().toUpperCase()) return;
                if (restrictUnits && !allowedUnitCodes.includes(s.units_code)) return;
                if (String(s.storage_type) !== String(sourceStorage.storage_type)) return;
                if (parseInt(s.duration_id, 10) !== parseInt(sourceStorage.duration_id, 10)) return;

                let free = 0;
                let activeContainers = 0;
                const freeByDay = [0, 0, 0, 0, 0, 0, 0];
                allContainers.forEach(c => {
                    if (parseInt(c.storage_id, 10) === parseInt(s.storage_id, 10)
                        && parseInt(c.status, 10) === 1
                        && parseInt(c.duration_id, 10) === parseInt(sourceStorage.duration_id, 10)) {
                        const freeSlots = Math.max(0, 100 - parseInt(c.used_slots || 0, 10));
                        const day = parseInt(c.day, 10);
                        activeContainers++;
                        free += freeSlots;
                        if (day >= 0 && day <= 6) freeByDay[day] += freeSlots;
                    }
                });

                targets.push({
                    storage_id: s.storage_id,
                    storage_name: s.storage_name,
                    units_code: s.units_code,
                    free_slots: free,
                    active_containers: activeContainers,
                    free_by_day: freeByDay
                });
            });

            return targets;
        };

        const openRelocateModal = (opts) => {
            const sourceId       = opts.sourceId;
            const sourceName     = opts.sourceName;
            const remainingCount = parseInt(opts.remainingCount || 0, 10);
            const prefillReason  = opts.reason || '';
            const destinations   = opts.destinations || buildRelocateTargets(sourceId);
            const initialSourceByDay = opts.sourceByDay || eligibleByDay[sourceId] || [];
            const sourceByDay    = normalizeDayBreakdown(initialSourceByDay);

            Swal.fire({
                title: 'Relocate Samples from ' + escapeHtml(sourceName) + '?',
                html: `
                    <div class="text-start small">
                        <p class="text-secondary mb-2">
                            This storage has <b>${remainingCount} active specimen(s)</b> that have not been requested for disposal.
                        </p>
                        <select id="relocateDestStorage" class="form-select form-select-sm mb-2">
                            <option value="">-- Select destination storage --</option>
                        </select>
                        <div id="relocateSlotInfo" class="alert alert-info text-start small border border-info mb-2" style="font-size: 0.8rem;">
                            Select a destination storage to view remaining empty slots.
                        </div>
                        <table id="relocateDayCompare" class="table table-sm table-bordered align-middle text-center mb-2" style="font-size: 0.78rem; width:100%;">
                            <thead class="table-light">
                                <tr>
                                    <th>Source (Sun–Sat)</th>
                                    <th>Destination Free Slots (Sun–Sat)</th>
                                    <th>Relocate</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <div class="mb-2">
                            <label class="form-label">Reason / Remark</label>
                            <textarea id="relocateReason" class="form-control form-control-sm" rows="2" placeholder="Enter reason for relocation..."></textarea>
                        </div>
                        <div class="alert alert-warning text-start small border border-warning mb-0" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>
                            Only specimens <b>not yet requested for disposal</b> will be relocated.
                            <b>Only ticked day rows will be relocated</b> — untick a day to leave its specimens in source.
                            Specimens are placed into destination containers with the <b>same day category (Sun-Sat)</b>.
                            If the selected destination has fewer free slots for a day, available slots will be filled first and you will be prompted to select the next destination; specimens without a matching day container remain in source.
                        </div>
                    </div>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Yes, Relocate',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#0d6efd',
                didOpen: () => {
                    const $sel     = $('#relocateDestStorage');
                    const $info    = $('#relocateSlotInfo');
                    const $compare = $('#relocateDayCompare');
                    $('#relocateReason').val(prefillReason);

                    // RBM-168: 3-column day comparison table (source samples | destination free slots | remaining checkbox)
                    // RBM-169: checkboxes default ticked when destination selected; ticked rows show whether that day's specimens fit
                    // RBM-197: hari tanpa spesimen tidak ditanda, supaya hari yang dinyahtanda pada batch
                    // sebelumnya tidak ikut dihantar semula. Label menyatakan sama ada spesimen hari itu muat atau tidak
                    const dayFitBadge = (src, remaining) => {
                        if (src === 0) return '<span class="text-muted">No specimens</span>';
                        if (remaining > 0) return `<span class="badge bg-warning text-dark">${remaining} will not fit</span>`;
                        return `<span class="badge bg-success">All ${src} will move</span>`;
                    };
                    const renderDayCompare = (dest) => {
                        const destByDay = (dest && dest.free_by_day) ? dest.free_by_day : null;
                        const hasDest   = !!destByDay;
                        let rows = '';
                        RELOCATE_DAY_LABELS.forEach((label, day) => {
                            const src  = parseInt(sourceByDay[day] ?? 0, 10) || 0;
                            const free = destByDay ? (parseInt(destByDay[day] ?? 0, 10) || 0) : null;
                            const remaining = destByDay ? Math.max(0, src - free) : 0;
                            const remainHtml = destByDay ? dayFitBadge(src, remaining) : '';
                            rows += `<tr>
                                <td>${label} — <b>${src}</b></td>
                                <td>${destByDay ? `${label} — <b>${free}</b>` : `${label} — <span class="text-muted">—</span>`}</td>
                                <td class="text-nowrap">
                                    <input type="checkbox" class="form-check-input relocate-day-check" value="${day}" data-source="${src}" data-remaining="${remaining}" ${(hasDest && src > 0) ? 'checked' : 'disabled'}>
                                    <span class="relocate-remain-text ms-1">${remainHtml}</span>
                                </td>
                            </tr>`;
                        });
                        $compare.find('tbody').html(rows);
                        $compare.find('.relocate-day-check').on('change', function() {
                            const $chk = $(this);
                            const $txt = $chk.siblings('.relocate-remain-text');
                            if ($chk.is(':checked')) {
                                $txt.html(dayFitBadge(parseInt($chk.data('source'), 10) || 0, parseInt($chk.data('remaining'), 10) || 0));
                            } else {
                                $txt.empty();
                            }
                        });
                    };

                    const updateSlotInfo = () => {
                        const destId = $sel.val();
                        if (!destId) {
                            $info.text('Select a destination storage to view remaining empty slots.');
                            renderDayCompare(null);
                            return;
                        }
                        const dest = destinations.find(d => parseInt(d.storage_id, 10) === parseInt(destId, 10));
                        if (!dest) {
                            $info.text('Select a destination storage to view remaining empty slots.');
                            renderDayCompare(null);
                            return;
                        }
                        $info.html(`Remaining empty slots on <b>${escapeHtml(dest.storage_name)}</b>: <b>${dest.free_slots}</b> (${dest.active_containers} active container(s), max 100 slots each).`);
                        renderDayCompare(dest);
                    };

                    renderDayCompare(null);
                    $sel.empty().append('<option value="">-- Select destination storage --</option>');
                    destinations.forEach(d => {
                        const free = parseInt(d.free_slots, 10) || 0;
                        const match = dayMatchCapacity(d, sourceByDay);
                        const disabled = (free === 0 || match === 0) ? 'disabled' : '';
                        $sel.append(`<option value="${parseInt(d.storage_id, 10)}" ${disabled}>${escapeHtml(d.storage_name)} (${escapeHtml(d.units_code)}) — ${free} slots free</option>`);
                    });

                    $sel.on('change', updateSlotInfo);

                    if (!$sel.find('option[value!=""]:not([disabled])').length) {
                        $sel.prop('disabled', true);
                        $info.html('<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>No destination available. This unit has no other <b>Active</b> storage with the same type, the same retention duration and free slots for these day(s). Add or activate a <b>backup storage</b> for this unit, with container boxes for the required days, then try again. See <b>Operations Guide</b>.');
                    } else {
                        updateSlotInfo();
                    }
                },
                preConfirm: () => {
                    const destId = $('#relocateDestStorage').val();
                    const reason = $('#relocateReason').val().trim();
                    const selectedDays = $('.relocate-day-check:checked').map(function() {
                        return parseInt(this.value, 10);
                    }).get();
                    if (!destId) {
                        Swal.showValidationMessage('Please select a destination storage with free slots.');
                        return false;
                    }
                    if (selectedDays.length === 0) {
                        Swal.showValidationMessage('Please tick at least one day to relocate.');
                        return false;
                    }
                    if (!reason) {
                        Swal.showValidationMessage('Reason is required.');
                        return false;
                    }
                    return { dest_id: destId, reason: reason, selected_days: selectedDays };
                }
            }).then(result => {
                if (!result.isConfirmed) {
                    if ((opts.totalRelocated || 0) > 0) {
                        Swal.fire(
                            'Relocation Paused',
                            `${opts.totalRelocated} specimen(s) relocated. ${remainingCount} specimen(s) still remain in ${escapeHtml(sourceName)}.`,
                            'info'
                        ).then(() => location.reload());
                    }
                    return;
                }

                const dataPayload = {
                    source_storage_id: sourceId,
                    dest_storage_id:   result.value.dest_id,
                    reason:            result.value.reason,
                    selected_days:     result.value.selected_days.join(',')
                };
                dataPayload['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                Swal.fire({
                    title: 'Relocating...',
                    text: 'Please wait while specimens are being moved.',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.post('<?= base_url("maintenance/relocateStorage") ?>', dataPayload, function(res) {
                    Swal.close();
                    if (!res.success) {
                        if ((opts.totalRelocated || 0) > 0) {
                            Swal.fire('Failed', `${escapeHtml(res.message)}<br><br>${opts.totalRelocated} specimen(s) were already relocated earlier. The page will reload to refresh current data.`, 'error')
                                .then(() => location.reload());
                            return;
                        }
                        Swal.fire('Failed', escapeHtml(res.message), 'error');
                        return;
                    }

                    const totalRelocated = (opts.totalRelocated || 0) + parseInt(res.relocated_count || 0, 10);
                    const remaining      = parseInt(res.remaining_count || 0, 10);

                    if (remaining > 0) {
                        const nextDestinations = res.destinations || [];
                        const nextSourceByDay = normalizeDayBreakdown(res.selected_by_day || res.source_by_day || []);
                        const hasCapacity = nextDestinations.some(d => dayMatchCapacity(d, nextSourceByDay) > 0);

                        Swal.fire({
                            title: 'Partially Relocated',
                            html: `<div class="text-start small">
                                <p class="mb-2"><b>${res.relocated_count}</b> specimen(s) relocated to the selected destination.</p>
                                <p class="mb-0"><b>${remaining}</b> specimen(s) still remaining in <b>${escapeHtml(sourceName)}</b>.</p>
                            </div>`,
                            icon: 'info',
                            confirmButtonText: hasCapacity ? 'Select Next Destination' : 'OK'
                        }).then(() => {
                            if (!hasCapacity) {
                                Swal.fire(
                                    'Incomplete Relocation',
                                    `${remaining} specimen(s) still remain, but no compatible destination storage has free slots for the remaining source day(s). Total relocated: ${totalRelocated}.`,
                                    'warning'
                                ).then(() => location.reload());
                                return;
                            }
                            openRelocateModal({
                                sourceId: sourceId,
                                sourceName: sourceName,
                                remainingCount: remaining,
                                reason: result.value.reason,
                                destinations: nextDestinations,
                                sourceByDay: res.selected_by_day || res.source_by_day,
                                totalRelocated: totalRelocated
                            });
                        });
                    } else {
                        Swal.fire(
                            'Success',
                            `Total ${totalRelocated} specimen(s) relocated from ${escapeHtml(sourceName)}. ${escapeHtml(res.message)}`,
                            'success'
                        ).then(() => location.reload());
                    }
                }).fail(function(xhr) {
                    Swal.close();
                    if ((opts.totalRelocated || 0) > 0) {
                        Swal.fire('Network Fault', `${opts.totalRelocated} specimen(s) were already relocated earlier. The page will reload to refresh current data.`, 'error')
                            .then(() => location.reload());
                        return;
                    }
                    handleMaintenanceAjaxFail(xhr, 'Server did not respond.');
                });
            });
        };

        $(document).on('click', '.btnRelocateStorage', function() {
            const btn        = $(this);
            if (btn.is(':disabled')) {
                return;
            }
            const sourceId   = btn.data('id');
            const sourceName = btn.data('name');
            const activeCnt  = parseInt(btn.data('active-count') || 0, 10);

            if (activeCnt === 0) {
                Swal.fire('No Active Specimens', 'This storage has no active specimens to relocate.', 'info');
                return;
            }

            openRelocateModal({
                sourceId: sourceId,
                sourceName: sourceName,
                remainingCount: activeCnt,
                reason: '',
                totalRelocated: 0
            });
        });

        // CONTAINERS Update Status
        $(document).on('click', '.btnUpdateContainer', function() {
            const row = $(this).closest('tr');
            const id = $(this).data('id');
            const status = $(this).data('status');
            const activeCount = parseInt($(this).data('active-count') || 0, 10);

            if (status === 2) {
                Swal.fire({
                    title: 'Set container to Inactive',
                    icon: activeCount > 0 ? 'warning' : undefined,
                    html: buildActiveSpecimenWarningHtml('container', activeCount, 'Inactive'),
                    input: 'text',
                    inputLabel: 'Reason Statement',
                    inputPlaceholder: 'Enter reason details...',
                    inputValidator: value => !value ? 'Reason data is required' : null,
                    showCancelButton: true,
                    confirmButtonText: 'Submit'
                }).then(result => {
                    if (result.isConfirmed) updateStatus('container', id, status, row, result.value);
                });
            } else {
                Swal.fire({
                    title: 'Set container to Active?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Enable'
                }).then(r => {
                    if (r.isConfirmed) updateStatus('container', id, status, row);
                });
            }
        });

        // EDIT CONTAINER — SweetAlert modal dengan data sedia ada
        const daysArrEdit = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $(document).on('click', '.btnEditContainer', function() {
            const btn        = $(this);
            const id         = btn.data('id');
            const storageName = btn.data('storage-name');
            const number     = btn.data('number');
            const label      = btn.data('label');
            const day        = parseInt(btn.data('day'));
            const duration   = parseInt(btn.data('duration'));
            const status     = parseInt(btn.data('status'));
            const remark     = btn.data('remark') || '';

            const durationOptions = [
                { val: 1, label: 'Chiller (7 days)' },
                { val: 4, label: 'Chiller (14 days)' },
                { val: 2, label: 'Freezer (14 days)' },
                { val: 3, label: 'Freezer (21 days)' },
                { val: 5, label: 'Custom Days' }
            ];
            const storageId = parseInt(btn.data('storage'), 10);
            const storageRecord = allStorages.find(s => parseInt(s.storage_id, 10) === storageId) || null;
            const effectiveDuration = storageRecord ? parseInt(storageRecord.duration_id, 10) : duration;

            Swal.fire({
                title: 'Edit Container',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Storage</label>
                        <input class="form-control mb-2" value="${storageName}" disabled>
                        <label class="form-label small fw-bold">Container Number (Box No.)</label>
                        <input id="ec_number" type="number" class="form-control mb-2" value="${number}" min="1">
                        <label class="form-label small fw-bold">Container Label</label>
                        <input id="ec_label" class="form-control mb-2" value="${label}">
                        <label class="form-label small fw-bold">Day</label>
                        <select id="ec_day" class="form-select mb-2">
                            ${daysArrEdit.map((d, i) => `<option value="${i}" ${i === day ? 'selected' : ''}>${d}</option>`).join('')}
                        </select>
                        <label class="form-label small fw-bold">Duration</label>
                        <select id="ec_duration" class="form-select mb-2" disabled>
                            ${durationOptions.map(d => `<option value="${d.val}" ${d.val === effectiveDuration ? 'selected' : ''}>${d.label}</option>`).join('')}
                        </select>
                        <label class="form-label small fw-bold">Status</label>
                        <select id="ec_status" class="form-select mb-2">
                            <option value="1" ${status === 1 ? 'selected' : ''}>Active</option>
                            <option value="2" ${status === 2 ? 'selected' : ''}>Inactive</option>
                            <option value="3" ${status === 3 ? 'selected' : ''}>Maintenance</option>
                        </select>
                        <label class="form-label small fw-bold">Remark</label>
                        <textarea id="ec_remark" class="form-control" rows="2">${remark}</textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Save Changes',
                focusConfirm: false,
                preConfirm: () => {
                    const newNumber  = $('#ec_number').val().trim();
                    const newLabel   = $('#ec_label').val().trim();
                    const newDay     = $('#ec_day').val();
                    const newDuration = $('#ec_duration').val();
                    const newStatus  = $('#ec_status').val();
                    const newRemark  = $('#ec_remark').val().trim();

                    if (!newNumber) return Swal.showValidationMessage('Container number is required');
                    if (!newLabel)  return Swal.showValidationMessage('Container label is required');

                    return { container_number: newNumber, container_label: newLabel, container_day: newDay, duration_id: newDuration, status: newStatus, remark: newRemark };
                }
            }).then(result => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/updateContainer") ?>/' + id, postData, function(res) {
                        if (res.success) {
                            Swal.fire('Updated', res.message || 'Container updated successfully.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to update container.', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Network error during save.'));
                }
            });
        });

        // ADD UNIT Modal Popup Widget
        $(document).on('click', '#btnAddUnit', function() {
            Swal.fire({
                title: 'Add New Unit',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Unit Code</label>
                        <input id="sw_units_code" class="form-control text-uppercase mb-2" placeholder="e.g. LAB-01">
                        <label class="form-label small fw-bold">Unit Name</label>
                        <input id="sw_units_name" class="form-control mb-2" placeholder="e.g. Microbiology Section">
                        <div class="form-check form-switch my-2">
                            <input class="form-check-input" type="checkbox" id="sw_units_status" checked>
                            <label class="form-check-label small" for="sw_units_status">Default Active Status</label>
                        </div>
                        <label class="form-label small fw-bold">Remark</label>
                        <textarea id="sw_remark" class="form-control" rows="2" placeholder="Optional parameters details..."></textarea>
                    </div>
                `,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Add Unit',
                preConfirm: () => {
                    const code = $('#sw_units_code').val().toUpperCase().trim();
                    const name = $('#sw_units_name').val().trim();
                    const status = $('#sw_units_status').prop('checked') ? 1 : 2;
                    const remark = $('#sw_remark').val().trim();

                    if (!code) return Swal.showValidationMessage('Unit Code is required');
                    if (!name) return Swal.showValidationMessage('Unit Name is required');

                    return { units_code: code, units_name: name, status: status, remark: remark };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/createUnit") ?>', postData, function(res) {
                        if (res.success) {
                            Swal.fire('Success', 'New unit added successfully.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to add unit', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Failed to save record arrays.'));
                }
            });
        });

        // EDIT UNIT Modal Popup Widget
        $(document).on('click', '.btnEditUnit', function() {
            const id = $(this).data('id');
            const code = $(this).data('code') || '';
            const name = $(this).data('name') || '';
            const status = parseInt($(this).data('status')) || 1;
            const remark = $(this).data('remark') || '';

            const escapeHtml = str => $('<div>').text(str).html();

            Swal.fire({
                title: 'Edit Unit',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Unit Code</label>
                        <input id="sw_edit_units_code" class="form-control text-uppercase mb-2" value="${escapeHtml(code)}" placeholder="e.g. LAB-01">
                        <label class="form-label small fw-bold">Unit Name</label>
                        <input id="sw_edit_units_name" class="form-control mb-2" value="${escapeHtml(name)}" placeholder="e.g. Microbiology Section">
                        <div class="form-check form-switch my-2">
                            <input class="form-check-input" type="checkbox" id="sw_edit_units_status" ${status === 1 ? 'checked' : ''}>
                            <label class="form-check-label small" for="sw_edit_units_status">Active Status</label>
                        </div>
                        <label class="form-label small fw-bold">Remark</label>
                        <textarea id="sw_edit_remark" class="form-control" rows="2" placeholder="Optional parameters details...">${escapeHtml(remark)}</textarea>
                    </div>
                `,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save me-1"></i> Save Changes',
                confirmButtonColor: '#0d6efd',
                preConfirm: () => {
                    const newCode = $('#sw_edit_units_code').val().toUpperCase().trim();
                    const newName = $('#sw_edit_units_name').val().trim();
                    const newStatus = $('#sw_edit_units_status').prop('checked') ? 1 : 2;
                    const newRemark = $('#sw_edit_remark').val().trim();

                    if (!newCode) return Swal.showValidationMessage('Unit Code is required');
                    if (!newName) return Swal.showValidationMessage('Unit Name is required');

                    return { units_code: newCode, units_name: newName, status: newStatus, remark: newRemark };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/updateUnit") ?>/' + id, postData, function(res) {
                        if (res.success) {
                            Swal.fire('Success', res.message || 'Unit updated successfully.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to update unit', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Failed to save record arrays.'));
                }
            });
        });

        // ====================================================================
        // 🌟 KEMASKINI: MODUL ADD STORAGE (DITUKAR KEPADA FRETEXT INPUT)
        // ====================================================================
        $(document).on('click', '#btnAddStorage', function() {
            const units = <?= json_encode(array_column($units, 'units_code')) ?>;

            Swal.fire({
                title: 'Add New Storage Equipment',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Linked Unit Scope Code</label>
                        <select id="sw_units_code" class="form-select mb-2">
                            <option value="">-- Choose Unit Workspace --</option>
                            ${units.map(u => `<option value="${u}">${u}</option>`).join('')}
                        </select>

                        <label class="form-label small fw-bold">Retention Lifespan Profile Duration</label>
                        <select id="sw_duration_id" class="form-select mb-2">
                            <option value="">-- Select Duration --</option>
                            <option value="1">Chiller (7 days)</option>
                            <option value="4">Chiller (14 days)</option>
                            <option value="2">Freezer (14 days)</option>
                            <option value="3">Freezer (21 days)</option>
                            <option value="5">Custom Days</option>
                        </select>

                        <label class="form-label small fw-bold">System Device Type Classification</label>
                        <select id="sw_storage_type" class="form-select mb-2">
                            <option value="">-- Select Class --</option>
                            <option value="Chiller">Chiller</option>
                            <option value="Freezer">Freezer</option>
                        </select>

                        <label class="form-label small fw-bold">Storage Identifier Title (Freetext)</label>
                        <input id="sw_storage_name" class="form-control mb-2" placeholder="Sila taip nama/tag storan kustom di sini..." autocomplete="off">

                        <label class="form-label small fw-bold">Remarks</label>
                        <textarea id="sw_remark" class="form-control" rows="2" placeholder="Optional descriptions logs..."></textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Add Storage Asset',
                focusConfirm: false,
                willOpen: () => {
                    const durationSelect = document.getElementById('sw_duration_id');
                    const typeSelect = document.getElementById('sw_storage_type');

                    // ✔️ Kekalkan logik auto-select gred peranti pintar sahaja tanpa mengganggu kotak teks tajuk
                    durationSelect.addEventListener('change', () => {
                        const d = parseInt(durationSelect.value);
                        if (d === 1 || d === 4) {
                            typeSelect.value = 'Chiller';
                            typeSelect.querySelector('option[value="Chiller"]').disabled = false;
                            typeSelect.querySelector('option[value="Freezer"]').disabled = true;
                        } else if (d === 2 || d === 3) {
                            typeSelect.value = 'Freezer';
                            typeSelect.querySelector('option[value="Chiller"]').disabled = true;
                            typeSelect.querySelector('option[value="Freezer"]').disabled = false;
                        } else {
                            typeSelect.value = '';
                            typeSelect.querySelector('option[value="Chiller"]').disabled = false;
                            typeSelect.querySelector('option[value="Freezer"]').disabled = false;
                        }
                    });
                },
                preConfirm: () => {
                    const units_code = $('#sw_units_code').val();
                    const duration_id = $('#sw_duration_id').val();
                    const storage_type = $('#sw_storage_type').val();
                    const storage_name = $('#sw_storage_name').val().trim(); // Tangkap nilai yang ditaip pengguna
                    const remark = $('#sw_remark').val().trim();

                    if (!units_code) return Swal.showValidationMessage('Unit Code context is required');
                    if (!duration_id) return Swal.showValidationMessage('Duration setting selection is required');
                    if (!storage_type) return Swal.showValidationMessage('Storage Type field classification missing');
                    if (!storage_name) return Swal.showValidationMessage('Storage Identifier Title cannot be empty');

                    return { units_code, duration_id, storage_type, storage_name, remark };
                }
            }).then(result => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/createStorage") ?>', postData, function(res) {
                        if (res.success) {
                            Swal.fire('Success', 'Storage unit recorded smoothly.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to add storage asset data.', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Communication sync fail.'));
                }
            });
        });

        // EDIT STORAGE Modal Popup Widget
        $(document).on('click', '.btnEditStorage', function() {
            const id = $(this).data('id');
            const unitCode = $(this).data('unit') || '';
            const name = $(this).data('name') || '';
            const durationId = parseInt($(this).data('duration')) || 1;
            const storageType = $(this).data('type') || 'Chiller';
            const status = parseInt($(this).data('status')) || 1;
            const remark = $(this).data('remark') || '';

            const units = <?= json_encode(array_column($units, 'units_code')) ?>;
            const escapeHtml = str => $('<div>').text(str).html();

            Swal.fire({
                title: 'Edit Storage Equipment',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Linked Unit Scope Code</label>
                        <select id="sw_edit_storage_units_code" class="form-select mb-2">
                            <option value="">-- Choose Unit Workspace --</option>
                            ${units.map(u => `<option value="${u}" ${u === unitCode ? 'selected' : ''}>${u}</option>`).join('')}
                        </select>

                        <label class="form-label small fw-bold">Retention Lifespan Profile Duration</label>
                        <select id="sw_edit_storage_duration_id" class="form-select mb-2">
                            <option value="1" ${durationId === 1 ? 'selected' : ''}>Chiller (7 days)</option>
                            <option value="4" ${durationId === 4 ? 'selected' : ''}>Chiller (14 days)</option>
                            <option value="2" ${durationId === 2 ? 'selected' : ''}>Freezer (14 days)</option>
                            <option value="3" ${durationId === 3 ? 'selected' : ''}>Freezer (21 days)</option>
                            <option value="5" ${durationId === 5 ? 'selected' : ''}>Custom Days</option>
                        </select>

                        <label class="form-label small fw-bold">System Device Type Classification</label>
                        <select id="sw_edit_storage_type" class="form-select mb-2">
                            <option value="Chiller" ${storageType === 'Chiller' ? 'selected' : ''}>Chiller</option>
                            <option value="Freezer" ${storageType === 'Freezer' ? 'selected' : ''}>Freezer</option>
                        </select>

                        <label class="form-label small fw-bold">Storage Identifier Title (Freetext)</label>
                        <input id="sw_edit_storage_name" class="form-control mb-2" value="${escapeHtml(name)}" placeholder="Sila taip nama/tag storan kustom di sini..." autocomplete="off">

                        <label class="form-label small fw-bold">Status</label>
                        <select id="sw_edit_storage_status" class="form-select mb-2">
                            <option value="1" ${status === 1 ? 'selected' : ''}>Active</option>
                            <option value="2" ${status === 2 ? 'selected' : ''}>Inactive</option>
                            <option value="3" ${status === 3 ? 'selected' : ''}>Maintenance</option>
                        </select>

                        <label class="form-label small fw-bold">Remarks</label>
                        <textarea id="sw_edit_storage_remark" class="form-control" rows="2" placeholder="Optional descriptions logs...">${escapeHtml(remark)}</textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save me-1"></i> Save Changes',
                confirmButtonColor: '#0d6efd',
                focusConfirm: false,
                willOpen: () => {
                    const durationSelect = document.getElementById('sw_edit_storage_duration_id');
                    const typeSelect = document.getElementById('sw_edit_storage_type');

                    const syncType = () => {
                        const d = parseInt(durationSelect.value);
                        if (d === 1 || d === 4) {
                            typeSelect.value = 'Chiller';
                            typeSelect.querySelector('option[value="Chiller"]').disabled = false;
                            typeSelect.querySelector('option[value="Freezer"]').disabled = true;
                        } else if (d === 2 || d === 3) {
                            typeSelect.value = 'Freezer';
                            typeSelect.querySelector('option[value="Chiller"]').disabled = true;
                            typeSelect.querySelector('option[value="Freezer"]').disabled = false;
                        }
                    };

                    syncType();
                    durationSelect.addEventListener('change', syncType);
                },
                preConfirm: () => {
                    const newUnitsCode = $('#sw_edit_storage_units_code').val();
                    const newDurationId = $('#sw_edit_storage_duration_id').val();
                    const newStorageType = $('#sw_edit_storage_type').val();
                    const newStorageName = $('#sw_edit_storage_name').val().trim();
                    const newStatus = $('#sw_edit_storage_status').val();
                    const newRemark = $('#sw_edit_storage_remark').val().trim();

                    if (!newUnitsCode) return Swal.showValidationMessage('Unit Code context is required');
                    if (!newDurationId) return Swal.showValidationMessage('Duration setting selection is required');
                    if (!newStorageType) return Swal.showValidationMessage('Storage Type field classification missing');
                    if (!newStorageName) return Swal.showValidationMessage('Storage Identifier Title cannot be empty');

                    return {
                        units_code: newUnitsCode,
                        duration_id: newDurationId,
                        storage_type: newStorageType,
                        storage_name: newStorageName,
                        status: newStatus,
                        remark: newRemark
                    };
                }
            }).then(result => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/updateStorage") ?>/' + id, postData, function(res) {
                        if (res.success) {
                            Swal.fire('Success', res.message || 'Storage updated successfully.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to update storage', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Failed to save record arrays.'));
                }
            });
        });

        // ADD NEW CONTAINER BOX ELEMENT
        const nextContainerNumberUrl = '<?= base_url("maintenance/nextContainerNumber") ?>';

        $(document).on('click', '#btnAddContainer', function() {
            const storages = <?= json_encode($storages) ?>;
            const daysArr = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

            Swal.fire({
                title: 'Add New Slot Box Container',
                html: `
                    <div class="text-start">
                        <label class="form-label small fw-bold">Target Parent Storage Facility</label>
                        <select id="sw_storage_id" class="form-select mb-2">
                            <option value="">-- Choose Equipment Facility --</option>
                            ${storages.map(s => `<option value="${s.storage_id}" data-duration="${s.duration_id}">${s.storage_name} (${s.units_code})</option>`).join('')}
                        </select>
                        <label class="form-label small fw-bold">Retention Lifespan Profile Duration</label>
                        <select id="sw_duration_id" class="form-select mb-2">
                            <option value="">-- Selection Duration --</option>
                            <option value="1">Chiller (7 days)</option>
                            <option value="4">Chiller (14 days)</option>
                            <option value="2">Freezer (14 days)</option>
                            <option value="3">Freezer (21 days)</option>
                            <option value="5">Custom Days</option>
                        </select>
                        <label class="form-label small fw-bold">Unique Container Integer Numeric Value</label>
                        <input id="sw_container_number" type="number" class="form-control mb-1" placeholder="e.g. 5" min="1">
                        <div id="sw_container_hint" class="text-muted small mb-2" style="min-height:18px;"></div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">Active Allocation Schedule Assignment Days</label>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnToggleAllDays" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-check-double me-1"></i>Tick All
                            </button>
                        </div>
                        <div id="sw_container_day" class="p-2 border rounded bg-light row mx-0" style="max-height: 140px; overflow-y: auto;">
                            ${daysArr.map((d, i) => `
                                <div class="form-check col-6 mb-1">
                                    <input type="checkbox" id="day_${i}" value="${i}" class="form-check-input sw_day">
                                    <label class="form-check-label small" for="day_${i}">${d}</label>
                                </div>
                            `).join('')}
                        </div>
                        <div class="form-check form-switch my-2">
                            <input class="form-check-input" type="checkbox" id="sw_container_status" checked>
                            <label class="form-check-label small" for="sw_container_status">Default Active Workspace Profile</label>
                        </div>
                        <label class="form-label small fw-bold">Remarks Description Context</label>
                        <textarea id="sw_remark" class="form-control" rows="2" placeholder="Optional comments parameter settings..."></textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Add Container Box',
                focusConfirm: false,
                willOpen: () => {
                    const storageSelect = document.getElementById('sw_storage_id');
                    const durationSelect = document.getElementById('sw_duration_id');

                    const syncToggleDaysBtn = () => {
                        const allChecked = $('.sw_day').length > 0 && $('.sw_day:checked').length === $('.sw_day').length;
                        const $btn = $('#btnToggleAllDays');
                        if (allChecked) {
                            $btn.html('<i class="fa-solid fa-xmark me-1"></i>Untick All')
                                .removeClass('btn-outline-primary').addClass('btn-outline-secondary');
                        } else {
                            $btn.html('<i class="fa-solid fa-check-double me-1"></i>Tick All')
                                .removeClass('btn-outline-secondary').addClass('btn-outline-primary');
                        }
                    };

                    $('#btnToggleAllDays').on('click', function() {
                        const allChecked = $('.sw_day:checked').length === $('.sw_day').length;
                        $('.sw_day').prop('checked', !allChecked);
                        syncToggleDaysBtn();
                    });

                    $('.sw_day').on('change', syncToggleDaysBtn);

                    storageSelect.addEventListener('change', () => {
                        const opt = storageSelect.options[storageSelect.selectedIndex];
                        const d = opt.getAttribute('data-duration');
                        if (d) durationSelect.value = d;

                        // Auto-suggest nombor container seterusnya
                        const storageId = storageSelect.value;
                        const $hint     = $('#sw_container_hint');
                        const $input    = $('#sw_container_number');

                        if (storageId) {
                            $hint.html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Checking...');
                            $.getJSON(nextContainerNumberUrl + '/' + storageId, function(res) {
                                if (res && res.next) {
                                    $input.val(res.next);
                                    $hint.html('<i class="fa-solid fa-lightbulb text-warning me-1"></i> Suggested: <b>' + res.next + '</b> (based on existing containers — you may change this)');
                                }
                            }).fail(function() {
                                $hint.html('<span class="text-danger">Could not fetch suggestion.</span>');
                            });
                        } else {
                            $input.val('');
                            $hint.html('');
                        }
                    });
                },
                preConfirm: () => {
                    const storage_id = $('#sw_storage_id').val();
                    const duration_id = $('#sw_duration_id').val();
                    const container_number = $('#sw_container_number').val().trim();
                    const container_day = $('.sw_day:checked').map(function() { return this.value; }).get();
                    const status = $('#sw_container_status').prop('checked') ? 1 : 2;
                    const remark = $('#sw_remark').val().trim();

                    if (!storage_id) return Swal.showValidationMessage('Storage selection is necessary');
                    if (!duration_id) return Swal.showValidationMessage('Duration mapping profile missing');
                    if (!container_number) return Swal.showValidationMessage('Container tracking number parameter required');
                    if (container_day.length === 0) return Swal.showValidationMessage('Select at least one schedule target weekday option');

                    return { storage_id, duration_id, container_number, container_day, status, remark };
                }
            }).then(result => {
                if (result.isConfirmed) {
                    const postData = { ...result.value };
                    postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

                    $.post('<?= base_url("maintenance/createContainer") ?>', postData, function(res) {
                        if (res.success) {
                            Swal.fire('Success', 'Container system registered.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error', res.message || 'Failed to map container box context.', 'error');
                        }
                    }).fail((xhr) => handleMaintenanceAjaxFail(xhr, 'Communication synchronization pipeline fail.'));
                }
            });
        });
    });

    function showMaintenanceOperationsGuide() {
        Swal.fire({
            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-screwdriver-wrench text-primary me-2"></i>Equipment Maintenance Panel</div>',
            html: `
            <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                <p class="mb-3">Welcome to the asset reliability terminal workspace. Use this panel to configure Units, Storages, and Container Boxes:</p>

                <div class="p-3 bg-light border border-primary rounded mb-3">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-calendar-plus text-primary mt-1"></i>
                        <div>
                            <strong class="text-dark">Custom Days Sample Profile (CR-05):</strong>
                            <div class="small text-muted">
                                To enable flexible retention dates, set a Storage or Container's <b>Duration</b> to <span class="badge bg-info text-dark">Custom Days</span> (supports both Chiller &amp; Freezer). When selected in <b>New Entry</b>, technicians can pick any <b>Target Disposal Date</b>. <i>(Tip: Create a dedicated container box for Custom Days rather than mixing with 7/14/21-day routine boxes.)</i>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mb-2 text-dark fw-semibold small">Operational Actions:</p>
                <div class="d-flex flex-column gap-2 mb-3 small text-muted">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-circle-exclamation text-warning mt-1" style="width: 16px;"></i>
                        <div><strong>Toggle Asset Status:</strong> Switch equipment nodes to <i>"Under Maintenance"</i> or <i>"Inactive"</i> to lock out new registrations during servicing. If active samples remain inside, a warning count will appear before confirming.</div>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-check-double text-primary mt-1" style="width: 16px;"></i>
                        <div><strong>Quick Container Setup:</strong> Use the <b>Tick All / Untick All</b> toggle when adding new containers to assign all 7 days in one click.</div>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-bell text-danger mt-1" style="width: 16px;"></i>
                        <div><strong>Active Sample Visibility:</strong> Occupied containers set to Maintenance/Inactive remain visible in <b>List &amp; Containers</b> and continue aging normally for disposal.</div>
                    </div>
                </div>
                <div class="p-2 bg-light border rounded border-warning text-muted small">
                    <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> 
                    <strong>Notice:</strong> Changing equipment flags to active status immediately makes its container boxes available on the New Entry registration screen.
                </div>

                <div class="p-2 bg-light border border-info rounded mb-3">
                    <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-arrow-right text-info me-1"></i> Sample Relocation Before Storage Lock:</div>
                    <div class="small mt-1">
                        <div class="p-2 mb-2 bg-white border border-warning rounded">
                            <div class="text-dark fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Only one storage in your unit? Add a backup storage now.</div>
                            <div class="mb-1">Specimens can only be relocated within the same unit. If your unit has only <b>one</b> Active storage of a type and duration, there is nowhere to move its specimens when it fails. The <b>Superuser</b> of the unit must add a backup storage in advance:</div>
                            <ol class="mb-1 ps-3">
                                <li><b>Storages</b> tab → <b>Add New Storage</b>. Choose <b>your own unit</b> and the <b>same type and duration</b> as the main storage (e.g. Chiller 7 days → Chiller 7 days). Use a clear name, e.g. "Chiller B - Backup".</li>
                                <li><b>Containers</b> tab → <b>Add New Container</b>. Choose the backup storage, click <b>Tick All</b> for all 7 days, and keep <b>Default Active Workspace Profile</b> ON.</li>
                                <li>Repeat step 2 until the backup has the <b>same number of boxes</b> as the main storage. Each box holds 100 specimens per day.</li>
                                <li>Back in the <b>Storages</b> tab, set the backup storage to <b>Inactive</b> right away. A new storage starts as Active and would appear in New Entry. Leave its containers Active.</li>
                            </ol>
                            <div class="text-dark fw-bold">When the main storage fails:</div>
                            <ol class="mb-1 ps-3">
                                <li>Set the backup storage to <b>Active</b>.</li>
                                <li>Click <b>Relocate</b> on the faulty storage and select the backup storage.</li>
                                <li>Set the faulty storage to <b>Maintenance</b>.</li>
                            </ol>
                            <i>No spare fridge? Use a shelf in another unit's fridge, but register it here under your own unit so that the specimens stay in your unit's records.</i>
                        </div>
                        • <b>Relocate button:</b> Click <b>Relocate</b> on the storage row to move its active specimens before setting it to Inactive/Maintenance.<br>
                        • <b>Who can relocate:</b> Superusers, for storages in their own unit(s). Admin approval is not needed.<br>
                        • <b>Eligible specimens:</b> Only <b>Active</b> specimens that have <b>NOT</b> been requested for disposal can be relocated.<br>
                        • <b>Destination:</b> Must be <b>Active</b>, in the <b>same unit</b>, with the <b>same type and duration</b>. Relocation to another unit is not allowed.<br>
                        • <b>Already requested:</b> Specimens with an existing disposal request cannot be relocated — complete or cancel the disposal request first.<br>
                        • <b>Reason required:</b> A reason/remark must be entered for audit logging before relocation proceeds.<br>
                        • <b>Result:</b> Specimens are moved to free slots in container boxes of the <b>same day (Sun-Sat)</b> in the destination storage, and the action is recorded in the system audit log.
                    </div>
                </div>
            </div>
        `,
            width: '520px',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Got It <i class="fa-solid fa-check ms-1" style="font-size: 11px;"></i>',
            customClass: { popup: 'shadow-lg border-0 rounded-3', actions: 'mt-1' }
        });
    }

    $(document).ready(function() {
        // GUIDELINES INTRO ALERT SCOPE LOOP
        if (!sessionStorage.getItem('maintenance_guide_shown')) {
            sessionStorage.setItem('maintenance_guide_shown', 'true');
            showMaintenanceOperationsGuide();
        }

        $(document).on('click', '#btnShowMaintenanceGuide', function() {
            showMaintenanceOperationsGuide();
        });
    });
</script>

<?= $this->endSection() ?>