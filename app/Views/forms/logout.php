<?php
/**
 * Halaman log keluar tunggal untuk semua sebab keluar.
 * `$reason` ditentukan oleh SessionController::logoutPage():
 *   - manual      : pengguna klik Log Keluar
 *   - timeout     : sesi tamat kerana tiada aktiviti
 *   - maintenance : dipaksa keluar kerana Mod Penyelenggaraan
 */
$reason = $reason ?? 'manual';

$pageMeta = [
    'manual' => [
        'title'     => 'Logged Out Successfully',
        'heading'   => 'Session Terminated',
        'icon'      => 'fa-circle-check',
        'iconColor' => '#28a745',
        'accent'    => '#28a745',
        'subtitle'  => 'You have been safely logged out of the i-DAM System.',
    ],
    'timeout' => [
        'title'     => 'Session Expired',
        'heading'   => 'Session Expired',
        'icon'      => 'fa-clock',
        'iconColor' => '#ffc107',
        'accent'    => '#ffc107',
        'subtitle'  => 'Your session was closed automatically after a period of inactivity.',
    ],
    'maintenance' => [
        'title'     => 'Maintenance In Progress',
        'heading'   => 'Maintenance In Progress',
        'icon'      => 'fa-screwdriver-wrench',
        'iconColor' => '#ffc107',
        'accent'    => '#dc3545',
        'subtitle'  => 'Access is temporarily restricted while maintenance is carried out.',
    ],
];

$meta = $pageMeta[$reason] ?? $pageMeta['manual'];

$message = '';

if ($reason === 'timeout') {
    $message = !empty($infoMessage)
        ? $infoMessage
        : 'Your session expired due to inactivity. Please log in again via the UniSZA portal.';
} elseif ($reason === 'maintenance') {
    $maintenanceReason = trim((string) $maintenanceReason);
    $maintenanceEta    = trim((string) $maintenanceEta);

    if ($maintenanceReason !== '' && ! preg_match('/[.!?]$/', $maintenanceReason)) {
        $maintenanceReason .= '.';
    }

    $message = $maintenanceReason !== ''
        ? $maintenanceReason
        : 'The i-DAM system is currently under maintenance.';

    if ($maintenanceEta !== '') {
        $message .= ' Estimated completion: ' . $maintenanceEta . '.';
    }
} elseif (!empty($infoMessage)) {
    $message = $infoMessage;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="5;url=https://istaff.unisza.edu.my/" />
    <title>i-DAM | <?= esc($meta['title']) ?></title>
    <link href="<?= base_url('css/styles.css') ?>" rel="stylesheet" />
    <script src="<?= base_url('js/vendor/fontawesome/all.js') ?>" crossorigin="anonymous"></script>
    <style>
        body { 
            background-color: #1a1a1a; 
            color: #fff; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            height: 100vh; 
            margin: 0; 
        }
        .logout-box { 
            text-align: center; 
            background: #2d2d2d; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.4); 
            max-width: 460px; 
            width: 90%; 
            border-top: 5px solid <?= esc($meta['accent'], 'attr') ?>; 
        }
        .icon-lock { 
            font-size: 3.2rem; 
            color: <?= esc($meta['iconColor'], 'attr') ?>; 
            margin-bottom: 18px; 
        }
        .redirect-notice {
            background: rgba(13, 110, 253, 0.12);
            border: 1px solid rgba(13, 110, 253, 0.35);
            border-radius: 8px;
            padding: 14px;
            margin-top: 25px;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<div class="logout-box">
    <div class="icon-lock">
        <i class="fa-solid <?= esc($meta['icon'], 'attr') ?>"></i>
    </div>
    <h2 class="fw-bold mb-2"><?= esc($meta['heading']) ?></h2>
    <p class="text-muted mb-1"><?= esc($meta['subtitle']) ?></p>
    <p class="text-secondary small mb-0">Please login again via the UniSZA portal to continue.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-warning text-dark mt-3 mb-1 small shadow-sm text-start" style="background-color: #fff3cd; border-color: #ffecb5; padding: 10px 14px; border-radius: 6px;">
            <i class="fa-solid fa-triangle-exclamation me-1 text-warning"></i>
            <?= esc($message) ?>
        </div>
    <?php endif; ?>

    <div class="redirect-notice text-light">
        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
        <span>Redirecting to UniSZA iStaff Portal in <b id="countdown" class="text-warning fs-5">5</b> seconds...</span>
    </div>

    <p style="font-size: 11px; color: #777; margin-top: 25px; margin-bottom: 0;">&copy; Hospital Sultan Zainal Abidin (HoSZA)</p>
</div>

<script>
    let secondsLeft = 5;
    const countdownEl = document.getElementById('countdown');
    const targetUrl = 'https://istaff.unisza.edu.my/';

    const timer = setInterval(function() {
        secondsLeft--;
        if (countdownEl) {
            countdownEl.textContent = secondsLeft;
        }
        if (secondsLeft <= 0) {
            clearInterval(timer);
            window.location.href = targetUrl;
        }
    }, 1000);
</script>

</body>
</html>
