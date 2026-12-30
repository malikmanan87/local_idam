<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Settings</h1>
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

            <?php // RBM-198: status backup harian automatik
            $backupStatus = $backup_status ?? 'done';
            $backupNotice = [
                'due'     => ['info', 'fa-database', "Today's backup is being created automatically.", 'You can keep using iDAM. No action is needed.'],
                'running' => ['info', 'fa-database', "Today's backup is being created automatically.", 'You can keep using iDAM. No action is needed.'],
                'paused'  => ['warning', 'fa-triangle-exclamation', "Today's backup has not been created yet.", 'The automatic backup is paused during Maintenance Mode. You can create one now.'],
                'failed'  => ['warning', 'fa-triangle-exclamation', "Today's automatic backup did not complete.", 'Please create one now.'],
            ][$backupStatus] ?? null;
            ?>
            <?php if ($backupNotice !== null): ?>
                <div class="alert alert-<?= $backupNotice[0] ?> border-0 shadow-sm mb-3" id="dailyBackupNotice">
                    <i class="fa-solid <?= $backupNotice[1] ?> me-2"></i>
                    <strong><?= esc($backupNotice[2]) ?></strong>
                    <span class="small"><?= esc($backupNotice[3]) ?></span>
                    <?php if ($backupNotice[0] === 'warning'): ?>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="btnGenerateBackupNow">
                                <i class="fa-solid fa-database me-1"></i> Generate Backup Now
                            </button>
                        </div>
                    <?php endif; ?>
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
                                <?php if (!empty($is_effective_active)): ?>
                                    <span class="badge bg-danger rounded-pill ms-1">ACTIVE</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill ms-1">INACTIVE</span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-storage-relocate-btn" data-bs-toggle="tab" data-bs-target="#tab-storage-relocate" type="button" role="tab" aria-controls="tab-storage-relocate" aria-selected="false">
                                <i class="fa-solid fa-right-left text-info me-2"></i>Storage Relocate
                                <?php if (!empty($relocate_enabled)): ?>
                                    <span class="badge bg-success text-dark rounded-pill ms-1">ON</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill ms-1">OFF</span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-announcement-btn" data-bs-toggle="tab" data-bs-target="#tab-announcement" type="button" role="tab" aria-controls="tab-announcement" aria-selected="false">
                                <i class="fa-solid fa-bullhorn text-info me-2"></i>Global Announcement
                                <?php if (!empty($announcement_active)): ?>
                                    <span class="badge bg-info text-dark rounded-pill ms-1">ON</span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-audit-btn" data-bs-toggle="tab" data-bs-target="#tab-audit" type="button" role="tab" aria-controls="tab-audit" aria-selected="false">
                                <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Audit Log
                                <span class="badge bg-secondary rounded-pill ms-1"><?= count($audit_logs ?? []) ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-impersonation-btn" data-bs-toggle="tab" data-bs-target="#tab-impersonation" type="button" role="tab" aria-controls="tab-impersonation" aria-selected="false">
                                <i class="fa-solid fa-user-secret text-warning me-2"></i>User Impersonation
                                <?php if (!empty($impersonation_enabled)): ?>
                                    <span class="badge bg-warning text-dark rounded-pill ms-1">ON</span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-health-btn" data-bs-toggle="tab" data-bs-target="#tab-health" type="button" role="tab" aria-controls="tab-health" aria-selected="false">
                                <i class="fa-solid fa-heart-pulse text-success me-2"></i>System Health
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-change-log-btn" data-bs-toggle="tab" data-bs-target="#tab-change-log" type="button" role="tab" aria-controls="tab-change-log" aria-selected="false">
                                <i class="fa-solid fa-file-invoice-dollar text-secondary me-2"></i>Change Log
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-reset-btn" data-bs-toggle="tab" data-bs-target="#tab-reset" type="button" role="tab" aria-controls="tab-reset" aria-selected="false">
                                <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Data Reset
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-4">
                    <div class="tab-content" id="settingsTabsContent">

                        <!-- ========================================== -->
                        <!-- TAB 1: MAINTENANCE MODE & SCHEDULE         -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade show active" id="tab-maintenance" role="tabpanel" aria-labelledby="tab-maintenance-btn">
                            <div class="alert alert-info border-0 shadow-sm py-2 px-3 mb-4 small">
                                <i class="fa-solid fa-user-shield me-1"></i>
                                <strong>Strict Admin-Only Policy:</strong> When Maintenance Mode is active (manual or scheduled), <strong>only Administrators (Role 3)</strong> can access the system. All other roles are blocked.
                            </div>

                            <div class="row g-4">
                                <div class="col-lg-7 col-xl-7">


                                    <form action="<?= base_url('admin/saveSettings') ?>" method="POST" id="maintenanceForm">
                                        <?= csrf_field() ?>

                                        <!-- Global Switch -->
                                        <div class="p-3 bg-white rounded-3 border mb-3 d-flex align-items-start justify-content-between gap-3 shadow-xs">
                                            <div style="max-width: 80%;">
                                                <label class="form-check-label fw-bold text-dark d-block mb-1" for="maintenanceModeSwitch" style="cursor: pointer;">
                                                    Activate Global Maintenance Mode
                                                </label>
                                                <div class="form-text text-muted small" style="line-height: 1.4;">
                                                    Immediately locks down the workspace and automatically logs out all active non-admin (User &amp; SuperUser) sessions.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch pt-1">
                                                <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenanceModeSwitch" value="1"
                                                    style="width: 2.8em; height: 1.5em; cursor: pointer;"
                                                    <?= ((int)($maintenance_active ?? 0) === 1) ? 'checked' : '' ?>>
                                            </div>
                                        </div>

                                        <!-- Scheduled Maintenance Window -->
                                        <div class="p-3 bg-light rounded-3 border mb-3">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <label class="form-check-label fw-bold text-dark mb-0" for="scheduleEnabledSwitch" style="cursor: pointer;">
                                                    <i class="fa-regular fa-calendar-clock text-primary me-1"></i>Scheduled Maintenance Window
                                                </label>
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" name="maintenance_schedule_enabled" id="scheduleEnabledSwitch" value="1"
                                                        style="width: 2.4em; height: 1.3em; cursor: pointer;"
                                                        <?= ((int)($schedule_enabled ?? 0) === 1) ? 'checked' : '' ?>>
                                                </div>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label small text-muted mb-1">Start Date &amp; Time</label>
                                                    <input type="datetime-local" name="maintenance_start_at" class="form-control form-control-sm"
                                                        value="<?= esc($maintenance_start_at ?? '') ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small text-muted mb-1">End Date &amp; Time</label>
                                                    <input type="datetime-local" name="maintenance_end_at" class="form-control form-control-sm"
                                                        value="<?= esc($maintenance_end_at ?? '') ?>">
                                                </div>
                                            </div>
                                            <div class="form-text text-muted small mt-1">
                                                A warning banner appears up to 60 minutes before start, and all non-admin sessions are automatically logged out once the window begins.
                                            </div>
                                        </div>

                                        <!-- Estimated Completion -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-secondary mb-1">
                                                <i class="fa-regular fa-clock me-1"></i>Estimated Completion (Optional)
                                            </label>
                                            <input type="text" name="maintenance_eta" id="maintenanceEtaInput" class="form-control form-control-sm rounded-3"
                                                placeholder="e.g. Today at 11:30 AM (approx. 30 mins)"
                                                value="<?= esc($maintenance_eta ?? '') ?>">
                                        </div>

                                        <!-- Reason Statement + Presets -->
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
                                        </div>

                                        <div class="border-top pt-3">
                                            <button type="submit" class="btn btn-primary px-4 rounded-3 shadow-sm btn-sm fw-semibold">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <!-- Live Preview (Only visible when Global or Scheduled switch is ON) -->
                                <?php $showPreview = ((int)($maintenance_active ?? 0) === 1) || ((int)($schedule_enabled ?? 0) === 1); ?>
                                <div class="col-lg-5 col-xl-5 <?= $showPreview ? '' : 'd-none' ?>" id="liveLockoutPreviewCol">
                                    <div class="small fw-bold text-secondary mb-2">
                                        <i class="fa-solid fa-eye me-1 text-primary"></i>Live Lockout Page Preview
                                    </div>
                                    <div class="rounded-3 p-4 text-white shadow-sm" style="background: #2d2d2d; border-top: 4px solid #ffc107;">
                                        <div class="text-center mb-2">
                                            <i class="fa-solid fa-screwdriver-wrench text-warning fa-2x"></i>
                                        </div>
                                        <div class="text-center mb-2">
                                            <span class="badge" id="previewStatusBadge" style="background: <?= ((int)($maintenance_active ?? 0) === 1) ? '#dc3545' : '#fd7e14' ?>; letter-spacing: 1px;">
                                                <?= ((int)($maintenance_active ?? 0) === 1) ? 'SYSTEM LOCKDOWN' : 'SCHEDULED LOCKDOWN' ?>
                                            </span>
                                        </div>
                                        <h5 class="fw-bold text-warning text-center mb-2">Maintenance Mode Active</h5>
                                        <p class="small mb-2" style="color: #ccc; font-size: 0.8rem;">
                                            The i-DAM system is currently being updated by the JTM for matrix optimization purposes.
                                        </p>
                                        <div id="previewScheduleRow" class="text-center small mb-2 <?= ((int)($schedule_enabled ?? 0) === 1 && ((int)($maintenance_active ?? 0) !== 1)) ? '' : 'd-none' ?>" style="color: #00bcd4; font-size: 0.78rem;">
                                            <i class="fa-regular fa-calendar-clock me-1"></i><strong>Window:</strong> <span id="previewScheduleText"><?= esc(trim(($maintenance_start_at ?? '') . (!empty($maintenance_end_at) ? ' → ' . $maintenance_end_at : ''))) ?></span>
                                        </div>
                                        <div class="p-3 rounded-end mb-2 fst-italic" style="background: #1e1e1e; border-left: 4px solid #00bcd4; color: #e0e0e0; font-size: 0.82rem;">
                                            <i class="fa-solid fa-quote-left me-1" style="color: #00bcd4;"></i>
                                            <span id="previewReasonText"><?= esc(!empty($current_reason) ? $current_reason : 'Enter a maintenance reason statement to preview it here...') ?></span>
                                        </div>
                                        <div id="previewEtaRow" class="text-center small mb-2 <?= empty($maintenance_eta) ? 'd-none' : '' ?>" style="color: #ffc107; font-size: 0.78rem;">
                                            <i class="fa-regular fa-clock me-1"></i><strong>Estimated Completion:</strong> <span id="previewEtaText"><?= esc($maintenance_eta ?? '') ?></span>
                                        </div>
                                        <div class="text-center pt-2 border-top border-secondary" style="font-size: 0.75rem; color: #999;">
                                            &copy; <?= date('Y') ?> Hospital Sultan Zainal Abidin (HoSZA)
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 2: STORAGE RELOCATE                    -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-storage-relocate" role="tabpanel" aria-labelledby="tab-storage-relocate-btn">
                            <div class="row g-4">
                                <div class="col-lg-7 col-xl-7">
                                    <!-- RBM-174: Admin-only master switch for Storage Relocate button -->
                                    <form action="<?= base_url('admin/saveRelocateSwitch') ?>" method="POST" id="relocateSwitchForm"
                                        class="p-3 bg-white rounded-3 border mb-3 d-flex align-items-start justify-content-between gap-3 shadow-xs">
                                        <?= csrf_field() ?>
                                        <div style="max-width: 80%;">
                                            <label class="form-check-label fw-bold text-dark d-block mb-1" for="relocateEnabledSwitch" style="cursor: pointer;">
                                                <i class="fa-solid fa-right-left text-info me-1"></i>Enable Storage Relocation
                                            </label>
                                            <div class="form-text text-muted small" style="line-height: 1.4;">
                                                Master switch for the <strong>Relocate</strong> button in Maintenance. When OFF (default), the button shows a lock icon and is disabled, and relocation requests are rejected. Only Administrators (Role 3) can change this switch.
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="form-check form-switch pt-1">
                                                <input class="form-check-input" type="checkbox" name="relocate_enabled" id="relocateEnabledSwitch" value="1"
                                                    style="width: 2.8em; height: 1.5em; cursor: pointer;"
                                                    <?= !empty($relocate_enabled) ? 'checked' : '' ?>>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">Save</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-5 col-xl-5">
                                    <div class="p-3 bg-light rounded-3 border shadow-sm">
                                        <div class="small fw-bold text-secondary mb-2"><i class="fa-solid fa-lock me-1"></i>Status Relocate</div>
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="badge <?= !empty($relocate_enabled) ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= !empty($relocate_enabled) ? 'Dibuka (UNLOCKED)' : 'Dikunci (LOCKED)' ?>
                                            </span>
                                        </div>
                                        <div class="form-text text-muted small">
                                            Hanya Administrator (Role 3) boleh menyalakan atau mematikan suits ini melalui halaman Settings.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 3: GLOBAL ANNOUNCEMENT                 -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-announcement" role="tabpanel" aria-labelledby="tab-announcement-btn">
                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <form action="<?= base_url('admin/saveAnnouncement') ?>" method="POST">
                                        <?= csrf_field() ?>

                                        <div class="p-3 bg-white rounded-3 border mb-3 d-flex align-items-start justify-content-between gap-3">
                                            <div>
                                                <label class="form-check-label fw-bold text-dark d-block mb-1" for="announcementActiveSwitch" style="cursor: pointer;">
                                                    Enable Global System Announcement Banner
                                                </label>
                                                <div class="form-text text-muted small">
                                                    Displays a dismissible notification banner across all workspace pages without locking down the system.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch pt-1">
                                                <input class="form-check-input" type="checkbox" name="system_announcement_active" id="announcementActiveSwitch" value="1"
                                                    style="width: 2.8em; height: 1.5em; cursor: pointer;"
                                                    <?= ((int)($announcement_active ?? 0) === 1) ? 'checked' : '' ?>>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-secondary">Banner Style / Severity</label>
                                            <select name="system_announcement_type" id="announcementTypeSelect" class="form-select form-select-sm">
                                                <option value="info" <?= ($announcement_type ?? 'info') === 'info' ? 'selected' : '' ?>>Info (Blue)</option>
                                                <option value="warning" <?= ($announcement_type ?? '') === 'warning' ? 'selected' : '' ?>>Warning (Yellow)</option>
                                                <option value="danger" <?= ($announcement_type ?? '') === 'danger' ? 'selected' : '' ?>>Critical (Red)</option>
                                            </select>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label small fw-bold text-secondary">Announcement Message</label>
                                            <textarea name="system_announcement_text" id="announcementTextInput" class="form-control rounded-3 p-3" rows="3"
                                                placeholder="e.g. Scheduled server maintenance tonight at 10:00 PM. Please complete all registrations before 9:45 PM."><?= esc($announcement_text ?? '') ?></textarea>
                                        </div>

                                        <button type="submit" class="btn btn-primary px-4 rounded-3 shadow-sm btn-sm fw-semibold">
                                            <i class="fa-solid fa-bullhorn me-1"></i> Save Announcement
                                        </button>
                                    </form>
                                </div>

                                <div class="col-lg-5">
                                    <div class="small fw-bold text-secondary mb-2">
                                        <i class="fa-solid fa-eye me-1 text-primary"></i>Live Banner Preview
                                    </div>
                                    <div id="announcementPreviewBox" class="alert alert-<?= esc($announcement_type ?? 'info') ?> border-0 shadow-sm mb-0" role="alert">
                                        <i class="fa-solid fa-bullhorn me-2"></i>
                                        <strong>System Announcement:</strong>
                                        <span id="announcementPreviewText"><?= esc(!empty($announcement_text) ? $announcement_text : 'Your global announcement message will appear here...') ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 3: MAINTENANCE AUDIT LOG               -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-audit" role="tabpanel" aria-labelledby="tab-audit-btn">
                            <div class="table-responsive">
                                <table id="maintenanceAuditTable" class="table table-striped table-bordered align-middle w-100 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 160px;">Timestamp</th>
                                            <th style="width: 150px;">Action</th>
                                            <th style="width: 150px;">Admin</th>
                                            <th>Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($audit_logs)): ?>
                                            <?php foreach ($audit_logs as $log): ?>
                                                <?php
                                                $badgeCls = 'bg-secondary';
                                                if (str_contains($log['action_type'], 'ON')) {
                                                    $badgeCls = 'bg-danger';
                                                } elseif (str_contains($log['action_type'], 'OFF')) {
                                                    $badgeCls = 'bg-success';
                                                } elseif (str_contains($log['action_type'], 'ANNOUNCEMENT')) {
                                                    $badgeCls = 'bg-info text-dark';
                                                }
                                                ?>
                                                <tr>
                                                    <td><?= esc(date('d M Y, H:i:s', strtotime($log['created_at']))) ?></td>
                                                    <td><span class="badge <?= $badgeCls ?>"><?= esc($log['action_type']) ?></span></td>
                                                    <td class="fw-semibold"><?= esc($log['performed_by']) ?></td>
                                                    <td><?= esc($log['details']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">No maintenance audit records yet.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 4: SYSTEM HEALTH & DIAGNOSTICS         -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-impersonation" role="tabpanel" aria-labelledby="tab-impersonation-btn">
                            <div class="alert alert-warning border-0 shadow-sm py-2 px-3 mb-4 small">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                <strong>Testing Tool:</strong> Start a temporary session as any active user (including other Administrators, but not the System Owner). Every start and stop is recorded in the Audit Log. Always use <b>Return to Admin Account</b> when finished — never leave a testing session open on an unattended workstation.
                            </div>

                            <form action="<?= base_url('admin/impersonate/toggle') ?>" method="POST" class="p-3 bg-white rounded-3 border mb-4 d-flex align-items-start justify-content-between gap-3">
                                <?= csrf_field() ?>
                                <div>
                                    <label class="form-check-label fw-bold text-dark d-block mb-1" for="impersonationEnabledSwitch" style="cursor: pointer;">
                                        Enable User Impersonation
                                    </label>
                                    <div class="form-text text-muted small">
                                        Master switch stored in <code>system_settings</code>. When disabled, no impersonation session can be started.
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch pt-1">
                                        <input class="form-check-input" type="checkbox" name="impersonation_enabled" id="impersonationEnabledSwitch" value="1"
                                            style="width: 2.8em; height: 1.5em; cursor: pointer;"
                                            <?= !empty($impersonation_enabled) ? 'checked' : '' ?>>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">Save</button>
                                </div>
                            </form>

                            <?php if (empty($impersonation_enabled)): ?>
                                <div class="alert alert-secondary border-0 shadow-sm mb-0 small">
                                    <i class="fa-solid fa-lock me-2"></i>
                                    <strong>Feature Disabled:</strong> Turn on the master switch above to enable testing sessions.
                                </div>
                            <?php else: ?>
                                <div class="row g-3 align-items-end mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold text-secondary mb-1" for="impersonationRoleFilter">Role</label>
                                        <select id="impersonationRoleFilter" class="form-select form-select-sm">
                                            <option value="0">All roles</option>
                                            <option value="1">User (Role 1)</option>
                                            <option value="2">Superuser (Role 2)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold text-secondary mb-1" for="impersonationStatusFilter">Status</label>
                                        <select id="impersonationStatusFilter" class="form-select form-select-sm">
                                            <option value="1" selected>Active</option>
                                            <option value="0">Pending</option>
                                            <option value="">All</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-secondary mb-1" for="impersonationReason">Reason (optional)</label>
                                        <input type="text" class="form-control form-control-sm" id="impersonationReason" maxlength="255"
                                            placeholder="e.g. Testing disposal workflow for Role 1">
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="impersonationUsersTable" class="table table-striped table-bordered align-middle w-100 small">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Units</th>
                                                <th>Status</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="form-text text-muted small mt-2">
                                    <i class="fa-solid fa-circle-info me-1"></i>Any active account except yourself can be impersonated (including other Administrators).
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 6: CHANGE LOG                          -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-health" role="tabpanel" aria-labelledby="tab-health-btn">
                            <?php $h = $system_health ?? []; ?>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-solid fa-database text-primary me-1"></i>Database Connection</div>
                                        <div class="fs-5 fw-bold <?= !empty($h['db_connected']) ? 'text-success' : 'text-danger' ?>">
                                            <?= !empty($h['db_connected']) ? 'Connected' : 'Disconnected' ?>
                                        </div>
                                        <div class="small text-secondary mt-1">MySQL: <?= esc($h['db_version'] ?? 'N/A') ?></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-brands fa-php text-indigo me-1"></i>Runtime Environment</div>
                                        <div class="fs-5 fw-bold text-dark">PHP <?= esc($h['php_version'] ?? PHP_VERSION) ?></div>
                                        <div class="small text-secondary mt-1">CI4 Env: <span class="badge bg-dark"><?= esc($h['ci_environment'] ?? 'production') ?></span></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-solid fa-hard-drive text-warning me-1"></i>Storage &amp; Writable</div>
                                        <div class="fs-5 fw-bold text-dark">
                                            <?= isset($h['disk_free_gb']) ? esc($h['disk_free_gb']) . ' GB Free' : 'N/A' ?>
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            <code>writable/</code>:
                                            <span class="badge <?= !empty($h['writable_ok']) ? 'bg-success' : 'bg-danger' ?>">
                                                <?= !empty($h['writable_ok']) ? 'Writable' : 'Read-Only' ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-solid fa-users text-info me-1"></i>Registered Users</div>
                                        <div class="fs-5 fw-bold text-dark"><?= (int)($h['total_users'] ?? 0) ?></div>
                                        <div class="small text-secondary mt-1">Pending Approval: <strong><?= (int)($h['pending_users'] ?? 0) ?></strong></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-solid fa-vials text-success me-1"></i>Active Specimens</div>
                                        <div class="fs-5 fw-bold text-dark"><?= number_format((int)($h['active_specimens'] ?? 0)) ?></div>
                                        <div class="small text-secondary mt-1">Currently stored in racks</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <div class="small text-muted mb-1"><i class="fa-regular fa-clock text-secondary me-1"></i>Server Time</div>
                                        <div class="fs-6 fw-bold text-dark"><?= esc($h['server_time'] ?? date('d M Y, H:i:s')) ?></div>
                                        <div class="small text-secondary mt-1">Timezone: <?= esc(date_default_timezone_get()) ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 5: USER IMPERSONATION (TESTING)         -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-change-log" role="tabpanel" aria-labelledby="tab-change-log-btn">
                            <?= view('admin/change_log') ?>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 7: CONDITIONAL DATA RESET (PRE-PROD)   -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-reset" role="tabpanel" aria-labelledby="tab-reset-btn">
                            <?php $rs = $reset_state ?? []; ?>

                            <?php if (empty($rs['allow_reset'])): ?>
                                <div class="alert alert-secondary border-0 shadow-sm mb-0">
                                    <i class="fa-solid fa-lock me-2"></i>
                                    <strong>Module Locked:</strong> Conditional Data Reset is disabled via server configuration (<code>app.allowDataReset = false</code>).
                                </div>
                            <?php else: ?>
                                <div class="alert alert-danger border-0 shadow-sm py-2 px-3 mb-4 small">
                                    <i class="fa-solid fa-shield-halved me-1"></i>
                                    <strong>Conditional Data Reset (Go-Live Preparation):</strong> Both preconditions below must be verified by the server before transactional data can be cleared. Master tables (<code>users</code>, <code>units</code>, <code>storages</code>, <code>containers</code>, <code>system_settings</code>) are never touched.
                                </div>

                                <!-- Preconditions Checklist -->
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 border <?= !empty($rs['maintenance_active']) ? 'bg-light border-success' : 'bg-light border-danger' ?> h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="fw-bold text-dark small"><i class="fa-solid fa-power-off me-1"></i>Precondition 1: Maintenance Mode</span>
                                                <?php if (!empty($rs['maintenance_active'])): ?>
                                                    <span class="badge bg-success">ACTIVE</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">REQUIRED</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <?= !empty($rs['maintenance_active'])
                                                    ? 'Maintenance Mode is currently active. Non-admin traffic is blocked.'
                                                    : 'Enable Maintenance Mode in Tab 1 first so no users write data during reset.' ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 border <?= !empty($rs['backup_valid']) ? 'bg-light border-success' : 'bg-light border-warning' ?> h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="fw-bold text-dark small"><i class="fa-solid fa-database me-1"></i>Precondition 2: Full Database Backup (&le; 30m)</span>
                                                <?php if (!empty($rs['backup_valid'])): ?>
                                                    <span class="badge bg-success">VERIFIED</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">REQUIRED</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <?php if (!empty($rs['backup_valid'])): ?>
                                                    Verified: <code><?= esc($rs['backup_file']) ?></code> (<?= esc($rs['backup_at']) ?>)
                                                    <a href="<?= esc(parse_url(base_url('admin/downloadBackup/' . rawurlencode($rs['backup_file'])), PHP_URL_PATH)) ?>" download="<?= esc($rs['backup_file'], 'attr') ?>" class="ms-1 fw-semibold">Download</a>
                                                <?php else: ?>
                                                    Generate a fresh Full Database Backup (.sql) below before resetting.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 1: Generate Full Backup -->
                                <div class="p-3 bg-white rounded-3 border mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold text-dark small"><i class="fa-solid fa-database text-primary me-1"></i>Step 1: Generate Server Backup Snapshot (.zip)</div>
                                        <div class="small text-muted">Saves a compressed backup in <code>writable/backups/</code> (keeps last 10), offers instant download to Windows, and unlocks Step 2 for 30 minutes.</div>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnGenerateBackup">
                                        <i class="fa-solid fa-file-export me-1"></i> Generate Backup
                                    </button>
                                </div>

                                <!-- Step 2: Select Targets & Execute Reset -->
                                <form action="<?= base_url('admin/executeDataReset') ?>" method="POST" id="dataResetForm">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="confirm_phrase" id="resetConfirmPhraseInput" value="">

                                    <div class="p-3 bg-light rounded-3 border mb-3">
                                        <div class="fw-bold text-dark small mb-2"><i class="fa-solid fa-list-check text-danger me-1"></i>Step 2: Select Transactional Data to Clear</div>
                                        <?php $cnt = $rs['counts'] ?? []; ?>
                                        <div class="row g-2 small">
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="reset_targets[]" value="specimens" id="resetSpecimens" checked>
                                                    <label class="form-check-label fw-semibold" for="resetSpecimens">
                                                        <code>specimens</code> <span class="badge bg-secondary ms-1"><?= number_format((int)($cnt['specimens'] ?? 0)) ?> rows</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="reset_targets[]" value="system_audit_logs" id="resetSystemAudit" checked>
                                                    <label class="form-check-label fw-semibold" for="resetSystemAudit">
                                                        <code>system_audit_logs</code> <span class="badge bg-secondary ms-1"><?= number_format((int)($cnt['system_audit_logs'] ?? 0)) ?> rows</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="reset_targets[]" value="maintenance_audit_logs" id="resetMaintAudit" checked>
                                                    <label class="form-check-label fw-semibold" for="resetMaintAudit">
                                                        <code>maintenance_audit_logs</code> <span class="badge bg-secondary ms-1"><?= number_format((int)($cnt['maintenance_audit_logs'] ?? 0)) ?> rows</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="reset_targets[]" value="log_files" id="resetLogFiles">
                                                    <label class="form-check-label fw-semibold" for="resetLogFiles">
                                                        <code>writable/logs/</code> <span class="badge bg-secondary ms-1"><?= (int)($cnt['log_files'] ?? 0) ?> file(s)</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <div class="small text-muted">
                                            Tip: Set <code>app.allowDataReset = false</code> in <code>.env</code> after January 2027 go-live to lock this tab.
                                        </div>
                                        <button type="submit" class="btn btn-danger btn-sm px-4 fw-semibold shadow-sm" <?= empty($rs['can_execute_reset']) ? 'disabled' : '' ?>>
                                            <i class="fa-solid fa-trash-can me-1"></i> Execute Conditional Data Reset
                                        </button>
                                    </div>
                                </form>

                                <!-- Step 3: Available Backup Files & Emergency Restore -->
                                <hr class="my-4">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div>
                                        <div class="fw-bold text-dark small"><i class="fa-solid fa-clock-rotate-left text-primary me-1"></i>Available Backups &amp; Emergency Restore (Last 10 Kept)</div>
                                        <div class="small text-muted">Stored securely in <code>writable/backups/</code>. A backup is created automatically once a day, when the first user opens iDAM. <strong>Last backup:</strong> <?= esc($rs['backup_at'] ?: 'None yet') ?>.</div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Backup File</th>
                                                <th style="width: 170px;">Created At</th>
                                                <th style="width: 100px;">Size</th>
                                                <th style="width: 250px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $backups = $rs['backups'] ?? []; ?>
                                            <?php if (!empty($backups)): ?>
                                                <?php foreach ($backups as $bk): ?>
                                                    <tr>
                                                        <td class="font-monospace fw-semibold"><?= esc($bk['filename']) ?></td>
                                                        <td><?= esc($bk['created_at']) ?></td>
                                                        <td><?= esc($bk['size_kb']) ?> KB</td>
                                                        <td>
                                                            <div class="d-flex gap-1">
                                                                <a href="<?= esc(parse_url(base_url('admin/downloadBackup/' . rawurlencode($bk['filename'])), PHP_URL_PATH)) ?>" download="<?= esc($bk['filename'], 'attr') ?>" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                                    <i class="fa-solid fa-download me-1"></i>Download
                                                                </a>
                                                                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-restore-backup"
                                                                    data-filename="<?= esc($bk['filename'], 'attr') ?>"
                                                                    <?= empty($rs['maintenance_active']) ? 'disabled title="Enable Maintenance Mode first"' : '' ?>>
                                                                    <i class="fa-solid fa-rotate-left me-1"></i>Restore
                                                                </button>
                                                                <form action="<?= base_url('admin/deleteBackup') ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this backup file from writable/backups/?');">
                                                                    <?= csrf_field() ?>
                                                                    <input type="hidden" name="backup_file" value="<?= esc($bk['filename'], 'attr') ?>">
                                                                    <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Delete backup file">
                                                                        <i class="fa-solid fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-3">No backup snapshots found in <code>writable/backups/</code> yet.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <form action="<?= base_url('admin/restoreBackup') ?>" method="POST" id="restoreBackupForm" class="d-none">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="backup_file" id="restoreBackupFileInput" value="">
                                    <input type="hidden" name="confirm_phrase" id="restoreConfirmPhraseInput" value="">
                                </form>
                            <?php endif; ?>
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
                title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-gear text-primary me-2"></i>Settings Operations Guide</div>',
                html: `
                    <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                        <div class="mb-2 small">This page is for Administrators only. Each section below explains one tab.</div>
                        <div class="p-2 bg-light border border-warning rounded mb-2 small text-muted">
                            <i class="fa-solid fa-screwdriver-wrench text-warning me-1"></i>
                            <strong class="text-dark">1. Maintenance Mode</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Turn on <b>Activate Global Maintenance Mode</b> to lock iDAM now. Only Administrators keep access; all Users and SuperUsers are logged out automatically.</li>
                                <li>Use <b>Scheduled Maintenance Window</b> to lock iDAM at a set time. Users see a warning up to 60 minutes before it starts. Without an end time, it stays locked until you turn it off.</li>
                                <li>Add an estimated completion time and a reason so staff know why iDAM is closed, then click <b>Save Configuration</b>.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-info rounded mb-2 small text-muted">
                            <i class="fa-solid fa-right-left text-info me-1"></i>
                            <strong class="text-dark">2. Storage Relocate</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Turn this <b>ON</b> to unlock the <b>Relocate</b> button in the Maintenance menu. When OFF, nobody can relocate specimens.</li>
                                <li>Specimens can only move to an active storage in the same unit, with the same type and duration.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-primary rounded mb-2 small text-muted">
                            <i class="fa-solid fa-bullhorn text-primary me-1"></i>
                            <strong class="text-dark">3. Global Announcement</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Shows a message at the top of every page without locking iDAM. Users can close it.</li>
                                <li>Choose Info, Warning or Critical, check the preview, then click <b>Save Announcement</b>.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-primary rounded mb-2 small text-muted">
                            <i class="fa-solid fa-clock-rotate-left text-primary me-1"></i>
                            <strong class="text-dark">4. Audit Log</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Shows the latest 100 system changes: maintenance, announcements, relocate and impersonation switches, automatic backups, resets and restores.</li>
                                <li>For all other activity, such as specimens, users, manual backups and impersonation sessions, open <b>Audit Trail Log</b> in the side menu.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-warning rounded mb-2 small text-muted">
                            <i class="fa-solid fa-user-secret text-warning me-1"></i>
                            <strong class="text-dark">5. User Impersonation</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Log in as another active user to test what they see. The System Owner account cannot be used.</li>
                                <li>Turn on the switch and save, then click <b>Login as</b>. Anything you do during the session changes real data.</li>
                                <li>Click <b>Return to Admin Account</b> when finished. Every start and stop is recorded in the Audit Trail Log.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-success rounded mb-2 small text-muted">
                            <i class="fa-solid fa-heart-pulse text-success me-1"></i>
                            <strong class="text-dark">6. System Health</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Shows the database connection, PHP version, free disk space, user and specimen totals, and server time.</li>
                                <li>Contact the IT team if the database is Disconnected, <code>writable/</code> is Read-Only, or disk space is low.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border  rounded mb-2 small text-muted">
                            <i class="fa-solid fa-file-invoice-dollar text-secondary me-1"></i>
                            <strong class="text-dark">7. Change Log</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Lists every update made to iDAM, newest first, with its RBM number.</li>
                            </ul>
                        </div>
                        <div class="p-2 bg-light border border-danger rounded small text-muted">
                            <i class="fa-solid fa-triangle-exclamation text-danger me-1"></i>
                            <strong class="text-dark">8. Data Reset &amp; Backup</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                <li><b>Daily backup is automatic.</b> It runs in the background when the first user opens iDAM each day. It pauses during Maintenance Mode. If it fails, iDAM tries again, up to 3 times a day.</li>
                                <li>Click <b>Generate Backup</b> to make an extra backup at any time. Only the latest 10 backups are kept, so download a copy to your computer regularly.</li>
                                <li><b>Data Reset</b> permanently clears the selected data. It needs Maintenance Mode ON and a backup made within the last 30 minutes.</li>
                                <li><b>Restore</b> replaces all current data with the chosen backup. It also needs Maintenance Mode ON.</li>
                            </ul>
                        </div>
                    </div>
                `,
                width: '680px',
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
            guideBtn.addEventListener('click', showMaintenanceModeGuide);
        }

        // ==== RBM-139 START: kekalkan tab Settings yang aktif selepas refresh ====
        // Sebelum ini tiada penyimpanan sama sekali — setiap refresh kembali ke
        // tab lalai (Maintenance Mode) kerana semua tab menggunakan <button data-bs-target>
        // yang tidak mengubah URL hash.
        const SETTINGS_TAB_KEY = 'active_settings_tab';
        const settingsTabsNav = document.getElementById('settingsTabs');

        function activateSettingsTab(selector) {
            if (!selector || !settingsTabsNav || typeof bootstrap === 'undefined') {
                return false;
            }
            const trigger = settingsTabsNav.querySelector(
                'button[data-bs-target="' + selector + '"]'
            );
            if (!trigger) {
                return false;
            }
            new bootstrap.Tab(trigger).show();
            return true;
        }

        if (settingsTabsNav) {
            settingsTabsNav.addEventListener('shown.bs.tab', function (e) {
                const target = e.target.getAttribute('data-bs-target');
                if (target) {
                    sessionStorage.setItem(SETTINGS_TAB_KEY, target);
                }

                // Betulkan lebar lajur DataTable yang di-init ketika tab masih tersembunyi
                if (typeof jQuery !== 'undefined' && jQuery.fn.dataTable) {
                    const visibleTables = jQuery.fn.dataTable.tables({ visible: true, api: true });
                    if (visibleTables) {
                        visibleTables.columns.adjust();
                    }
                }
            });
        }

        // Keutamaan: hash URL (cth. selepas Data Reset) > tab terakhir > lalai (Maintenance Mode)
        const restoredFromHash = window.location.hash
            ? activateSettingsTab(window.location.hash)
            : false;

        if (!restoredFromHash) {
            activateSettingsTab(sessionStorage.getItem(SETTINGS_TAB_KEY));
        }
        // ==== RBM-139 END ====

        // RBM-199: pautan Last backup di footer — buka tab Data Reset tanpa muat semula jika sudah di halaman ini
        document.getElementById('footerLastBackup')?.addEventListener('click', function (e) {
            if (activateSettingsTab('#tab-reset')) {
                e.preventDefault();
                window.scrollTo({ top: 0 });
            }
        });

        // Live Lockout Preview
        const reasonInput = document.getElementById('maintenanceReasonInput');
        const previewReasonText = document.getElementById('previewReasonText');
        const etaInput = document.getElementById('maintenanceEtaInput');
        const previewEtaRow = document.getElementById('previewEtaRow');
        const previewEtaText = document.getElementById('previewEtaText');
        const modeSwitch = document.getElementById('maintenanceModeSwitch');
        const scheduleSwitch = document.getElementById('scheduleEnabledSwitch');
        const startInput = document.querySelector('input[name="maintenance_start_at"]');
        const endInput = document.querySelector('input[name="maintenance_end_at"]');
        const previewCol = document.getElementById('liveLockoutPreviewCol');
        const previewStatusBadge = document.getElementById('previewStatusBadge');
        const previewScheduleRow = document.getElementById('previewScheduleRow');
        const previewScheduleText = document.getElementById('previewScheduleText');

        function updateLockoutPreview() {
            const isGlobalOn = !!(modeSwitch && modeSwitch.checked);
            const isScheduleOn = !!(scheduleSwitch && scheduleSwitch.checked);

            if (previewCol) {
                previewCol.classList.toggle('d-none', !isGlobalOn && !isScheduleOn);
            }

            if (previewStatusBadge) {
                if (isGlobalOn) {
                    previewStatusBadge.textContent = 'SYSTEM LOCKDOWN';
                    previewStatusBadge.style.background = '#dc3545';
                } else if (isScheduleOn) {
                    previewStatusBadge.textContent = 'SCHEDULED LOCKDOWN';
                    previewStatusBadge.style.background = '#fd7e14';
                }
            }

            if (previewScheduleRow && previewScheduleText) {
                if (!isGlobalOn && isScheduleOn) {
                    const sVal = startInput ? startInput.value.replace('T', ' ') : '';
                    const eVal = endInput ? endInput.value.replace('T', ' ') : '';
                    const windowStr = sVal ? (eVal ? `${sVal} → ${eVal}` : sVal) : 'Set start & end date/time';
                    previewScheduleText.textContent = windowStr;
                    previewScheduleRow.classList.remove('d-none');
                } else {
                    previewScheduleRow.classList.add('d-none');
                }
            }
        }

        if (reasonInput && previewReasonText) {
            reasonInput.addEventListener('input', function() {
                previewReasonText.textContent = this.value.trim() || 'Enter a maintenance reason statement to preview it here...';
            });
        }

        if (etaInput && previewEtaRow && previewEtaText) {
            etaInput.addEventListener('input', function() {
                const val = this.value.trim();
                previewEtaText.textContent = val;
                previewEtaRow.classList.toggle('d-none', val === '');
            });
        }

        if (modeSwitch) modeSwitch.addEventListener('change', updateLockoutPreview);
        if (scheduleSwitch) scheduleSwitch.addEventListener('change', updateLockoutPreview);
        if (startInput) startInput.addEventListener('input', updateLockoutPreview);
        if (endInput) endInput.addEventListener('input', updateLockoutPreview);
        updateLockoutPreview();

        document.querySelectorAll('.btn-reason-preset').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (reasonInput) {
                    reasonInput.value = this.getAttribute('data-preset') || '';
                    reasonInput.dispatchEvent(new Event('input'));
                }
            });
        });

        // Live Announcement Preview
        const annType = document.getElementById('announcementTypeSelect');
        const annText = document.getElementById('announcementTextInput');
        const annBox = document.getElementById('announcementPreviewBox');
        const annPreviewText = document.getElementById('announcementPreviewText');

        if (annType && annBox) {
            annType.addEventListener('change', function() {
                annBox.className = `alert alert-${this.value} border-0 shadow-sm mb-0`;
            });
        }
        if (annText && annPreviewText) {
            annText.addEventListener('input', function() {
                annPreviewText.textContent = this.value.trim() || 'Your global announcement message will appear here...';
            });
        }

        const form = document.getElementById('maintenanceForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (typeof Swal !== 'undefined') {
                    e.preventDefault();
                    const isSwitchChecked = document.getElementById('maintenanceModeSwitch').checked;

                    const submitWithLoading = () => {
                        Swal.fire({
                            title: isSwitchChecked ? 'Enabling Maintenance Mode...' : 'Updating Configuration...',
                            text: isSwitchChecked ? 'Only Administrators will retain access.' : 'Synchronizing environment parameters.',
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
                            text: 'Only Administrators (Role 3) will be allowed to access the system until Maintenance Mode is turned off.',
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

        // RBM-198: kemas kini notis apabila backup harian automatik selesai
        document.addEventListener('idam:daily-backup', function(e) {
            const notice = document.getElementById('dailyBackupNotice');
            if (!notice || e.detail === 'skipped') return;
            const done = e.detail === 'done';
            notice.className = 'alert border-0 shadow-sm mb-3 ' + (done ? 'alert-success' : 'alert-warning');
            notice.querySelector('strong').textContent = done ? "Today's backup is ready." : "Today's automatic backup did not complete.";
            notice.querySelector('span').textContent = done ? 'Refresh this page to see it in the Data Reset tab.' : 'Refresh this page to create one now.';
        });

        // Step 1: Generate Full Database Backup (.sql)
        document.querySelectorAll('#btnGenerateBackup, #btnGenerateBackupNow').forEach(function(btnBackup) {
            btnBackup.addEventListener('click', function() {
                Swal.fire({
                    title: 'Generating Full Backup...',
                    text: 'Exporting all database tables into writable/backups/.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch('<?= esc(parse_url(base_url('admin/backupDatabase'), PHP_URL_PATH)) ?>', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(async res => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status} (${res.statusText})`);
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Backup Ready',
                            html: `Saved <code>${data.filename}</code> (${data.size_kb} KB) to server.<br><small class="text-muted">Data Reset is now unlocked for 30 minutes.</small>`,
                            showCancelButton: true,
                            confirmButtonColor: '#0d6efd',
                            confirmButtonText: '<i class="fa-solid fa-download me-1"></i> Download to Windows',
                            cancelButtonText: 'Close'
                        }).then((res) => {
                            if (res.isConfirmed && data.download_url) {
                                window.location.href = data.download_url;
                            }
                            setTimeout(() => {
                                window.location.hash = '#tab-reset';
                                window.location.reload();
                            }, 800);
                        });
                    } else {
                        Swal.fire('Backup Failed', data.message || 'Unable to generate backup.', 'error');
                    }
                })
                .catch(() => {
                    Swal.fire('Error', 'Network or server error while generating backup.', 'error');
                });
            });
        });

        // Step 2: Typed Confirmation before Conditional Data Reset
        const resetForm = document.getElementById('dataResetForm');
        if (resetForm) {
            resetForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const checkedTargets = resetForm.querySelectorAll('input[name="reset_targets[]"]:checked');
                if (checkedTargets.length === 0) {
                    Swal.fire('No Target Selected', 'Please select at least one table or log target to reset.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Confirm Conditional Data Reset',
                    html: '<div class="small text-muted mb-2">This will permanently truncate the selected transactional tables. Type <b>CONFIRM RESET</b> below to proceed:</div>',
                    input: 'text',
                    inputPlaceholder: 'CONFIRM RESET',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Execute Reset',
                    cancelButtonText: 'Cancel',
                    preConfirm: (val) => {
                        if ((val || '').trim() !== 'CONFIRM RESET') {
                            Swal.showValidationMessage('Please type exact phrase: CONFIRM RESET');
                            return false;
                        }
                        return val.trim();
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('resetConfirmPhraseInput').value = result.value;
                        Swal.fire({
                            title: 'Resetting Selected Data...',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                                resetForm.submit();
                            }
                        });
                    }
                });
            });
        }

        // Step 3: Emergency Restore from Backup Snapshot
        const restoreForm = document.getElementById('restoreBackupForm');
        document.querySelectorAll('.btn-restore-backup').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const filename = this.getAttribute('data-filename');
                if (!filename || !restoreForm) return;

                Swal.fire({
                    title: 'Restore Database Backup?',
                    html: `<div class="small text-muted mb-2">This will overwrite current database tables with snapshot <code>${filename}</code>. Type <b>CONFIRM RESTORE</b> to proceed:</div>`,
                    input: 'text',
                    inputPlaceholder: 'CONFIRM RESTORE',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Restore Now',
                    cancelButtonText: 'Cancel',
                    preConfirm: (val) => {
                        if ((val || '').trim() !== 'CONFIRM RESTORE') {
                            Swal.showValidationMessage('Please type exact phrase: CONFIRM RESTORE');
                            return false;
                        }
                        return val.trim();
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('restoreBackupFileInput').value = filename;
                        document.getElementById('restoreConfirmPhraseInput').value = result.value;
                        Swal.fire({
                            title: 'Restoring Database...',
                            text: 'Please wait while SQL statements are executed.',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                                restoreForm.submit();
                            }
                        });
                    }
                });
            });
        });
    });
</script>

<script>
    // RBM-119: User Impersonation tab — server-side DataTable + start session
    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('impersonationUsersTable');
        if (!tableEl || typeof jQuery === 'undefined') {
            return;
        }

        const $ = jQuery;

        function escapeHtml(value) {
            return $('<div>').text(String(value || '')).html();
        }

        const dt = $('#impersonationUsersTable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            ajax: {
                url: '<?= base_url('admin/impersonate/list') ?>',
                type: 'POST',
                data: function (d) {
                    d.role = $('#impersonationRoleFilter').val();
                    d.status = $('#impersonationStatusFilter').val();
                }
            },
            columns: [
                { data: 'email' },
                { data: 'role_label' },
                { data: 'units' },
                {
                    data: 'status_label',
                    render: function (_v, _t, row) {
                        return Number(row.status) === 1
                            ? '<span class="badge bg-success">Active</span>'
                            : '<span class="badge bg-secondary">Pending</span>';
                    }
                },
                {
                    data: 'can_impersonate',
                    orderable: false,
                    className: 'text-center',
                    render: function (_v, _t, row) {
                        if (!row.can_impersonate) {
                            return '<span class="text-muted small">Not allowed</span>';
                        }

                        return '<button type="button" class="btn btn-sm btn-warning fw-semibold btn-impersonate"'
                            + ' data-user-id="' + Number(row.user_id) + '"'
                            + ' data-email="' + escapeHtml(row.email) + '">'
                            + '<i class="fa-solid fa-right-to-bracket me-1"></i>Login as</button>';
                    }
                }
            ],
            order: [[0, 'asc']],
            language: {
                emptyTable: 'No user accounts match the selected filter.',
                zeroRecords: 'No user accounts match the selected filter.'
            }
        });

        $('#impersonationRoleFilter, #impersonationStatusFilter').on('change', function () {
            dt.ajax.reload();
        });

        $('#impersonationUsersTable').on('click', '.btn-impersonate', function () {
            const userId = $(this).data('user-id');
            const email = String($(this).data('email') || '');
            const reason = String($('#impersonationReason').val() || '').trim();

            const submitForm = function () {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= base_url('admin/impersonate/start') ?>';
                form.style.display = 'none';

                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '<?= csrf_token() ?>';
                csrfInput.value = '<?= csrf_hash() ?>';

                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'user_id';
                idInput.value = userId;

                const reasonInput = document.createElement('input');
                reasonInput.type = 'hidden';
                reasonInput.name = 'reason';
                reasonInput.value = reason;

                form.appendChild(csrfInput);
                form.appendChild(idInput);
                form.appendChild(reasonInput);
                document.body.appendChild(form);
                form.submit();
            };

            if (typeof Swal === 'undefined') {
                if (window.confirm('Start impersonation as ' + email + '?')) {
                    submitForm();
                }
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Start Impersonation?',
                text: 'You will be logged in as ' + email + '. All actions are recorded in the audit log.',
                showCancelButton: true,
                confirmButtonText: 'Yes, log in as this user',
                confirmButtonColor: '#ffc107',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) {
                    submitForm();
                }
            });
        });
    });
</script>

<?= $this->endSection() ?>
