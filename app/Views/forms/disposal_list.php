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
                    <?php if (in_array($role, [1, 2, 3], true)): ?>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowDisposalGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                    <?php endif; ?>
                    <?php if (in_array($role, [2, 3], true)): ?>
                    <button type="button" class="btn btn-outline-warning btn-sm fw-semibold shadow-sm" id="btnShowSuperuserDisposalGuide">
                        <i class="fa-solid fa-circle-info me-1"></i> Superuser Disposal Guide
                    </button>
                    <?php endif; ?>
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
                                    $requestUrl = site_url('specimen/requestDisposeAll');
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
                                            <?php if ($role === 1): ?>
                                                <!-- Role 1: 3 buttons only -->
                                                <form id="requestSelectedForm_<?= $tableId ?>" method="POST" style="display:none;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="days" value="<?= $days ?>">
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-secondary toggle-all-checkboxes-btn"
                                                    data-table="#<?= esc($tableId) ?>" data-state="checked"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Select or uncheck all specimen checkboxes on the current page">
                                                    <i class="fa-solid fa-square-minus me-1"></i> Untick All
                                                </button>

                                                <button type="button" class="btn btn-sm btn-outline-warning request-dispose-selected-btn"
                                                    data-table="#<?= esc($tableId) ?>"
                                                    data-days="<?= $days ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Request disposal approval for only the checked specimens on this table">
                                                    <i class="fa-solid fa-clipboard-check me-1"></i> Request to Dispose Selected
                                                </button>

                                                <form action="<?= $requestUrl ?>" method="POST" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="days" value="<?= $days ?>">
                                                    <input type="hidden" name="reason" value="Bulk disposal request for <?= esc($label) ?> queue">
                                                    <button type="submit" class="btn btn-sm btn-warning"
                                                        data-days="<?= $days ?>"
                                                        id="requestBtn_<?= $tableId ?>"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="Submit a disposal approval request for ALL mature specimens in this entire queue">
                                                        Request to Dispose All
                                                    </button>
                                                </form>

                                            <?php elseif (in_array($role, [2, 3], true)): ?>
                                                <!-- RBM-144: Role 2 & 3 — 5 butang dalam 2 kumpulan -->
                                                <!-- Kumpulan 1: REQUEST (Role 2 & 3 sekarang boleh minta pelupusan seperti Role 1) -->
                                                <button type="button" class="btn btn-sm btn-outline-secondary toggle-all-checkboxes-btn"
                                                    data-table="#<?= esc($tableId) ?>" data-state="checked"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Select or uncheck all specimen checkboxes on the current page">
                                                    <i class="fa-solid fa-square-minus me-1"></i> Untick All
                                                </button>

                                                <button type="button" class="btn btn-sm btn-outline-warning request-dispose-selected-btn"
                                                    data-table="#<?= esc($tableId) ?>"
                                                    data-days="<?= $days ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Request disposal approval for only the checked specimens on this table">
                                                    <i class="fa-solid fa-clipboard-check me-1"></i> Request to Dispose Selected
                                                </button>

                                                <form action="<?= $requestUrl ?>" method="POST" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <?php if ($role === 3): ?><input type="hidden" name="unit_view" value="<?= esc(\App\Libraries\UnitScope::token(), 'attr') ?>"><?php endif; ?>
                                                    <input type="hidden" name="days" value="<?= $days ?>">
                                                    <input type="hidden" name="reason" value="Bulk disposal request for <?= esc($label) ?> queue">
                                                    <button type="submit" class="btn btn-sm btn-warning"
                                                        data-days="<?= $days ?>"
                                                        id="requestBtn_<?= $tableId ?>"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="Submit a disposal approval request for ALL mature specimens in this entire queue">
                                                        Request to Dispose All
                                                    </button>
                                                </form>

                                                <span class="text-secondary mx-2 align-middle" style="font-size:1.1rem;">|</span>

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
                                                    <i class="fa-solid fa-dumpster-fire me-1"></i> Dispose All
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

<script src="<?= base_url('js/vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/datatables/1.13.6/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('js/vendor/jsbarcode/JsBarcode.all.min.js') ?>"></script>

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
                    var code = $cb.val();
                    $(row).attr('data-code', code);
                    // Pulihkan status check daripada sessionStorage, default check (true)
                    var saved = sessionStorage.getItem('dispose_cb_' + code);
                    $cb.prop('checked', saved !== 'false');
                }
            },

            // Reset status butang toggle selepas setiap draw (termasuk tukar halaman)
            // Sembunyikan/paparkan butang "Request to Dispose" berdasarkan unrequestedCount
            drawCallback: function(settings) {
                var tableSelector = '#' + $(this).attr('id');
                var $btn   = $('.toggle-all-checkboxes-btn[data-table="' + tableSelector + '"]');
                var $reqBtn = $('.request-dispose-selected-btn[data-table="' + tableSelector + '"]');
                var $dispSelBtn = $('.dispose-selected-btn[data-table="' + tableSelector + '"]');
                var $dispAllBtn = $('.dispose-all-queue-btn[data-table="' + tableSelector + '"]');
                var total  = $(tableSelector + ' tbody .dispose-checkbox').length;
                var checked = $(tableSelector + ' tbody .dispose-checkbox:checked').length;

                // Sembunyikan butang toggle, Request Selected, Dispose Selected dan Dispose All jika tiada sample dalam jadual
                if (total === 0) {
                    $btn.hide();
                    $reqBtn.hide();
                    $dispSelBtn.hide();
                    $dispAllBtn.hide();
                } else {
                    $btn.show();
                    $reqBtn.show();
                    $dispSelBtn.show();
                    $dispAllBtn.show();
                    if (checked === total) {
                        $btn.data('state', 'checked')
                            .html('<i class="fa-solid fa-square-minus me-1"></i> Untick All')
                            .removeClass('btn-outline-primary').addClass('btn-outline-secondary');
                    } else {
                        $btn.data('state', 'unchecked')
                            .html('<i class="fa-solid fa-square-check me-1"></i> Select All')
                            .removeClass('btn-outline-secondary').addClass('btn-outline-primary');
                    }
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
        // 2A. REQUEST DISPOSE SELECTED — Request approval for selected specimens only (Role 1)
        // =========================================================================
        $(document).on('click', '.request-dispose-selected-btn', function() {
            var btn           = $(this);
            var tableSelector = btn.data('table');
            var selectedCodes = [];

            $(tableSelector + ' tbody .dispose-checkbox:checked').each(function() {
                var code = $(this).val();
                if (code) selectedCodes.push(code);
            });

            if (selectedCodes.length === 0) {
                Swal.fire('Selection Refused', 'Please make sure to check/tick at least one specimen checkbox before clicking this button.', 'info');
                return;
            }

            Swal.fire({
                title: 'Request Disposal for Selected?',
                text: 'Request disposal approval for ' + selectedCodes.length + ' selected specimen(s)? This will mark them for disposal approval but will NOT dispose them immediately.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Request',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var postPayload = { specimen_codes: selectedCodes };
                    postPayload[currentCsrfTokenName] = currentCsrfHashValue;

                    $.ajax({
                        url: '<?= base_url("specimen/requestDisposeSelected") ?>',
                        method: 'POST',
                        dataType: 'json',
                        data: postPayload,
                        success: function(res) {
                            if (res.csrf_token) currentCsrfTokenName = res.csrf_token;
                            if (res.csrf_hash)  currentCsrfHashValue  = res.csrf_hash;

                            if (res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Request Submitted',
                                    text: res.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });

                                // RBM-141: reload jadual supaya badge "Requested" dan butang
                                // "Request to Dispose All" terus dikemas kini (tidak stale)
                                $(tableSelector).DataTable().ajax.reload(null, false);
                            } else {
                                Swal.fire('Request Refused', res.message, 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Network Fault', 'Server error during request submission.', 'error');
                        }
                    });
                }
            });
        });

        // =========================================================================
        // 2C. BARCODE POPUP — Click specimen tube SVG to show CODE128 barcode
        // =========================================================================
        $(document).on('click', '.barcode-tube', function() {
            var code = $(this).data('specimen');
            if (!code || code === '-') return;

            // Create or reuse barcode modal
            let barcodeModal = $('#barcodeModal');
            if (barcodeModal.length === 0) {
                barcodeModal = $(`<div class="modal fade" id="barcodeModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content p-4 text-center">
                            <h5 class="modal-title mb-3">Specimen Barcode</h5>
                            <div class="modal-body"><svg id="barcodeSvg" width="300" style="max-width:100%; height:auto;"></svg></div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>`);
                $('body').append(barcodeModal);
            }

            JsBarcode("#barcodeSvg", code, {
                format: "CODE128",
                width: 2,
                height: 60,
                displayValue: true
            });

            new bootstrap.Modal(document.getElementById('barcodeModal')).show();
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
                            <strong>Warning:</strong> This bulk action is destructive and non-reversible. Only specimens already marked <strong>Requested</strong> will be disposed. Specimens not yet requested will be skipped. All dispositions are within your unit scope.
                            <div class="mt-1"><strong>Units affected:</strong> <span id="disposeAllScope"></span></div>
                        </div>
                    </div>
                `,
                icon: 'warning',
                didOpen: function() {
                    $('#disposeAllScope').text($('#navUnitLabel').text().trim());
                },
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
            var willCheck     = (currentState === 'unchecked');

            $(tableSelector + ' tbody .dispose-checkbox').each(function() {
                var $cb = $(this);
                $cb.prop('checked', willCheck);
                sessionStorage.setItem('dispose_cb_' + $cb.val(), willCheck);
            });

            btn.data('state', willCheck ? 'checked' : 'unchecked')
               .html(willCheck ? '<i class="fa-solid fa-square-minus me-1"></i> Untick All' : '<i class="fa-solid fa-square-check me-1"></i> Select All')
               .removeClass(willCheck ? 'btn-outline-primary' : 'btn-outline-secondary')
               .addClass(willCheck ? 'btn-outline-secondary' : 'btn-outline-primary');
        });

        // RESET STATUS BUTANG jika user untick mana-mana checkbox secara manual
        $(document).on('change', '.dispose-checkbox', function() {
            var $cb           = $(this);
            var code          = $cb.val();
            // Simpan status check/unchecked ke sessionStorage
            sessionStorage.setItem('dispose_cb_' + code, $cb.is(':checked'));

            var tableSelector  = '#' + $cb.closest('table').attr('id');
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
                <div class="text-start p-2 text-secondary" style="font-size: 0.85rem; line-height: 1.5;">
                    <div class="p-2 bg-light border border-primary rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-folder-tree text-primary me-1"></i> 4 Retention Queue Tabs:</div>
                        <div class="d-flex flex-wrap gap-1 mb-1">
                            <span class="badge bg-primary">7-day Queue</span>
                            <span class="badge bg-info text-dark">14-day Queue</span>
                            <span class="badge bg-danger">21-day Queue</span>
                            <span class="badge bg-success">Custom Queue</span>
                        </div>
                        <div class="small text-muted">
                            • <b>7 / 14 / 21-day:</b> Eligible <b>1 day before</b> retention ends.<br>
                            • <b>Custom Queue:</b> Appears once <b>Target Disposal Date</b> is reached.
                        </div>
                    </div>

                    <div class="p-2 bg-light border border-warning rounded mb-2 small text-muted">
                        <i class="fa-solid fa-building-shield text-warning me-1"></i>
                        <strong class="text-dark">Access Rule by Role:</strong>
                        <div class="small mt-1">
                            • <b>Role 1 (User):</b> Can only <b>Request</b> disposal — cannot dispose directly.<br>
                            • <b>Role 2 &amp; 3 (Superuser/Admin):</b> Can <b>Request</b> disposal (like Role 1) <b>and</b> <b>Dispose</b> selected or all specimens directly.<br>
                            • <b>All Roles:</b> Manage assigned units only; <b>Admins (Role 3)</b> have cross-unit clearance.
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-1 mb-2 small text-muted">
                        <div><span class="badge bg-secondary me-1">Step 1</span> Select a <b>Queue Tab</b> and verify specimens in your unit.</div>
                        <div><span class="badge bg-secondary me-1">Step 2</span> <b>Role 1:</b> Click <b>Request to Dispose Selected</b> or <b>Request to Dispose All</b> to submit a request for approval.</div>
                        <div><span class="badge bg-secondary me-1">Step 2b</span> <b>Role 2 &amp; 3:</b> Click <b>Request to Dispose Selected</b> or <b>Request to Dispose All</b> to submit a request (same as Role 1).</div>
                        <div><span class="badge bg-secondary me-1">Step 3</span> <b>Role 2 &amp; 3:</b> Click <b>Dispose Selected</b> or <b>Dispose All</b> to permanently dispose specimens.</div>
                    </div>

                    <div class="p-2 bg-light border rounded text-muted small">
                        <i class="fa-solid fa-triangle-exclamation text-danger me-1"></i>
                        <strong>Notice:</strong> Always verify physical rack &amp; barcode tags before disposal. Disposal action is non-reversible.
                    </div>
                </div>
            `,
            width: '560px',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Got It <i class="fa-solid fa-check ms-1" style="font-size: 11px;"></i>',
            customClass: {
                popup: 'shadow-lg border-0 rounded-3',
                actions: 'mt-1'
            }
        });
    }

    // =========================================================================
    // SUPERUSER DISPOSAL GUIDE — Modal untuk Role 2 & 3 (aliran Request → Dispose)
    // =========================================================================
    function showSuperuserDisposalGuide() {
        Swal.fire({
            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-circle-info text-warning me-2"></i>Superuser / Admin Disposal Guide</div>',
            html: `
                <div class="text-start p-2 text-secondary" style="font-size: 0.85rem; line-height: 1.6;">
                    <div class="p-2 bg-light border border-warning rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-user-shield text-warning me-1"></i> Who Can Use:</div>
                        <div class="small mt-1">
                            • <b>Role 2 (SuperUser)</b> and <b>Role 3 (Admin)</b> can both <b>Request</b> and <b>Dispose</b> disposal.<br>
                            • <b>Role 2:</b> limited to your assigned unit(s).<br>
                            • <b>Role 3:</b> cross-unit clearance (all units).
                        </div>
                    </div>

                    <div class="p-2 bg-light border border-primary rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-layer-group text-primary me-1"></i> 5 Buttons in 2 Groups:</div>
                        <div class="small mb-1"><b>REQUEST group (like Role 1):</b></div>
                        <div class="small mt-1">• <b>Untick All / Select All</b> — tick specimens on current page.<br>
                            • <b>Request to Dispose Selected</b> — request approval for checked specimens only.<br>
                            • <b>Request to Dispose All</b> — request approval for ALL mature specimens in this queue.</div>
                        <div class="small mb-1 mt-1"><b>DISPOSE group (Role 2 & 3 only):</b></div>
                        <div class="small mt-1">• <b>Dispose Selected</b> — permanently dispose checked specimens.<br>
                            • <b>Dispose All</b> — permanently dispose ALL eligible specimens in the queue (all pages).</div>
                    </div>

                    <div class="p-2 bg-light border border-success rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-arrows-right text-success me-1"></i> Standard Flow (Recommended):</div>
                        <div class="small mt-1">
                            1. Select a <b>Queue Tab</b> (7 / 14 / 21 / Custom).<br>
                            2. Verify specimens in your unit.<br>
                            3. Tick specimen(s) → click <b>Request to Dispose Selected</b>.<br>
                            4. Specimen status changes to <b>Requested</b> (awaiting approval).<br>
                            5. Click <b>Dispose Selected</b> to permanently dispose.<br>
                            <strong>OR</strong> use <b>Request to Dispose All</b> then <b>Dispose All</b> for the whole queue.
                        </div>
                    </div>

                    <div class="p-2 bg-light border border-danger rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> Important Rules:</div>
                        <div class="small mt-1">
                            • <b>All specimens must be Requested first</b> before you can Dispose them.<br>
                            • <b>Dispose Selected:</b> if you tick a mix of Requested and Not-Requested specimens, the whole batch is <strong>rejected</strong>. Untick ineligible ones first.<br>
                            • <b>Dispose All:</b> rejects if any specimen in the queue has not been Requested yet.<br>
                            • Disposal is <strong>non-reversible</strong> — status becomes <b>Disposed (2)</b>.<br>
                            • Always verify physical rack &amp; barcode tags before disposing.
                        </div>
                    </div>

                    <div class="p-2 bg-light border rounded text-muted small">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        <strong>Note:</strong> Every action is recorded in the system audit log (who, when, which specimens).
                    </div>

                    <div class="p-2 bg-light border border-info rounded mb-2">
                        <div class="fw-bold text-dark small mb-1"><i class="fa-solid fa-arrow-right text-info me-1"></i> Sample Relocation (Maintenance):</div>
                        <div class="small mt-1">
                            • <b>Storage Maintenance:</b> Before setting a storage to <b>Inactive</b> or <b>Maintenance</b>, relocate active specimens first.<br>
                            • <b>Relocate button:</b> Click <b>Relocate</b> on the storage row in Maintenance → Storage tab.<br>
                            • <b>Eligible specimens:</b> Only <b>Active</b> specimens that have <b>NOT</b> been requested for disposal can be relocated.<br>
                            • <b>Destination:</b> Another <b>Active</b> storage in the <b>same unit</b>, with the same type and retention days. If the unit has only one, prepare a backup storage (see the Operations Guide in Maintenance).<br>
                            • <b>Already requested:</b> Specimens with an existing disposal request cannot be relocated — complete or cancel the disposal request first.
                        </div>
                    </div>
                </div>
            `,
            width: '620px',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Got It <i class="fa-solid fa-check ms-1" style="font-size: 11px;"></i>',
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

        $(document).on('click', '#btnShowSuperuserDisposalGuide', function() {
            showSuperuserDisposalGuide();
        });
    });
</script>

<?= $this->endSection() ?>