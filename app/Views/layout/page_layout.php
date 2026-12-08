<!DOCTYPE html>
<html lang="en">

<?php
// Semakan status penyelenggaraan & pengumuman global secara live
$dbConnection = \Config\Database::connect();
$systemState = \App\Libraries\SystemSettingsService::getMaintenanceState($dbConnection);
$isMaintenanceActive = $systemState['is_active'];
$pendingUsersCount = $dbConnection->table('users')->where('status', 0)->countAllResults();
?>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>iDam HoSZA</title>

    <link href="<?= base_url('css/styles.css') ?>" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        #bg-video {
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
    </style>
</head>

<body class="sb-nav-fixed">

    <video autoplay muted loop id="bg-video">
        <source src="<?= base_url('assets/videos/bloodflow.mp4') ?>" type="video/mp4">
    </video>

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

            if ($role === 3) {
                $unitNamesString = 'All Units Workspaces';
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

            <?php if (!empty($unitNamesString)): ?>
                <span class="text-white-50 small me-2 border-end pe-2">
                    <i class="fa-solid fa-building-user me-1 text-info"></i> <?= esc($unitNamesString) ?>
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
            <!-- Theme Toggle Button -->
            <li class="nav-item">
                <button type="button" class="nav-link px-3 py-2" id="btnThemeToggle" aria-label="Pilih tema" style="display: flex; align-items: center; gap: 4px; color: #6c757d; border: 1px solid #dee2e6; border-radius: 4px; padding: 4px 8px;">
                    <i class="fa-solid fa-moon text-warning" id="themeIconNight"></i>
                    <span class="d-none d-sm-inline">Gelap</span>
                    <i class="fa-solid fa-sun text-primary" id="themeIconDay"></i>
                    <span class="d-sm-none">Tema</span>
                </button>
            </li>
        </ul>
    </nav>

    <div id="layoutSidenav">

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

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <script src="<?= base_url('js/scripts.js') ?>"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            flatpickr("#daterange", {
                mode: "range",
                dateFormat: "d-m-Y",
                allowInput: true
            });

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

            flatpickr("#daterange", {
                mode: "range",
                dateFormat: "d-m-Y",
                allowInput: true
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
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesi Tamat Tempoh',
                    text: 'Sesi anda telah tamat tempoh kerana tiada aktiviti. Anda akan dialihkan ke halaman log keluar.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0d6efd',
                    allowOutsideClick: false
                }).then(function() {
                    window.location.href = "<?= base_url('forms/logout') ?>";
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

        $(document).on('click', '#btnRefreshSession', function() {
            $.getJSON("<?= base_url('profile/refreshSession') ?>", function(res) {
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
</body>

</html>