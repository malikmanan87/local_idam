<!DOCTYPE html>
<html lang="en">

<?php
// Semakan status penyelenggaraan & pengumuman global secara live
$dbConnection = \Config\Database::connect();
$systemState = \App\Libraries\SystemSettingsService::getMaintenanceState($dbConnection);
$isMaintenanceActive = $systemState['is_active'];
$pendingUsersCount = $dbConnection->table('users')->where('status', 0)->countAllResults();

// Wallpaper pilihan pengguna (preset) — fallback kepada video asal
$wallpaperPresetKeys = ['wp-01', 'wp-02', 'wp-03', 'wp-04', 'wp-05', 'wp-06', 'wp-07', 'wp-08', 'wp-09', 'wp-10', 'wp-11', 'wp-12'];
$wallpaperKey = 'video';
$wallpaperUserId = (int)(session('user_id') ?? 0);
if ($wallpaperUserId > 0) {
    $wallpaperFile = WRITEPATH . 'uploads/wallpapers/user_' . $wallpaperUserId . '.json';
    if (is_file($wallpaperFile)) {
        $wallpaperData = json_decode((string)@file_get_contents($wallpaperFile), true);
        $wallpaperCandidate = is_array($wallpaperData) ? ($wallpaperData['key'] ?? '') : '';
        if (in_array($wallpaperCandidate, $wallpaperPresetKeys, true)) {
            $wallpaperKey = $wallpaperCandidate;
        }
    }
}
$isWallpaperPreset = $wallpaperKey !== 'video';
$wallpaperUrl = $isWallpaperPreset ? base_url('assets/wallpapers/' . $wallpaperKey . '.svg') : '';
$wallpaperCatalog = [
    ['key' => 'wp-01', 'label' => 'Lab Analyzers'],
    ['key' => 'wp-02', 'label' => 'Microscope'],
    ['key' => 'wp-03', 'label' => 'Test Tubes'],
    ['key' => 'wp-04', 'label' => 'ECG Monitor'],
    ['key' => 'wp-05', 'label' => 'Glassware'],
    ['key' => 'wp-06', 'label' => 'Molecular Pattern'],
    ['key' => 'wp-07', 'label' => 'Lab Analyzers (Light)'],
    ['key' => 'wp-08', 'label' => 'Microscope (Light)'],
    ['key' => 'wp-09', 'label' => 'Test Tubes (Light)'],
    ['key' => 'wp-10', 'label' => 'ECG Monitor (Light)'],
    ['key' => 'wp-11', 'label' => 'Glassware (Light)'],
    ['key' => 'wp-12', 'label' => 'Molecular Pattern (Light)'],
];
?>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>iDam HoSZA</title>
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="unit-view" content="<?= esc(\App\Libraries\UnitScope::token(), 'attr') ?>">

    <link href="<?= base_url('css/styles.css') ?>" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('js/vendor/datatables/1.13.6/dataTables.bootstrap5.min.css') ?>">

    <script src="<?= base_url('js/vendor/fontawesome/all.js') ?>" crossorigin="anonymous"></script>
    <script src="<?= base_url('js/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>

    <style>
        #bg-video,
        #bg-wallpaper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }

        #layoutSidenav {
            position: relative;
            z-index: 1;
            background: rgba(0, 0, 0, 0.2);
        }

        /* Kesan berkelip lembut pada baris menu sidebar apabila aktif */
        .maintenance-active-blink {
            animation: sidebarBlinker 2s linear infinite;
            font-weight: bold !important;
        }

        @keyframes sidebarBlinker {
            50% {
                background-color: rgba(220, 53, 69, 0.15);
                /* Tint merah cair */
                color: #dc3545 !important;
            }
        }

        /* RBM-200: footer dipusatkan pada ruang kandungan supaya tidak terselindung di belakang menu sisi */
        @media (min-width: 992px) {
            body:not(.sb-sidenav-toggled) > footer {
                padding-left: calc(225px + 0.5rem);
            }
        }
    </style>
</head>

<body class="sb-nav-fixed">

    <?php if ($isWallpaperPreset): ?>
        <img id="bg-wallpaper" src="<?= esc($wallpaperUrl) ?>" alt="">
    <?php else: ?>
        <video autoplay muted loop id="bg-video">
            <source src="<?= base_url('assets/videos/bloodflow.mp4') ?>" type="video/mp4">
        </video>
    <?php endif; ?>

    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
        <a class="navbar-brand ps-3" href="<?= base_url('/') ?>">iDam</a>

        <button class="btn btn-link btn-sm order-1 order-lg-0 me-4" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>

        <div class="ms-auto me-3 d-flex align-items-center gap-2">
            <?php
            $role = (int)session('role');
            $roleLabel = 'Guest';
            $badgeClass = 'bg-secondary';

            if ($role === 1) {
                $roleLabel = 'User';
                $badgeClass = 'bg-info text-dark';
            } elseif ($role === 2) {
                $roleLabel = 'Superuser';
                $badgeClass = 'bg-primary';
            } elseif ($role === 3) {
                $roleLabel = 'Admin';
                $badgeClass = 'bg-danger';
            }

            $unitIds = session('unit_id') ?? [];
            $unitNamesString = '';

            // RBM-196: Admin memilih unit melalui Unit View
            $unitViewOptions = [];
            $unitViewIds     = \App\Libraries\UnitScope::adminUnits();

            if ($role === 3) {
                $unitNamesString = 'All Units';
                $unitViewOptions = $dbConnection->table('units')->select('units_id, units_name')->orderBy('units_name', 'ASC')->get()->getResultArray();
                if ($unitViewIds !== []) {
                    $unitNamesString = implode(', ', array_column(array_filter($unitViewOptions, static fn ($u) => in_array((int)$u['units_id'], $unitViewIds, true)), 'units_name'));
                }
            } elseif (!empty($unitIds) && is_array($unitIds)) {
                $db = \Config\Database::connect();
                $unitsQuery = $db->table('units')
                    ->select('units_name')
                    ->whereIn('units_id', $unitIds)
                    ->get()
                    ->getResultArray();

                if (!empty($unitsQuery)) {
                    $unitNamesString = implode(', ', array_column($unitsQuery, 'units_name'));
                }
            }
            ?>

            <?php
            // RBM-201: masa backup terakhir di sebelah unit, untuk semua peranan
            $dailyBackupStatus = $role > 0 ? \App\Libraries\DailyBackup::status($systemState['settings'], $isMaintenanceActive) : '';
            ?>
            <?php if ($dailyBackupStatus !== ''): ?>
                <?php
                [$backupDot, $backupNote] = [
                    'done'    => ['#28c76f', ''],
                    'due'     => ['#0dcaf0', "(today's backup in progress)"],
                    'running' => ['#0dcaf0', "(today's backup in progress)"],
                    'failed'  => ['#ffc107', "(today's backup not completed)"],
                    'paused'  => ['#adb5bd', '(paused during maintenance)'],
                ][$dailyBackupStatus];
                $backupTime = \App\Libraries\DailyBackup::lastLabel($systemState['settings']);
                $backupTag  = $role === 3 ? 'a' : 'span';
                ?>
                <<?= $backupTag ?> id="navLastBackup" class="d-none d-lg-inline-block text-white small text-decoration-none text-nowrap me-2" title="<?= esc(trim("Last backup: {$backupTime} {$backupNote}"), 'attr') ?>"<?php if ($backupTag === 'a'): ?> href="<?= base_url('admin/settings#tab-reset') ?>"<?php endif; ?>>
                    <span class="backup-dot" style="color: <?= $backupDot ?>;">&#9679;</span>
                    Last backup: <span class="backup-time"><?= esc($backupTime) ?></span>
                    <span class="backup-note d-none d-xl-inline"><?= esc($backupNote) ?></span>
                </<?= $backupTag ?>>
            <?php endif; ?>

            <?php if ($role === 3): ?>
                <div class="dropdown" id="unitViewSelector">
                    <button type="button" class="btn btn-sm <?= $unitViewIds === [] ? 'btn-outline-light' : 'btn-warning' ?> dropdown-toggle d-flex align-items-center"
                        id="btnUnitView" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Unit view: <?= esc($unitNamesString, 'attr') ?>">
                        <i class="fa-solid fa-building-user me-1"></i>
                        <span id="navUnitLabel" class="text-truncate d-inline-block" style="max-width: min(240px, 28vw);"><?= esc($unitNamesString) ?></span>
                    </button>
                    <form action="<?= base_url('admin/unit-view') ?>" method="POST" class="dropdown-menu dropdown-menu-end shadow m-0" style="max-height: 75vh; overflow-y: auto; width: 320px; max-width: 92vw;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="<?= esc(uri_string(), 'attr') ?>">
                        <h6 class="dropdown-header">Unit View</h6>
                        <button type="submit" name="all" value="1" class="dropdown-item small <?= $unitViewIds === [] ? 'active' : '' ?>">All Units</button>
                        <div class="dropdown-divider"></div>
                        <?php foreach ($unitViewOptions as $unitOption): ?>
                            <?php $unitOptionId = (int)$unitOption['units_id']; ?>
                            <div class="d-flex align-items-center px-3 py-1 small">
                                <input type="checkbox" class="form-check-input mt-0 me-2 flex-shrink-0" name="units[]" value="<?= $unitOptionId ?>" id="unitView<?= $unitOptionId ?>" <?= in_array($unitOptionId, $unitViewIds, true) ? 'checked' : '' ?>>
                                <label class="flex-grow-1" for="unitView<?= $unitOptionId ?>"><?= esc($unitOption['units_name']) ?></label>
                                <button type="submit" name="only" value="<?= $unitOptionId ?>" class="btn btn-link btn-sm p-0 ms-2" title="View this unit only">Only</button>
                            </div>
                        <?php endforeach; ?>
                        <div class="px-3 pt-2"><button type="submit" name="apply" value="1" class="btn btn-primary btn-sm w-100">Apply selected units</button></div>
                        <div class="dropdown-divider"></div>
                        <div class="px-3 pb-1 text-muted" style="font-size: 0.75rem;">You keep full Admin access. Users, Audit Trail and Settings always cover all units.</div>
                    </form>
                </div>
            <?php elseif (!empty($unitNamesString)): ?>
                <span class="text-white-50 small me-2 border-end pe-2">
                    <i class="fa-solid fa-building-user me-1 text-info"></i> <span id="navUnitLabel"><?= esc($unitNamesString) ?></span>
                </span>
            <?php endif; ?>

            <span class="badge <?= $badgeClass ?> px-3 py-2">
                <i class="fas fa-shield-alt me-1"></i> <?= $roleLabel ?>
            </span>
        </div>

        <?php
        $currentUserId   = (int)(session('user_id') ?? 0);
        $displayUsername = session('username') ?: explode('@', session('email') ?? 'User')[0];
        $currentEmail    = session('email') ?? 'unregistered_guest';
        $avatarMatches   = $currentUserId > 0 ? (glob(WRITEPATH . 'uploads/avatars/avatar_' . $currentUserId . '.*') ?: []) : [];
        $avatarUrl       = !empty($avatarMatches) && is_file($avatarMatches[0])
            ? base_url('profile/avatar/' . $currentUserId) . '?v=' . filemtime($avatarMatches[0])
            : '';
        ?>

        <ul class="navbar-nav me-3">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" id="userProfileDropdown" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                    <span id="navAvatarWrapper" class="d-inline-flex align-items-center justify-content-center">
                        <?php if ($avatarUrl): ?>
                            <img src="<?= esc($avatarUrl) ?>" id="navAvatarImg" class="rounded-circle border border-secondary" style="width: 30px; height: 30px; object-fit: cover;" alt="Avatar">
                        <?php else: ?>
                            <i class="fas fa-user-circle fa-lg"></i>
                        <?php endif; ?>
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-0 overflow-hidden" style="min-width: 260px;">
                    <li class="px-3 py-2 bg-light border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span id="dropdownAvatarWrapper" class="flex-shrink-0">
                                <?php if ($avatarUrl): ?>
                                    <img src="<?= esc($avatarUrl) ?>" class="rounded-circle border" style="width: 40px; height: 40px; object-fit: cover;" alt="Avatar">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; font-size: 1rem;">
                                        <?= esc(strtoupper(substr($displayUsername, 0, 1))) ?>
                                    </div>
                                <?php endif; ?>
                            </span>
                            <div class="overflow-hidden">
                                <div class="fw-bold text-dark text-truncate small"><?= esc($displayUsername) ?></div>
                                <div class="text-muted text-truncate" style="font-size: 0.75rem;"><?= esc($currentEmail) ?></div>
                                <span class="badge <?= $badgeClass ?> mt-1" style="font-size: 0.68rem;"><?= $roleLabel ?></span>
                            </div>
                        </div>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item py-2 small" id="btnOpenProfileModal">
                            <i class="fa-solid fa-id-card text-primary me-2" style="width: 16px;"></i> My Profile &amp; Picture
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item py-2 small" id="btnOpenWallpaperModal">
                            <i class="fa-solid fa-image text-info me-2" style="width: 16px;"></i> Wallpaper
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item py-2 small" id="btnRefreshSession">
                            <i class="fa-solid fa-arrows-rotate text-success me-2" style="width: 16px;"></i> Refresh Session
                        </button>
                    </li>
                    <li><hr class="dropdown-divider my-0"></li>
                    <li>
                        <a class="dropdown-item py-2 small text-danger fw-semibold" href="<?= base_url('forms/logout') ?>">
                            <i class="fa-solid fa-right-from-bracket me-2" style="width: 16px;"></i> Logout
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>

    <div id="layoutSidenav" style="background: rgba(0, 0, 0, <?= $isWallpaperPreset ? '0.45' : '0.2' ?>);">

        <div id="layoutSidenav_nav">
            <nav class="sb-sidenav accordion sb-sidenav-dark">
                <div class="sb-sidenav-menu">
                    <div class="nav">
                        <?php $role = (int)session('role'); ?>

                        <?php if (in_array($role, [1, 2, 3], true)): ?>
                            <div class="sb-sidenav-menu-heading">Main</div>
                            <a class="nav-link" href="<?= base_url('/') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-gauge-high"></i></div>
                                Dashboard
                            </a>
                        <?php endif; ?>

                        <?php if (in_array($role, [1, 2, 3], true)): ?>
                            <div class="sb-sidenav-menu-heading">Specimen</div>

                            <a class="nav-link" href="<?= base_url('specimen') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-vial-circle-check text-success"></i></div>
                                <span class="text-success fw-bold">New Entry</span>
                            </a>

                            <a class="nav-link" href="<?= base_url('specimen/all_list') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-vials"></i></div>
                                List & Containers
                            </a>
                            <a class="nav-link" href="<?= base_url('specimen/disposal') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-dumpster-fire"></i></div>
                                Disposal Management
                            </a>
                        <?php endif; ?>

                        <?php if (in_array($role, [2, 3], true)): ?>
                            <div class="sb-sidenav-menu-heading">Reports</div>
                            <a class="nav-link" href="<?= base_url('reports') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-chart-pie"></i></div>
                                Centralized Reports
                            </a>

                            <div class="sb-sidenav-menu-heading">Management</div>
                            <a class="nav-link" href="<?= base_url('role') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-user-gear"></i></div>
                                Users
                                <?php if ($pendingUsersCount > 0): ?>
                                    <span class="badge bg-danger rounded-pill ms-auto small" style="font-size: 0.7rem;"><?= $pendingUsersCount ?></span>
                                <?php endif; ?>
                            </a>
                            <a class="nav-link" href="<?= base_url('maintenance') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                                Maintenance
                            </a>
                            <a class="nav-link <?= url_is('admin/audit-trail*') ? 'active' : '' ?>" href="<?= base_url('admin/audit-trail') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                                Audit Trail Log
                            </a>
                        <?php endif; ?>

                        <?php if ((int)session()->get('role') === 3): ?>
                            <div class="sb-sidenav-menu-heading">System Admin</div>

                            <a class="nav-link <?= (url_is('admin/settings')) ? 'active' : '' ?> <?= $isMaintenanceActive ? 'maintenance-active-blink' : '' ?>" href="<?= base_url('admin/settings') ?>">
                                <div class="sb-nav-link-icon">
                                    <i class="fa-solid fa-gear <?= $isMaintenanceActive ? 'text-danger' : 'text-warning' ?>"></i>
                                </div>
                                Settings

                                <?php if ($isMaintenanceActive): ?>
                                    <span class="badge bg-danger ms-auto text-white small" style="font-size: 0.65rem;">ON</span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>

                        <?php if (!session()->has('logged_in') || !session()->get('logged_in')): ?>
                            <div class="sb-sidenav-menu-heading">Access</div>
                            <a class="nav-link" href="<?= base_url('newuser') ?>">
                                <div class="sb-nav-link-icon"><i class="fa-solid fa-user-plus"></i></div>
                                New User Request
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="sb-sidenav-footer">
                    <div class="small text-muted"><i>Logged in as:</i></div>
                    <div class="small">
                        <i class="text-white-50" style="font-size: 0.7rem;">
                            <?= session('email') ?? 'unregistered_guest' ?>
                        </i>
                    </div>
                </div>
            </nav>
        </div>

        <?= $this->renderSection('content') ?>

    </div>

    <?php
    // RBM-119: Pemberitahuan sesi impersonation (ujian admin) — sentiasa kelihatan
    $impersonator = session('impersonator');
    ?>
    <?php if (is_array($impersonator) && ! empty($impersonator['email'])): ?>
        <?php
        $impRole      = (int) session('role');
        $impRoleLabel = $impRole === 1 ? 'User' : ($impRole === 2 ? 'Superuser' : 'Admin');
        $impStartedAt = (int) ($impersonator['started_at'] ?? time());
        ?>
        <style>
            #impersonationFloat {
                position: fixed;
                right: 20px;
                bottom: 20px;
                z-index: 1080;
                width: 340px;
                max-width: calc(100vw - 40px);
                background: #fff8e1;
                border: 1px solid #ffc107;
                border-left: 5px solid #ffc107;
                border-radius: 10px;
                padding: 14px 16px 12px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            }
            @media (max-width: 576px) {
                #impersonationFloat {
                    right: 10px;
                    left: 10px;
                    bottom: 10px;
                    width: auto;
                }
            }
        </style>

        <div id="impersonationFloat">
            <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fa-solid fa-user-secret text-warning fs-5 mt-1"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold small text-dark">Impersonation session active</div>
                    <div class="small text-secondary">
                        Logged in as <b><?= esc(session('email') ?? 'unknown') ?></b>
                        <span class="badge bg-secondary ms-1"><?= esc($impRoleLabel) ?></span>
                    </div>
                    <div class="small text-muted">
                        Admin: <?= esc($impersonator['email']) ?>
                        · Elapsed: <span id="impersonationElapsed">0m 00s</span>
                    </div>
                </div>
            </div>

            <form action="<?= base_url('admin/impersonate/stop') ?>" method="POST" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-dark w-100 fw-semibold">
                    <i class="fa-solid fa-rotate-left me-1"></i>Return to Admin Account
                </button>
            </form>
        </div>

        <script>
            (function () {
                const startedAt = <?= (int) $impStartedAt ?> * 1000;
                const el = document.getElementById('impersonationElapsed');
                if (!el) return;

                function render() {
                    const total = Math.max(0, Math.floor((Date.now() - startedAt) / 1000));
                    const mins = Math.floor(total / 60);
                    const secs = total % 60;
                    el.textContent = mins + 'm ' + String(secs).padStart(2, '0') + 's';
                }

                render();
                setInterval(render, 1000);
            })();
        </script>
    <?php endif; ?>

    <script src="<?= base_url('js/vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
    <script>
        // RBM-88: Global CSRF header for all jQuery AJAX (DataTables, $.post, $.ajax)
        (function () {
            if (!window.jQuery) return;
            var meta  = document.querySelector('meta[name="csrf-token"]');
            var token = meta ? meta.getAttribute('content') : '';
            if (token) {
                jQuery.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });
            }
            // RBM-196: skop unit halaman ini, supaya pelayan boleh mengesan tab lama
            var unitView = document.querySelector('meta[name="unit-view"]');
            if (unitView) {
                jQuery.ajaxSetup({ headers: { 'X-Unit-View': unitView.getAttribute('content') } });
            }
        })();
    </script>
    <script src="<?= base_url('js/vendor/bootstrap/5.2.3/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.js') ?>"></script>
    <script src="<?= base_url('js/vendor/datatables/1.13.6/dataTables.bootstrap5.min.js') ?>"></script>
    <script src="<?= base_url('js/vendor/jsbarcode/JsBarcode.all.min.js') ?>"></script>
    <script src="<?= base_url('js/scripts.js') ?>"></script>

    <script type="text/javascript">
        $(document).ready(function() {

            <?php if (!empty($systemState['pre_lockdown_minutes'])): ?>
            const preLockHtml = `<div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between gap-2 mt-3 mb-0" role="alert">
                <div>
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <strong>Scheduled Maintenance Notice:</strong> System lockdown begins in approximately <strong><?= (int)$systemState['pre_lockdown_minutes'] ?> minute(s)</strong> (<?= esc(date('d M Y, H:i', strtotime($systemState['start_at']))) ?>). Please save your work.
                </div>
            </div>`;
            $('#layoutSidenav_content main .container-fluid').first().prepend(preLockHtml);
            <?php endif; ?>

            <?php if (!empty($systemState['announcement_active']) && !empty($systemState['announcement_text'])): ?>
            const annKey = 'dismissed_ann_' + <?= json_encode(md5($systemState['announcement_type'] . '|' . $systemState['announcement_text'])) ?>;
            if (!sessionStorage.getItem(annKey)) {
                const annType = <?= json_encode($systemState['announcement_type']) ?>;
                const annText = <?= json_encode($systemState['announcement_text']) ?>;
                const annHtml = `<div class="alert alert-${annType} alert-dismissible fade show border-0 shadow-sm mt-3 mb-0" role="alert" id="globalSystemAnnouncement">
                    <i class="fa-solid fa-bullhorn me-2"></i>
                    <strong>System Announcement:</strong> <span class="announcement-msg"></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
                const $container = $('#layoutSidenav_content main .container-fluid').first();
                $container.prepend(annHtml);
                $container.find('#globalSystemAnnouncement .announcement-msg').text(annText);
                $container.find('#globalSystemAnnouncement').on('closed.bs.alert', function() {
                    sessionStorage.setItem(annKey, '1');
                });
            }
            <?php endif; ?>
        });

        $(document).ready(function() {
            const currentUrl = window.location.href.split('#')[0].split('?')[0];

            $('.sb-sidenav .nav a.nav-link').each(function() {
                const linkUrl = this.href;

                if (currentUrl === linkUrl) {
                    $(this).addClass('active');

                    const parentCollapse = $(this).closest('.collapse');
                    if (parentCollapse.length > 0) {
                        parentCollapse.addClass('show');
                        const parentTrigger = $(`.nav-link[data-bs-target="#${parentCollapse.attr('id')}"]`);
                        parentTrigger.removeClass('collapsed');
                    }
                }
            });
        });

        // Global AJAX Error Interceptor untuk Sesi Tamat Tempoh (HTTP 401)
        if (typeof $.fn.dataTable !== 'undefined') {
            $.fn.dataTable.ext.errMode = 'none'; // Elakkan pop-up alert lalai DataTables
        }

        let isSessionExpiredModalOpen = false;
        $(document).ajaxError(function(event, jqXHR) {
            if (jqXHR.status === 401 && !isSessionExpiredModalOpen) {
                isSessionExpiredModalOpen = true;

                const payload       = jqXHR.responseJSON || {};
                const isMaintenance = payload.logout_reason === 'maintenance';
                const targetUrl     = payload.redirect || "<?= base_url('forms/logout?reason=timeout') ?>";

                Swal.fire({
                    icon: 'warning',
                    title: isMaintenance ? 'Maintenance In Progress' : 'Session Expired',
                    text: isMaintenance
                        ? 'The system is currently under maintenance. You will be redirected to the logout page.'
                        : 'Your session expired due to inactivity. You will be redirected to the logout page.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0d6efd',
                    allowOutsideClick: false
                }).then(function() {
                    window.location.href = targetUrl;
                });
            }
        });

        // =========================================================================
        // USER PROFILE AVATAR & SESSION CONTROLS (NAVBAR DROPDOWN)
        // =========================================================================
        let layoutAvatarUrl = <?= json_encode($avatarUrl ?? '') ?>;
        let layoutCsrfName  = '<?= csrf_token() ?>';
        let layoutCsrfHash  = '<?= csrf_hash() ?>';
        const layoutUserInfo = {
            username: <?= json_encode($displayUsername ?? 'User') ?>,
            email: <?= json_encode($currentEmail ?? '') ?>,
            role: <?= json_encode($roleLabel ?? 'User') ?>,
            units: <?= json_encode($unitNamesString ?: 'Assigned Units') ?>
        };

        // Wallpaper presets (bertema makmal) + video asal
        const wallpaperCatalog = <?= json_encode(array_map(function ($w) {
            return [
                'key'   => $w['key'],
                'label' => $w['label'],
                'thumb' => base_url('assets/wallpapers/' . $w['key'] . '.svg'),
            ];
        }, $wallpaperCatalog)) ?>;
        let layoutWallpaperKey = <?= json_encode($wallpaperKey) ?>;
        const layoutVideoUrl = <?= json_encode(base_url('assets/videos/bloodflow.mp4')) ?>;

        function applyWallpaper(key, url) {
            if (key === 'video') {
                $('#bg-wallpaper').remove();
                if ($('#bg-video').length === 0) {
                    $('body').prepend(`<video autoplay muted loop id="bg-video"><source src="${layoutVideoUrl}" type="video/mp4"></video>`);
                }
                $('#layoutSidenav').css('background', 'rgba(0, 0, 0, 0.2)');
            } else {
                $('#bg-video').remove();
                if ($('#bg-wallpaper').length === 0) {
                    $('body').prepend('<img id="bg-wallpaper" alt="">');
                }
                $('#bg-wallpaper').attr('src', url);
                $('#layoutSidenav').css('background', 'rgba(0, 0, 0, 0.45)');
            }
        }

        function syncAvatarElements(newUrl) {
            layoutAvatarUrl = newUrl || '';
            const initial = (layoutUserInfo.username || 'U').charAt(0).toUpperCase();

            if (layoutAvatarUrl) {
                $('#navAvatarWrapper').html(`<img src="${layoutAvatarUrl}" id="navAvatarImg" class="rounded-circle border border-secondary" style="width: 30px; height: 30px; object-fit: cover;" alt="Avatar">`);
                $('#dropdownAvatarWrapper').html(`<img src="${layoutAvatarUrl}" class="rounded-circle border" style="width: 40px; height: 40px; object-fit: cover;" alt="Avatar">`);
            } else {
                $('#navAvatarWrapper').html('<i class="fas fa-user-circle fa-lg"></i>');
                $('#dropdownAvatarWrapper').html(`<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; font-size: 1rem;">${initial}</div>`);
            }
        }

        $(document).on('click', '#btnOpenProfileModal', function() {
            const initial = (layoutUserInfo.username || 'U').charAt(0).toUpperCase();
            const previewHtml = layoutAvatarUrl
                ? `<img src="${layoutAvatarUrl}" id="modalAvatarPreview" class="rounded-circle border shadow-sm" style="width: 88px; height: 88px; object-fit: cover;" alt="Avatar">`
                : `<div id="modalAvatarPlaceholder" class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 88px; height: 88px; font-size: 2rem;">${initial}</div><img src="" id="modalAvatarPreview" class="rounded-circle border shadow-sm d-none" style="width: 88px; height: 88px; object-fit: cover;" alt="Avatar">`;

            Swal.fire({
                title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-id-card text-primary me-2"></i>My Profile &amp; Picture</div>',
                html: `
                    <div class="text-start small">
                        <div class="text-center mb-3">
                            ${previewHtml}
                            <div class="mt-2 d-flex justify-content-center gap-2">
                                <label for="avatarFileInput" class="btn btn-outline-primary btn-sm mb-0" style="cursor: pointer;">
                                    <i class="fa-solid fa-camera me-1"></i> Choose Photo
                                </label>
                                <input type="file" id="avatarFileInput" class="d-none" accept="image/png,image/jpeg,image/webp">
                                ${layoutAvatarUrl ? '<button type="button" class="btn btn-outline-danger btn-sm" id="btnRemoveAvatar"><i class="fa-solid fa-trash me-1"></i> Remove</button>' : ''}
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">JPG, PNG or WEBP (Max 2MB)</div>
                        </div>
                        <table class="table table-sm table-bordered mb-0" style="font-size: 0.82rem;">
                            <tr><td class="bg-light text-muted fw-semibold" style="width: 35%;">Username</td><td class="fw-bold text-dark">${$('<div>').text(layoutUserInfo.username).html()}</td></tr>
                            <tr><td class="bg-light text-muted fw-semibold">Email</td><td class="text-dark">${$('<div>').text(layoutUserInfo.email).html()}</td></tr>
                            <tr><td class="bg-light text-muted fw-semibold">Role</td><td><span class="badge bg-secondary">${$('<div>').text(layoutUserInfo.role).html()}</span></td></tr>
                            <tr><td class="bg-light text-muted fw-semibold">Assigned Units</td><td class="text-dark">${$('<div>').text(layoutUserInfo.units).html()}</td></tr>
                        </table>
                    </div>
                `,
                width: '480px',
                showCancelButton: true,
                confirmButtonText: '<i class="fa-solid fa-upload me-1"></i> Save Photo',
                cancelButtonText: 'Close',
                confirmButtonColor: '#0d6efd',
                didOpen: () => {
                    $('#avatarFileInput').on('change', function() {
                        const file = this.files[0];
                        if (!file) return;
                        if (file.size > 2 * 1024 * 1024) {
                            Swal.showValidationMessage('Image size must not exceed 2MB.');
                            this.value = '';
                            return;
                        }
                        Swal.resetValidationMessage();
                        const reader = new FileReader();
                        reader.onload = function(ev) {
                            $('#modalAvatarPlaceholder').addClass('d-none');
                            $('#modalAvatarPreview').attr('src', ev.target.result).removeClass('d-none');
                        };
                        reader.readAsDataURL(file);
                    });

                    $('#btnRemoveAvatar').on('click', function() {
                        const postData = {};
                        postData[layoutCsrfName] = layoutCsrfHash;
                        $.post("<?= base_url('profile/removeAvatar') ?>", postData, function(res) {
                            if (res.csrf_token) layoutCsrfName = res.csrf_token;
                            if (res.csrf_hash) layoutCsrfHash = res.csrf_hash;
                            $('input[name="' + layoutCsrfName + '"]').val(layoutCsrfHash);

                            if (res.success) {
                                syncAvatarElements('');
                                Swal.fire({ icon: 'success', title: 'Removed', text: res.message, timer: 1300, showConfirmButton: false });
                            } else {
                                Swal.fire('Error', res.message || 'Could not remove photo.', 'error');
                            }
                        }, 'json');
                    });
                },
                preConfirm: () => {
                    const fileInput = document.getElementById('avatarFileInput');
                    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                        Swal.showValidationMessage('Please choose an image file first, or click Close.');
                        return false;
                    }
                    const formData = new FormData();
                    formData.append('avatar', fileInput.files[0]);
                    formData.append(layoutCsrfName, layoutCsrfHash);

                    return $.ajax({
                        url: "<?= base_url('profile/uploadAvatar') ?>",
                        method: "POST",
                        data: formData,
                        processData: false,
                        contentType: false,
                        dataType: "json"
                    }).then(res => {
                        if (res.csrf_token) layoutCsrfName = res.csrf_token;
                        if (res.csrf_hash) layoutCsrfHash = res.csrf_hash;
                        $('input[name="' + layoutCsrfName + '"]').val(layoutCsrfHash);

                        if (!res.success) {
                            Swal.showValidationMessage(res.message || 'Upload failed.');
                            return false;
                        }
                        return res;
                    }).catch((xhr) => {
                        const detail = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : (xhr && xhr.status ? `Server error (HTTP ${xhr.status} ${xhr.statusText || ''})` : 'Network error.');
                        Swal.showValidationMessage('Upload failed: ' + detail);
                        return false;
                    });
                }
            }).then(result => {
                if (result.isConfirmed && result.value && result.value.avatar_url) {
                    syncAvatarElements(result.value.avatar_url);
                    Swal.fire({
                        icon: 'success',
                        title: 'Profile Updated',
                        text: result.value.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                }
            });
        });

        $(document).on('click', '#btnOpenWallpaperModal', function() {
            let selectedKey = layoutWallpaperKey;

            const tileHtml = wallpaperCatalog.map(function(w) {
                return `
                    <div class="col-6 col-md-4">
                        <button type="button" class="wallpaper-tile btn btn-light w-100 p-1 border rounded-3 text-decoration-none position-relative" data-key="${w.key}" data-url="${w.thumb}">
                            <img src="${w.thumb}" alt="${w.label}" class="w-100 rounded-2 d-block" style="aspect-ratio: 16 / 9; object-fit: cover;">
                            <span class="d-block small mt-1 text-truncate">${w.label}</span>
                            <span class="wallpaper-check badge bg-primary position-absolute top-0 end-0 m-1 d-none"><i class="fa-solid fa-check"></i></span>
                        </button>
                    </div>`;
            }).join('');

            const videoTile = `
                <div class="col-6 col-md-4">
                    <button type="button" class="wallpaper-tile btn btn-light w-100 p-1 border rounded-3 text-decoration-none position-relative" data-key="video" data-url="">
                        <div class="w-100 rounded-2 d-flex align-items-center justify-content-center bg-dark text-info" style="aspect-ratio: 16 / 9;">
                            <i class="fa-solid fa-film fa-2x"></i>
                        </div>
                        <span class="d-block small mt-1 text-truncate">Video Asal (Default)</span>
                        <span class="wallpaper-check badge bg-primary position-absolute top-0 end-0 m-1 d-none"><i class="fa-solid fa-check"></i></span>
                    </button>
                </div>`;

            const refreshSelection = function() {
                $('.wallpaper-tile', Swal.getHtmlContainer()).each(function() {
                    const isSelected = String($(this).data('key')) === selectedKey;
                    $(this).toggleClass('border-primary shadow', isSelected).toggleClass('border', !isSelected);
                    $(this).find('.wallpaper-check').toggleClass('d-none', !isSelected);
                });
            };

            Swal.fire({
                title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-image text-info me-2"></i>Wallpaper</div>',
                html: `
                    <div class="text-start small">
                        <p class="text-muted mb-2">Pilih latar belakang paparan untuk akaun anda. Pilihan disimpan di pelayan dan hanya memberi kesan kepada akaun ini.</p>
                        <div class="row g-2">${tileHtml}${videoTile}</div>
                    </div>
                `,
                width: '720px',
                showCancelButton: true,
                confirmButtonText: '<i class="fa-solid fa-check me-1"></i> Apply',
                cancelButtonText: 'Close',
                confirmButtonColor: '#0d6efd',
                didOpen: function() {
                    refreshSelection();
                    $('.wallpaper-tile', Swal.getHtmlContainer()).on('click', function() {
                        selectedKey = String($(this).data('key'));
                        refreshSelection();
                    });
                },
                preConfirm: function() {
                    if (!selectedKey) {
                        Swal.showValidationMessage('Please select a wallpaper first.');
                        return false;
                    }
                    return selectedKey;
                }
            }).then(function(result) {
                if (!result.isConfirmed || !result.value) return;

                const postData = {};
                postData[layoutCsrfName] = layoutCsrfHash;
                postData['key'] = result.value;

                $.post("<?= base_url('profile/setWallpaper') ?>", postData, function(res) {
                    if (res.csrf_token) layoutCsrfName = res.csrf_token;
                    if (res.csrf_hash) layoutCsrfHash = res.csrf_hash;
                    $('input[name="' + layoutCsrfName + '"]').val(layoutCsrfHash);

                    if (!res.success) {
                        Swal.fire('Error', res.message || 'Could not save wallpaper.', 'error');
                        return;
                    }

                    layoutWallpaperKey = res.key;
                    applyWallpaper(res.key, res.wallpaper_url);
                    Swal.fire({
                        icon: 'success',
                        title: 'Wallpaper Updated',
                        text: res.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                }, 'json').fail(function(xhr) {
                    const detail = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : (xhr && xhr.status ? 'Server error (HTTP ' + xhr.status + ')' : 'Network error.');
                    Swal.fire('Error', detail, 'error');
                });
            });
        });

        $(document).on('click', '#btnRefreshSession', function() {
            let data = {};
            data['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
            $.post("<?= base_url('profile/refreshSession') ?>", data, function(res) {
                if (res && res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Session Refreshed',
                        text: res.message + ' (' + res.server_time + ')',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500
                    });
                }
            });
        });
    </script>

    <?php if ($dailyBackupStatus === 'due'): ?>
        <script>
            // RBM-198: backup harian automatik — berjalan senyap selepas halaman siap dimuat
            window.addEventListener('load', function () {
                setTimeout(function () {
                    fetch('<?= esc(parse_url(base_url('system/daily-backup'), PHP_URL_PATH), 'js') ?>', {
                        method: 'POST',
                        credentials: 'same-origin',
                        keepalive: true,
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_hash() ?>' }
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            // RBM-199: kemas kini Last backup di bar atas
                            const line = document.getElementById('navLastBackup');
                            if (line && (data.status === 'done' || data.status === 'failed')) {
                                const done = data.status === 'done';
                                line.querySelector('.backup-dot').style.color = done ? '#28c76f' : '#ffc107';
                                if (done) line.querySelector('.backup-time').textContent = data.last_backup;
                                line.querySelector('.backup-note').textContent = done ? '' : "(today's backup not completed)";
                                line.title = line.textContent.replace(/\s+/g, ' ').trim().replace(/^\S+ /, '');
                            }
                            document.dispatchEvent(new CustomEvent('idam:daily-backup', { detail: data.status }));
                        })
                        .catch(function () { /* gagal senyap; halaman seterusnya akan mencuba semula */ });
                }, 1500);
            });
        </script>
    <?php endif; ?>

    <!-- ========================================================= -->
    <!-- FOOTER — Sistem Kredit                                      -->
    <!-- ========================================================= -->
    <footer class="text-center text-muted py-3 border-top small">
        Developed by <strong>JTM HoSZA</strong> &copy; 2026 &nbsp;|&nbsp; i-DAM System &nbsp;|&nbsp;
        <small>Best viewed with Microsoft Edge / Google Chrome</small>
    </footer>
</body>

</html>