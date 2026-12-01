<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Maintenance Mode</h1>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Settings</li>
                    </ol>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowMaintenanceModeGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success border-0 shadow-sm mb-3">
                    <i class="fa-solid fa-circle-check me-2"></i><?= session()->getFlashdata('success') ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-3">
                    <i class="fa-solid fa-circle-xmark me-2"></i><?= session()->getFlashdata('error') ?>
                </div>
            <?php endif; ?>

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

            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
                    <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="tab-maintenance-btn" data-bs-toggle="tab" data-bs-target="#tab-maintenance" type="button" role="tab" aria-controls="tab-maintenance" aria-selected="true">
                                <i class="fa-solid fa-screwdriver-wrench text-warning me-2"></i>Maintenance Mode
                                <?php if (isset($maintenance_active) && (int)$maintenance_active === 1): ?>
                                    <span class="badge bg-danger rounded-pill ms-1">ACTIVE</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill ms-1">INACTIVE</span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="settingsTabsContent">
                        <div class="tab-pane fade show active" id="tab-maintenance" role="tabpanel" aria-labelledby="tab-maintenance-btn">
                            
                            <div class="row g-4">
                                <div class="col-lg-7 col-xl-7">
                                    <form action="<?= base_url('admin/saveSettings') ?>" method="POST" id="maintenanceForm">
                                        <?= csrf_field() ?>

                                        <div class="p-3 bg-white rounded-3 border mb-4 d-flex align-items-start justify-content-between gap-3 shadow-xs">
                                            <div style="max-width: 80%;">
                                                <label class="form-check-label fw-bold text-dark d-block mb-1" for="maintenanceModeSwitch" style="cursor: pointer;">
                                                    Activate Global Maintenance Mode
                                                </label>
                                                <div class="form-text text-muted small" style="line-height: 1.4;">
                                                    Enabling this parameter will lock down the specimen workspace terminal and safely block all non-admin operational data traffic instantly.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch pt-1">
                                                <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenanceModeSwitch" value="1"
                                                    style="width: 2.8em; height: 1.5em; cursor: pointer;"
                                                    <?= (isset($maintenance_active) && (int)$maintenance_active === 1) ? 'checked' : '' ?>>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <label class="form-label small fw-bold text-secondary mb-0">
                                                    <i class="fa-solid fa-pen-to-square me-1"></i>Custom Maintenance Reason Statement
                                                </label>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-reason-preset" style="font-size: 0.75rem;"
                                                        data-preset="Scheduled system upgrade and performance optimization is currently underway. Normal operations will resume shortly.">
                                                        Server Update
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-reason-preset" style="font-size: 0.75rem;"
                                                        data-preset="Routine database backup and indexing maintenance is in progress. Thank you for your patience.">
                                                        DB Maintenance
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-reason-preset" style="font-size: 0.75rem;"
                                                        data-preset="Emergency system hotfix deployment is currently in progress. Please check back in a few minutes.">
                                                        Emergency Fix
                                                    </button>
                                                </div>
                                            </div>
                                            <textarea name="maintenance_reason" id="maintenanceReasonInput" class="form-control rounded-3 p-3 text-dark font-monospace" rows="3"
                                                placeholder="Enter planned maintenance statement message for staff visibility..."
                                                style="font-size: 0.9rem; border-color: #ced4da;"><?= esc($current_reason ?? '') ?></textarea>
                                            <div class="form-text text-muted small mt-1">This text will be dynamically injected into the dark template viewed by standard users during runtime lockouts.</div>
                                        </div>

                                        <div class="border-top pt-3">
                                            <button type="submit" class="btn btn-primary px-4 rounded-3 shadow-sm btn-sm fw-semibold">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <div class="col-lg-5 col-xl-5">
                                    <div class="small fw-bold text-secondary mb-2">
                                        <i class="fa-solid fa-eye me-1 text-primary"></i>Live Lockout Page Preview
                                    </div>
                                    <div class="rounded-3 p-4 text-white shadow-sm" style="background: #2d2d2d; border-top: 4px solid #ffc107;">
                                        <div class="text-center mb-2">
                                            <i class="fa-solid fa-screwdriver-wrench text-warning fa-2x"></i>
                                        </div>
                                        <div class="text-center mb-2">
                                            <span class="badge" id="previewStatusBadge" style="background: <?= (isset($maintenance_active) && (int)$maintenance_active === 1) ? '#dc3545' : '#6c757d' ?>; letter-spacing: 1px;">
                                                <?= (isset($maintenance_active) && (int)$maintenance_active === 1) ? 'SYSTEM LOCKDOWN' : 'PREVIEW (INACTIVE)' ?>
                                            </span>
                                        </div>
                                        <h5 class="fw-bold text-warning text-center mb-2">Maintenance Mode Active</h5>
                                        <p class="small mb-2" style="color: #ccc; font-size: 0.8rem;">
                                            The i-DAM system is currently being updated by the Hospital Administrator for matrix optimization purposes.
                                        </p>
                                        <div class="p-3 rounded-end mb-2 fst-italic" style="background: #1e1e1e; border-left: 4px solid #00bcd4; color: #e0e0e0; font-size: 0.82rem;">
                                            <i class="fa-solid fa-quote-left me-1" style="color: #00bcd4;"></i>
                                            <span id="previewReasonText"><?= esc(!empty($current_reason) ? $current_reason : 'Enter a maintenance reason statement to preview it here...') ?></span>
                                        </div>
                                        <div class="text-center pt-2 border-top border-secondary" style="font-size: 0.75rem; color: #999;">
                                            &copy; <?= date('Y') ?> Hospital Sultan Zainal Abidin (HoSZA)
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    function showMaintenanceModeGuide() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-screwdriver-wrench text-primary me-2"></i>Maintenance Mode Guide</div>',
                html: `
                    <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                        <div class="p-2 bg-light border border-warning rounded mb-2 small text-muted">
                            <i class="fa-solid fa-power-off text-warning me-1"></i>
                            <strong class="text-dark">System Lockout:</strong> Enabling <b>Maintenance Mode</b> blocks standard Users &amp; Superusers from accessing the workspace and displays the maintenance notice.
                        </div>
                        <div class="p-2 bg-light border border-primary rounded mb-2 small text-muted">
                            <i class="fa-solid fa-user-shield text-primary me-1"></i>
                            <strong class="text-dark">Admin Access:</strong> Administrators (<b>Role 3</b>) remain able to sign in and toggle the system back to active status.
                        </div>
                        <div class="p-2 bg-light border rounded small text-muted">
                            <i class="fa-solid fa-floppy-disk text-success me-1"></i>
                            <strong class="text-dark">Save Changes:</strong> Toggle the switch and click <b>Save Configuration</b> to apply immediately across all routes.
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
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (!sessionStorage.getItem('maintenance_mode_guide_shown')) {
            sessionStorage.setItem('maintenance_mode_guide_shown', 'true');
            showMaintenanceModeGuide();
        }

        const guideBtn = document.getElementById('btnShowMaintenanceModeGuide');
        if (guideBtn) {
            guideBtn.addEventListener('click', function() {
                showMaintenanceModeGuide();
            });
        }

        const reasonInput = document.getElementById('maintenanceReasonInput');
        const previewReasonText = document.getElementById('previewReasonText');
        const modeSwitch = document.getElementById('maintenanceModeSwitch');
        const previewStatusBadge = document.getElementById('previewStatusBadge');

        if (reasonInput && previewReasonText) {
            reasonInput.addEventListener('input', function() {
                const val = this.value.trim();
                previewReasonText.textContent = val || 'Enter a maintenance reason statement to preview it here...';
            });
        }

        if (modeSwitch && previewStatusBadge) {
            modeSwitch.addEventListener('change', function() {
                if (this.checked) {
                    previewStatusBadge.textContent = 'SYSTEM LOCKDOWN';
                    previewStatusBadge.style.background = '#dc3545';
                } else {
                    previewStatusBadge.textContent = 'PREVIEW (INACTIVE)';
                    previewStatusBadge.style.background = '#6c757d';
                }
            });
        }

        document.querySelectorAll('.btn-reason-preset').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (reasonInput) {
                    reasonInput.value = this.getAttribute('data-preset') || '';
                    reasonInput.dispatchEvent(new Event('input'));
                }
            });
        });

        const form = document.getElementById('maintenanceForm');

        if (form) {
            form.addEventListener('submit', function(e) {
                // Semak sama ada pustaka SweetAlert2 (Swal) sedia wujud pada peranti global layout
                if (typeof Swal !== 'undefined') {
                    e.preventDefault();

                    const isSwitchChecked = document.getElementById('maintenanceModeSwitch').checked;

                    const submitWithLoading = () => {
                        let popupTitle = isSwitchChecked ? 'Enabling Maintenance Mode...' : 'Updating Configuration...';
                        let popupText = isSwitchChecked ? 'System traffic routes are being safely rerouted now.' : 'Synchronizing environment parameters.';

                        Swal.fire({
                            title: popupTitle,
                            text: popupText,
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                                form.submit();
                            }
                        });
                    };

                    if (isSwitchChecked) {
                        Swal.fire({
                            title: 'Activate Maintenance Mode?',
                            text: 'All non-admin users will be locked out immediately until Maintenance Mode is turned off.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            confirmButtonText: 'Yes, Activate',
                            cancelButtonText: 'Cancel'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                submitWithLoading();
                            }
                        });
                    } else {
                        submitWithLoading();
                    }
                }
            });
        }
    });
</script>

<?= $this->endSection() ?>