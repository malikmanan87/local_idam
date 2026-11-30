<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <div>
                    <h1 class="text-white mb-0">Disposal List</h1>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Disposal</li>
                    </ol>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowDisposalGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

            <div class="col-md-12">
                <?php foreach (['success', 'error'] as $type): ?>
                    <?php if ($msg = session()->getFlashdata($type)): ?>
                        <div class="alert alert-<?= $type ?>"><?= esc($msg) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php
                // Disposal queue definitions
                $queues = [
                    ['days' => 7,  'tableId' => 'datatable7',      'label' => '7-day Queue'],
                    ['days' => 14, 'tableId' => 'datatable14',     'label' => '14-day Queue'],
                    ['days' => 21, 'tableId' => 'datatable21',     'label' => '21-day Queue'],
                    ['days' => 5,  'tableId' => 'datatableCustom', 'label' => 'Custom Queue'],
                ];
                ?>

                <!-- ======================================================== -->
                <!-- SINGLE OUTER CARD WITH TABS (PILIHAN B - GAYA /role)    -->
                <!-- ======================================================== -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
                        <ul class="nav nav-tabs card-header-tabs" id="disposalTabs" role="tablist">
                            <?php foreach ($queues as $idx => $q): ?>
                                <?php
                                    $days = $q['days'];
                                    $iconClass = match ($days) {
                                        7 => 'fa-snowflake text-primary',
                                        14 => 'fa-box-archive text-info',
                                        21 => 'fa-temperature-arrow-down text-danger',
                                        5 => 'fa-calendar-check text-success',
                                        default => 'fa-trash-can text-secondary'
                                    };
                                ?>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?= $idx === 0 ? 'active' : '' ?> fw-bold" 
                                        id="tab-queue<?= $days ?>-btn" 
                                        data-bs-toggle="tab" 
                                        data-bs-target="#queue<?= $days ?>-pane" 
                                        type="button" 
                                        role="tab" 
                                        aria-controls="queue<?= $days ?>-pane" 
                                        aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>">
                                        <i class="fa-solid <?= $iconClass ?> me-2"></i><?= esc($q['label']) ?>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card-body p-4">
                        <div class="tab-content" id="disposalTabsContent">
                            <?php foreach ($queues as $idx => $q): ?>
                                <?php
                                    $tableId    = $q['tableId'];
                                    $days       = $q['days'];
                                    $label      = $q['label'];
                                    $requestUrl = site_url('specimen/requestDisposeAll') . "?days={$days}";
                                ?>
                                <div class="tab-pane fade <?= $idx === 0 ? 'show active' : '' ?>" 
                                    id="queue<?= $days ?>-pane" 
                                    role="tabpanel" 
                                    aria-labelledby="tab-queue<?= $days ?>-btn">

                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-3 border-bottom gap-2">
                                        <h5 class="mb-0 fw-bold text-secondary">
                                            <i class="fa-solid fa-trash-can text-danger me-2"></i>
                                            Specimens Ready for Disposal (<?= esc($label) ?>)
                                        </h5>

                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <?php if (in_array($role, [1, 2, 3], true)): ?>
                                                <a href="<?= $requestUrl ?>" class="btn btn-sm glow-button"
                                                    data-days="<?= $days ?>"
                                                    id="requestBtn_<?= $tableId ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Submit a disposal approval request for all mature specimens in this queue">
                                                    Request to Dispose
                                                </a>
                                            <?php endif; ?>

                                            <?php if (in_array($role, [2, 3], true)): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary toggle-all-checkboxes-btn"
                                                    data-table="#<?= esc($tableId) ?>" data-state="checked"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Select or uncheck all specimen checkboxes on the current page">
                                                    <i class="fa-solid fa-square-minus me-1"></i> Untick All
                                                </button>

                                                <button type="button" class="btn btn-sm btn-outline-danger dispose-selected-btn"
                                                    data-table="#<?= esc($tableId) ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Permanently dispose only the checked specimens on this table">
                                                    <i class="fa-solid fa-dumpster me-1"></i> Dispose Selected
                                                </button>

                                                <button type="button" class="btn btn-sm btn-danger dispose-all-queue-btn"
                                                    data-table="#<?= esc($tableId) ?>"
                                                    data-days="<?= $days ?>"
                                                    data-label="<?= esc($label) ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Permanently dispose ALL eligible specimens in this entire queue across all pages">
                                                    <i class="fa-solid fa-dumpster-fire me-1"></i> Dispose All in Queue
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table id="<?= esc($tableId) ?>" class="table table-striped table-bordered align-middle w-100">
                                            <thead class="table-light text-center">
                                                <tr>
                                                    <th style="width: 40px;">#</th>
                                                    <th>Specimen</th>
                                                    <th>Slot No</th>
                                                    <th>Container</th>
                                                    <th>Storage</th>
                                                    <th>Unit</th>
                                                    <th>Created At</th>
                                                    <th>Age (days)</th>
                                                    <th>Request Status</th>
                                                    <th style="width: 80px;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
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

    .glow-button {
        position: relative;
        background-color: #f8f9fa;
        color: #212529;
        box-shadow: 0 0 10px rgba(255, 193, 7, 0.6);
        animation: glow 1.5s infinite alternate;
        transition: all 0.3s ease;
    }

    .glow-button:hover {
        box-shadow: 0 0 20px rgba(255, 193, 7, 1);
        transform: scale(1.05);
    }

    @keyframes glow {
        0%   { box-shadow: 0 0 5px rgba(255, 193, 7, 0.4); }
        50%  { box-shadow: 0 0 15px rgba(255, 193, 7, 0.8); }
        100% { box-shadow: 0 0 5px rgba(255, 193, 7, 0.4); }
    }

    /* Processing overlay spinner */
    .dataTables_processing {
        background: rgba(255,255,255,0.85) !important;
        border-radius: 6px;
        font-weight: 600;
        color: #0d6efd;
    }
</style>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // =========================================================================
    // CSRF Token — dikemaskini selepas setiap AJAX response untuk disposeSelectedAjax
    // =========================================================================
    let currentCsrfTokenName = '<?= csrf_token() ?>';
    let currentCsrfHashValue = '<?= csrf_hash() ?>';

    // =========================================================================
    // HELPER: Init satu DataTable server-side untuk satu disposal queue
    // =========================================================================
    function initDisposalTable(tableId, days) {
        return $(tableId).DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '<?= base_url("specimen/disposalAjax") ?>',
                type: 'POST',
                data: function(d) {
                    d.days = days;
                    return d;
                }
            },
            order: [[7, 'desc']], // Default: susun ikut umur (tertua dulu)
            responsive: true,
            lengthMenu: [10, 25, 50, 100],
            columnDefs: [{
                orderable: false,
                targets: [0, 1, 9] // #, SVG, Action — tidak boleh sort
            }],

            // Dipanggil setiap kali baris dirender — auto-tick checkbox layak
            createdRow: function(row, data, dataIndex) {
                $(row).addClass('specimen-row text-center');
                var $cb = $(row).find('.dispose-checkbox:not(:disabled)');
                if ($cb.length) {
                    $(row).attr('data-code', $cb.val());
                    $cb.prop('checked', true);
                }
            },

            // Reset status butang toggle selepas setiap draw (termasuk tukar halaman)
            // Sembunyikan/paparkan butang "Request to Dispose" berdasarkan unrequestedCount
            drawCallback: function(settings) {
                var tableSelector = '#' + $(this).attr('id');
                var $btn   = $('.toggle-all-checkboxes-btn[data-table="' + tableSelector + '"]');
                var total  = $(tableSelector + ' tbody .dispose-checkbox').length;
                var checked = $(tableSelector + ' tbody .dispose-checkbox:checked').length;

                if (total > 0 && checked === total) {
                    $btn.data('state', 'checked')
                        .html('<i class="fa-solid fa-square-minus me-1"></i> Untick All')
                        .removeClass('btn-outline-primary').addClass('btn-outline-secondary');
                } else {
                    $btn.data('state', 'unchecked')
                        .html('<i class="fa-solid fa-square-check me-1"></i> Select All')
                        .removeClass('btn-outline-secondary').addClass('btn-outline-primary');
                }

                // Semak unrequestedCount dari AJAX response untuk show/hide glow-button
                var json = settings.json;
                if (json && typeof json.unrequestedCount !== 'undefined') {
                    var $glowBtn = $('#requestBtn_' + $(this).attr('id'));
                    if (json.unrequestedCount > 0) {
                        $glowBtn.show();
                    } else {
                        $glowBtn.hide();
                    }
                }
            }
        });
    }

    $(function() {
        // Initialize Bootstrap 5 Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Inisialisasi 4 jadual disposal berasingan menggunakan AJAX server-side
        var table7      = initDisposalTable('#datatable7',  7);
        var table14     = initDisposalTable('#datatable14', 14);
        var table21     = initDisposalTable('#datatable21', 21);
        var tableCustom = initDisposalTable('#datatableCustom', 5);

        // Tab switching: adjust DataTable columns and persist active tab in sessionStorage
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            sessionStorage.setItem('active_disposal_tab', $(e.target).attr('data-bs-target'));
            const visibleTables = $.fn.dataTable.tables({ visible: true, api: true });
            if (visibleTables) {
                visibleTables.columns.adjust();
                if (visibleTables.responsive && typeof visibleTables.responsive.recalc === 'function') {
                    visibleTables.responsive.recalc();
                }
            }
        });

        // Restore active tab from sessionStorage on page load if present
        const savedDisposalTab = sessionStorage.getItem('active_disposal_tab');
        if (savedDisposalTab && $(`button[data-bs-target="${savedDisposalTab}"]`).length) {
            $(`button[data-bs-target="${savedDisposalTab}"]`).tab('show');
        }

        // =========================================================================
        // 1. REQUEST DISPOSAL — SweetAlert amaran pengesahan
        // =========================================================================
        $(document).on('click', '.glow-button', function(e) {
            e.preventDefault();
            var baseUrl = $(this).attr('href');

            Swal.fire({
                title: 'Confirm Disposal Request?',
                text: 'Are you sure you want to submit a disposal approval request for this queue? The reason statement will be automatically logged as "Aged Sample".',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Submit Request',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var hardcodedReason = encodeURIComponent('Aged Sample');
                    window.location.href = baseUrl + '&reason=' + hardcodedReason;
                }
            });
        });

        // =========================================================================
        // 2. DISPOSE SELECTED — Batch AJAX POST destruction engine
        // =========================================================================
        $(document).on('click', '.dispose-selected-btn', function() {
            var tableSelector = $(this).data('table');
            var selectedCodes = [];
            var targetRows    = [];

            $(tableSelector + ' tbody .dispose-checkbox:checked').each(function() {
                var checkbox      = $(this);
                var row           = checkbox.closest('tr');
                var specimenCode  = checkbox.val();

                if (specimenCode) {
                    selectedCodes.push(specimenCode);
                    targetRows.push(row);
                }
            });

            if (selectedCodes.length === 0) {
                Swal.fire('Selection Refused', 'Please make sure to check/tick at least one specimen checkbox transaction line before clicking the submission button.', 'info');
                return;
            }

            Swal.fire({
                title: 'Confirm Disposal?',
                text: 'Are you sure you want to process destructive final disposal execution for ' + selectedCodes.length + ' selected specimen asset(s)? This action is non-reversible.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, Proceed with disposal',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var postPayload = { specimen_codes: selectedCodes };
                    postPayload[currentCsrfTokenName] = currentCsrfHashValue;

                    $.ajax({
                        url: '<?= base_url("specimen/disposeSelectedAjax") ?>',
                        method: 'POST',
                        dataType: 'json',
                        data: postPayload,
                        success: function(res) {
                            if (res.csrf_token) currentCsrfTokenName = res.csrf_token;
                            if (res.csrf_hash)  currentCsrfHashValue  = res.csrf_hash;

                            if (res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Assets Disposed',
                                    text: res.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });

                                // Padam baris secara live dari DataTable kemudian reload
                                var tableObject = $(tableSelector).DataTable();
                                targetRows.forEach(function(rowElement) {
                                    rowElement.css('background-color', 'rgba(220,53,69,0.15)');
                                    setTimeout(function() {
                                        tableObject.row(rowElement).remove().draw(false);
                                    }, 350);
                                });
                            } else {
                                Swal.fire('Execution Refused', res.message, 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Network Fault', 'Server data sync dropped out during command validation. Token security synchronized.', 'error');
                        }
                    });
                }
            });
        });

        // =========================================================================
        // 2B. DISPOSE ALL IN QUEUE — Bulk destructive clearance across ALL pages
        // =========================================================================
        $(document).on('click', '.dispose-all-queue-btn', function() {
            var btn           = $(this);
            var tableSelector = btn.data('table');
            var days          = btn.data('days');
            var label         = btn.data('label') || (days + '-day Queue');
            var tableObject   = $(tableSelector).DataTable();
            var totalRecords  = tableObject.page.info().recordsTotal;

            if (totalRecords === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Queue is Empty',
                    text: 'There are no specimens available for disposal in this ' + label + '.'
                });
                return;
            }

            Swal.fire({
                title: 'Dispose ALL in ' + label + '?',
                html: `
                    <div class="text-start">
                        <p class="text-secondary mb-2">
                            Are you sure you want to permanently dispose <b>ALL ${totalRecords.toLocaleString()} specimen(s)</b> across all pages in this queue?
                        </p>
                        <div class="alert alert-danger py-2 small mb-0">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            <strong>Warning:</strong> This bulk action is destructive and non-reversible. All active specimens reaching maturity in this queue within your unit scope will be marked as Disposed.
                        </div>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-dumpster-fire me-1"></i> Yes, Dispose All (' + totalRecords.toLocaleString() + ')',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var postPayload = { days: days };
                    postPayload[currentCsrfTokenName] = currentCsrfHashValue;

                    Swal.fire({
                        title: 'Disposing Entire Queue...',
                        text: 'Processing destructive clearance for ' + totalRecords.toLocaleString() + ' specimen(s). Please wait...',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    $.ajax({
                        url: '<?= base_url("specimen/disposeAllQueueAjax") ?>',
                        method: 'POST',
                        dataType: 'json',
                        data: postPayload,
                        success: function(res) {
                            if (res.csrf_token) currentCsrfTokenName = res.csrf_token;
                            if (res.csrf_hash)  currentCsrfHashValue  = res.csrf_hash;

                            if (res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Queue Cleared',
                                    text: res.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });

                                // Reload DataTable to refresh list
                                tableObject.ajax.reload(null, false);
                            } else {
                                Swal.fire('Execution Refused', res.message, 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Network Fault', 'Server data sync dropped out during bulk queue disposal execution.', 'error');
                        }
                    });
                }
            });
        });

        // =========================================================================
        // 3. TOGGLE ALL CHECKBOXES — Untick All / Select All
        // =========================================================================
        $(document).on('click', '.toggle-all-checkboxes-btn', function() {
            var btn           = $(this);
            var tableSelector = btn.data('table');
            var currentState  = btn.data('state');

            if (currentState === 'checked') {
                $(tableSelector + ' tbody .dispose-checkbox').prop('checked', false);
                btn.data('state', 'unchecked')
                   .html('<i class="fa-solid fa-square-check me-1"></i> Select All')
                   .removeClass('btn-outline-secondary').addClass('btn-outline-primary');
            } else {
                $(tableSelector + ' tbody .dispose-checkbox').prop('checked', true);
                btn.data('state', 'checked')
                   .html('<i class="fa-solid fa-square-minus me-1"></i> Untick All')
                   .removeClass('btn-outline-primary').addClass('btn-outline-secondary');
            }
        });

        // RESET STATUS BUTANG jika user untick mana-mana checkbox secara manual
        $(document).on('change', '.dispose-checkbox', function() {
            var tableSelector  = '#' + $(this).closest('table').attr('id');
            var btn            = $('.toggle-all-checkboxes-btn[data-table="' + tableSelector + '"]');
            var totalCheckboxes = $(tableSelector + ' tbody .dispose-checkbox').length;
            var totalChecked    = $(tableSelector + ' tbody .dispose-checkbox:checked').length;

            if (totalChecked === 0) {
                btn.data('state', 'unchecked')
                   .html('<i class="fa-solid fa-square-check me-1"></i> Select All')
                   .removeClass('btn-outline-secondary').addClass('btn-outline-primary');
            } else if (totalChecked === totalCheckboxes) {
                btn.data('state', 'checked')
                   .html('<i class="fa-solid fa-square-minus me-1"></i> Untick All')
                   .removeClass('btn-outline-primary').addClass('btn-outline-secondary');
            }
        });
    });

    // =========================================================================
    // DISPOSAL OPERATIONS GUIDE — SweetAlert panduan (sekali per sesi & manual)
    // =========================================================================
    function showDisposalOperationsGuide() {
        Swal.fire({
            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-dumpster text-primary me-2"></i>Disposal Operations Guide</div>',
            html: `
                <div class="text-start p-2 text-secondary" style="font-size: 0.92rem; line-height: 1.5;">
                    <p class="mb-3">Welcome to the specimen clearing terminal workspace. Switch between the <b>3 Retention Category Tabs</b> above to manage each queue independently:</p>

                    <div class="p-3 bg-light border border-primary rounded mb-3">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-folder-tree text-primary mt-1"></i>
                            <div>
                                <strong class="text-dark">Category Queue Tabs:</strong>
                                <div class="d-flex flex-wrap gap-1 my-1">
                                    <span class="badge bg-primary"><i class="fa-solid fa-snowflake me-1"></i>7-day Queue</span>
                                    <span class="badge bg-info text-dark"><i class="fa-solid fa-box-archive me-1"></i>14-day Queue</span>
                                    <span class="badge bg-danger"><i class="fa-solid fa-temperature-arrow-down me-1"></i>21-day Queue</span>
                                    <span class="badge bg-success"><i class="fa-solid fa-calendar-check me-1"></i>Custom Queue</span>
                                </div>
                                <div class="small text-muted">
                                    • <b>7-day Queue:</b> 7-Day Chiller retention.<br>
                                    • <b>14-day Queue:</b> 14-Day Chiller &amp; 14-Day Freezer retention.<br>
                                    • <b>21-day Queue:</b> 21-Day Freezer retention.<br>
                                    • <b>Custom Queue:</b> Custom-days retention (listed once target expiry date is reached).<br>
                                    Each tab has its own independent action buttons (<i>Request to Dispose</i>, <i>Dispose Selected</i>, and <i>Dispose All in Queue</i>).
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-light border border-warning rounded mb-3">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-building-shield text-warning mt-1"></i>
                            <div>
                                <strong class="text-dark">Workspace Segregation Rule:</strong>
                                <div class="small text-muted"><b>Users and Superusers</b> can only view and manage expiring specimens belonging to their explicitly assigned units. <b>Admins</b> retain cross-unit master clearance.</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-light border border-info rounded mb-3">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-clock text-info mt-1"></i>
                            <div>
                                <strong class="text-dark">Early Request Allowance:</strong>
                                <div class="small text-muted">Specimens become eligible for disposal action <b>1 day before</b> their full retention periods officially end.</div>
                            </div>
                        </div>
                    </div>

                    <p class="mb-2 text-dark fw-semibold small">Standard Processing Steps:</p>
                    <div class="d-flex flex-column gap-2 mb-3 small text-muted">
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge bg-secondary p-1">Step 1</span>
                            <div>Select the target <b>Category Tab</b> (7-day, 14-day, or 21-day Queue) and verify rows within your assigned unit. <span class="text-primary fw-semibold">(Users &amp; Superusers can submit disposal requests).</span></div>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge bg-secondary p-1">Step 2</span>
                            <div>Click the <b>glowing gold button</b> (<i>Request to Dispose</i>) at the top-right corner of the active tab.</div>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge bg-secondary p-1">Step 3</span>
                            <span>Wait for approval step or tracking updates.</span>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge bg-secondary p-1">Step 4</span>
                            <div>A <b>Superuser/Admin</b> executes final clearance via <i>Dispose Selected</i> or <i>Dispose All in Queue</i>.</div>
                        </div>
                    </div>

                    <div class="p-2 bg-light border rounded text-muted small">
                        <i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> 
                        <strong>Notice:</strong> Please double-check physical rack identifiers and barcode tags before executing disposal operations.
                    </div>
                </div>
            `,
            width: '560px',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Open Workspace <i class="fa-solid fa-chevron-right ms-1" style="font-size: 10px;"></i>',
            customClass: {
                popup: 'shadow-lg border-0 rounded-3',
                actions: 'mt-1'
            }
        });
    }

    $(document).ready(function() {
        if (!sessionStorage.getItem('disposal_list_guide_shown')) {
            sessionStorage.setItem('disposal_list_guide_shown', 'true');
            showDisposalOperationsGuide();
        }

        $(document).on('click', '#btnShowDisposalGuide', function() {
            showDisposalOperationsGuide();
        });
    });
</script>

<?= $this->endSection() ?>