<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('js/vendor/datatables/1.13.6/dataTables.bootstrap5.min.css') ?>">

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Audit Trail Log</h1>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url('maintenance') ?>">Maintenance</a></li>
                        <li class="breadcrumb-item active">Audit Trail Log</li>
                    </ol>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowAuditTrailGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-white py-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-secondary mb-1">Module</label>
                            <select id="filterModule" class="form-select form-select-sm">
                                <option value="ALL">All Modules</option>
                                <option value="SPECIMEN">Specimen Registration &amp; Cancel</option>
                                <option value="DISPOSAL">Disposal Operations</option>
                                <option value="USER">Users &amp; Roles</option>
                                <option value="MAINTENANCE">Equipment Maintenance</option>
                                <option value="AUTH">Authentication / Session</option>
                                <option value="PROFILE">Profile / Avatar</option>
                                <option value="SYSTEM">System / Maintenance Mode</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-secondary mb-1">From Date</label>
                            <input type="date" id="filterStartDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-secondary mb-1">To Date</label>
                            <input type="date" id="filterEndDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-5 d-flex gap-2">
                            <button type="button" class="btn btn-primary btn-sm px-3" id="btnApplyAuditFilter">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="btnResetAuditFilter">
                                <i class="fa-solid fa-rotate-left me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table id="auditTrailTable" class="table table-striped table-bordered align-middle w-100 small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 145px;">Timestamp</th>
                                    <th style="width: 110px;">Module</th>
                                    <th style="width: 145px;">Action</th>
                                    <th style="width: 115px;">Target</th>
                                    <th>Description</th>
                                    <th style="width: 140px;">Performed By</th>
                                    <th style="width: 90px;">Role</th>
                                    <th style="width: 110px;">IP Address</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="<?= base_url('js/vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
<script>
    function showAuditTrailGuide() {
        Swal.fire({
            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Audit Trail Log Guide</div>',
            html: `
                <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                    <div class="p-2 bg-light border border-primary rounded mb-2 small text-muted">
                        <i class="fa-solid fa-shield-halved text-primary me-1"></i>
                        <strong class="text-dark">Centralized Activity Tracking:</strong> Records all key operations across <b>Specimen</b>, <b>Disposal</b>, <b>Users</b>, <b>Maintenance</b>, <b>Auth</b>, and <b>System Settings</b>.
                    </div>
                    <div class="p-2 bg-light border rounded mb-2 small text-muted">
                        <i class="fa-solid fa-filter text-success me-1"></i>
                        <strong class="text-dark">Filter &amp; Search:</strong> Narrow records by <b>Module</b>, <b>Date Range</b>, or search by operator, barcode, or IP address.
                    </div>
                    <div class="p-2 bg-light border rounded small text-muted">
                        <i class="fa-solid fa-database text-warning me-1"></i>
                        <strong class="text-dark">Preserved Module Logs:</strong> Existing disposal &amp; cancellation audit reports in <b>Centralized Reports</b> remain intact.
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
        if (!sessionStorage.getItem('audit_trail_guide_shown')) {
            sessionStorage.setItem('audit_trail_guide_shown', 'true');
            showAuditTrailGuide();
        }

        const moduleColors = {
            SPECIMEN: 'bg-primary',
            DISPOSAL: 'bg-danger',
            USER: 'bg-info text-dark',
            MAINTENANCE: 'bg-warning text-dark',
            AUTH: 'bg-secondary',
            PROFILE: 'bg-dark',
            SYSTEM: 'bg-success'
        };

        const table = $('#auditTrailTable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            order: [[0, 'desc']],
            ajax: {
                url: "<?= base_url('admin/audit-trail/ajax') ?>",
                type: "POST",
                data: function(d) {
                    d.module = $('#filterModule').val();
                    d.start_date = $('#filterStartDate').val();
                    d.end_date = $('#filterEndDate').val();
                }
            },
            columns: [
                { data: 'created_at', orderable: false },
                {
                    data: 'module',
                    orderable: false,
                    render: function(val) {
                        const cls = moduleColors[val] || 'bg-secondary';
                        return `<span class="badge ${cls}">${$('<div>').text(val).html()}</span>`;
                    }
                },
                {
                    data: 'action',
                    orderable: false,
                    render: function(val) {
                        return `<span class="badge bg-light text-dark border">${$('<div>').text(val).html()}</span>`;
                    }
                },
                { data: 'target_id', orderable: false },
                { data: 'description', orderable: false },
                { data: 'performed_by', orderable: false, className: 'fw-semibold' },
                { data: 'user_role', orderable: false },
                { data: 'ip_address', orderable: false, className: 'font-monospace' }
            ]
        });

        $('#btnApplyAuditFilter').on('click', function() {
            table.ajax.reload();
        });

        $('#btnResetAuditFilter').on('click', function() {
            $('#filterModule').val('ALL');
            $('#filterStartDate').val('');
            $('#filterEndDate').val('');
            table.ajax.reload();
        });
    });

    $(document).on('click', '#btnShowAuditTrailGuide', function() {
        showAuditTrailGuide();
    });
</script>

<?= $this->endSection() ?>
