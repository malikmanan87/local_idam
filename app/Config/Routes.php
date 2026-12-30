<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

/* ----------------- OPEN ROUTES ----------------- */
// New user registration (open, no session required)
$routes->get('newuser', 'UserController::newUser');
$routes->post('newuser/submit', 'UserController::submitNewuser');

// Updated forms group using SessionController for custom logout view
$routes->group('forms', ['namespace' => 'App\Controllers'], function ($routes) {
    $routes->get('logout', 'SessionController::logoutPage');

    // Optional: Re-enable these if you still need mock session testing during transition
    $routes->get('session', 'SessionController::index');
    $routes->post('session/set', 'SessionController::set');
});

/* ----------------- DASHBOARD ----------------- */
// Dashboard (requires login)
$routes->get('/', 'DashboardController::index', ['filter' => 'role:1,2,3']);

/* ----------------- PROFILE & SESSION ----------------- */
$routes->group('profile', ['filter' => 'role:1,2,3'], function ($routes) {
    $routes->get('avatar/(:num)', 'SessionController::avatar/$1');
    $routes->post('uploadAvatar', 'SessionController::uploadAvatar');
    $routes->post('removeAvatar', 'SessionController::removeAvatar');
    $routes->post('setWallpaper', 'SessionController::setWallpaper');
    $routes->post('refreshSession', 'SessionController::refreshSession');
});

// RBM-198: Backup harian automatik (dicetuskan senyap oleh page_layout.php)
$routes->post('system/daily-backup', 'DailyBackupController::run', ['filter' => 'role:1,2,3']);

// RBM-196: Admin memilih unit yang dipaparkan (Unit View)
$routes->post('admin/unit-view', 'UnitViewController::set', ['filter' => 'role:3']);

/* ----------------- MAINTENANCE ----------------- */
$routes->group('maintenance', ['filter' => 'role:2,3'], function ($routes) {
    $routes->get('/', 'MaintenanceController::index');
    $routes->post('updateStatus/(:num)', 'MaintenanceController::updateStatus/$1');
    $routes->post('addContainer', 'MaintenanceController::addContainer');
    $routes->post('deleteContainer', 'MaintenanceController::deleteContainer');
    $routes->get('nextContainerNumber/(:num)', 'MaintenanceController::nextContainerNumber/$1');
    $routes->post('createUnit', 'MaintenanceController::createUnit');
    $routes->post('updateUnit/(:num)', 'MaintenanceController::updateUnit/$1');
    $routes->post('createStorage', 'MaintenanceController::createStorage');
    $routes->post('updateStorage/(:num)', 'MaintenanceController::updateStorage/$1');
    $routes->post('relocateStorage', 'MaintenanceController::relocateStorage');
    $routes->post('createContainer', 'MaintenanceController::createContainer');
    $routes->post('updateContainer/(:num)', 'MaintenanceController::updateContainer/$1');
});

/* ----------------- USERS & ROLES ----------------- */
$routes->group('', ['filter' => 'role:2,3'], function ($routes) {
    $routes->get('users', 'UserController::users');

    $routes->get('role', 'RoleController::index');
    $routes->post('role/approve/(:num)', 'RoleController::approve/$1');
    $routes->post('role/reject/(:num)', 'RoleController::reject/$1');
    $routes->post('role/restore/(:num)', 'RoleController::restore/$1');
    $routes->post('role/changeRole/(:num)/(:num)', 'RoleController::changeRole/$1/$2');
    $routes->post('role/changeStatus/(:num)/(:num)', 'RoleController::changeStatus/$1/$2');
    $routes->post('role/changeUnit/(:num)/(:num)', 'RoleController::changeUnit/$1/$2');
    $routes->post('role/changeUnitMultiple', 'RoleController::changeUnitMultiple');
});

/* ----------------- SPECIMEN ----------------- */
$routes->group('specimen', ['filter' => 'role:1,2,3'], function ($routes) {
    $routes->get('/', 'SpecimenController::index');
    $routes->get('storages/(:any)', 'SpecimenController::getStorages/$1');
    $routes->get('containers/numbers/(:num)', 'SpecimenController::getContainerNumbers/$1');
    $routes->get('containers/today/(:num)/(:num)', 'SpecimenController::getTodayContainers/$1/$2');
    $routes->get('specimens/(:num)', 'SpecimenController::getSpecimens/$1');
    $routes->get('registeredList/(:num)', 'SpecimenController::registeredList/$1');
    $routes->post('cancel', 'SpecimenController::cancel');
    $routes->get('all_list', 'SpecimenController::all_list');
    $routes->post('allSpecimensAjax', 'SpecimenController::allSpecimensAjax');

    // NEW ISOLATED ROUTES FOR BULK OPERATION WORKFLOWS
    $routes->get('bulk', 'SpecimenController::index'); // Opens the new view
    $routes->post('saveBulk', 'SpecimenController::saveBulk'); // Form destination endpoint

});

$routes->group('specimen', ['filter' => 'role:1,2,3'], function ($routes) {
    $routes->get('disposal', 'SpecimenController::disposal');
    $routes->post('disposeSelectedAjax', 'SpecimenController::disposeSelectedAjax');
    $routes->post('disposeAllQueueAjax', 'SpecimenController::disposeAllQueueAjax');
    $routes->post('disposalAjax', 'SpecimenController::disposalAjax');
    $routes->post('requestDisposeAll', 'SpecimenController::requestDisposeAll');
    $routes->post('requestDisposeSelected', 'SpecimenController::requestDisposeSelected');
    $routes->get('disposal/details', 'SpecimenController::getReadyToDispose');
});

// /* ----------------- REPORTS ----------------- */
// $routes->get('reports', 'ReportController::index', ['filter' => 'role:1,2,3']);
// $routes->get('reports/disposal_report', 'ReportController::disposal_report', ['filter' => 'role:1,2,3']);
// $routes->get('get-storage-by-unit', 'ReportController::getStorageByUnit');

/* ----------------- REPORTS ----------------- */
// Menyisihkan role:1 (User biasa) daripada hak akses melayari modul laporan
$routes->get('reports', 'ReportController::index', ['filter' => 'role:2,3']);
$routes->get('get-storage-by-unit', 'ReportController::getStorageByUnit', ['filter' => 'role:2,3']);
$routes->post('reports/disposalAuditAjax', 'ReportController::disposalAuditAjax', ['filter' => 'role:2,3']);
$routes->post('reports/cancelledAuditAjax', 'ReportController::cancelledAuditAjax', ['filter' => 'role:2,3']);
$routes->post('reports/exportAuditAjax', 'ReportController::exportAuditAjax', ['filter' => 'role:2,3']);

// Laluan untuk memaparkan borang suis maintenance (Khusus Role 3)
$routes->get('admin/settings', 'AdminController::settings', ['filter' => 'role:3']);
// Laluan untuk memproses borang simpanan (POST)
$routes->post('admin/saveSettings', 'AdminController::saveSettings', ['filter' => 'role:3']);
$routes->post('admin/saveRelocateSwitch', 'AdminController::saveRelocateSwitch', ['filter' => 'role:3']);
$routes->post('admin/saveAnnouncement', 'AdminController::saveAnnouncement', ['filter' => 'role:3']);
$routes->post('admin/backupDatabase', 'AdminController::backupDatabase', ['filter' => 'role:3']);
$routes->get('admin/downloadBackup/(:segment)', 'AdminController::downloadBackup/$1', ['filter' => 'role:3']);
$routes->post('admin/executeDataReset', 'AdminController::executeDataReset', ['filter' => 'role:3']);
$routes->post('admin/restoreBackup', 'AdminController::restoreBackup', ['filter' => 'role:3']);
$routes->post('admin/deleteBackup', 'AdminController::deleteBackup', ['filter' => 'role:3']);

// Laluan untuk Audit Trail Log berpusat (Role 2 & 3)
$routes->get('admin/audit-trail', 'AdminController::auditTrail', ['filter' => 'role:2,3']);
$routes->post('admin/audit-trail/ajax', 'AdminController::auditTrailAjax', ['filter' => 'role:2,3']);

// RBM-119: User Impersonation (testing) — Role 3 sahaja untuk mula/tutup suis.
// Laluan "stop" sengaja tiada filter role supaya sesi yang menyamar sebagai
// pengguna Role 1/2 tetap boleh kembali ke akaun admin.
$routes->post('admin/impersonate/list', 'ImpersonationController::list', ['filter' => 'role:3']);
$routes->post('admin/impersonate/start', 'ImpersonationController::start', ['filter' => 'role:3']);
$routes->post('admin/impersonate/toggle', 'ImpersonationController::toggle', ['filter' => 'role:3']);
$routes->post('admin/impersonate/stop', 'ImpersonationController::stop');

// RBM-127: Change Log tab — Role 3 sahaja, baca rules.md via AJAX
$routes->get('admin/change-log', 'AdminController::changeLog', ['filter' => 'role:3']);
$routes->get('admin/change-log/ajax', 'AdminController::changeLogAjax', ['filter' => 'role:3']);