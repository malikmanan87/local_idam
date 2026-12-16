<div class="card mb-4 shadow-sm">
    <div class="card-header bg-white d-flex align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fa-solid fa-file-invoice-dollar me-2 text-primary"></i>Change Log</h5>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btnRefreshLogs" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs
            </button>
            <span class="badge bg-secondary rounded-pill" id="changeLogCount">
                <i class="fa-solid fa-database me-1"></i>
                0 entries
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0" id="changeLogTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">RBM</th>
                        <th style="width: 85%;">Title</th>
                    </tr>
                </thead>
                <tbody id="changeLogBody">
                    <tr>
                        <td colspan="2" class="text-center text-muted py-4">
                            <i class="fa-solid fa-circle-notch fa-spin me-2"></i>Loading changes…
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-light text-muted small">
        Source: <code>idamlogs.md</code> (Git-tracked, latest version).
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var tableBody  = document.getElementById('changeLogBody');
        var countBadge = document.getElementById('changeLogCount');
        var refreshBtn = document.getElementById('btnRefreshLogs');
        var dataTable  = null;
        var labelIdle  = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs';

        if (typeof jQuery === 'undefined') {
            tableBody.innerHTML = '<tr><td colspan="2" class="text-center text-danger py-4">jQuery not loaded.</td></tr>';
            return;
        }

        function setBusy(busy) {
            if (!refreshBtn) { return; }
            refreshBtn.disabled  = busy;
            refreshBtn.innerHTML = busy
                ? '<i class="fa-solid fa-circle-notch fa-spin me-1"></i>Refreshing…'
                : labelIdle;
        }

        function showMessage(cssClass, icon, text) {
            tableBody.innerHTML =
                '<tr><td colspan="2" class="text-center ' + cssClass + ' py-4">' +
                '<i class="' + icon + ' me-2"></i>' + text +
                '</td></tr>';
        }

        // DataTables 'destroy()' memulihkan baris daripada storan dalaman sahaja.
        // Ia MESTI dipanggil SEBELUM tbody ditulis semula, jika tidak baris baru
        // akan terpadam dan jadual menjadi kosong.
        function destroyTable() {
            if (dataTable) {
                dataTable.destroy();
                dataTable = null;
            }
        }

        function loadChangeLogData() {
            setBusy(true);

            return jQuery.ajax({
                url: '<?= base_url('admin/change-log/ajax') ?>',
                dataType: 'json',
                cache: false, // tambah cache-buster supaya browser/proxy tidak pulangkan JSON lama
                data: { _: Date.now() }
            }).done(function (data) {
                if (!data || !data.success) {
                    destroyTable();
                    showMessage('text-danger', 'fa-solid fa-triangle-exclamation',
                        jQuery('<div>').text((data && data.error) || 'Unknown error.').html());
                    return;
                }

                var entries = data.entries || [];

                if (entries.length === 0) {
                    destroyTable();
                    showMessage('text-muted', 'fa-solid fa-inbox', 'No RBM entries found.');
                    countBadge.textContent = '0 entries';
                    return;
                }

                var html = '';
                entries.forEach(function (e) {
                    // data-order mesti nombor: jika tidak DataTables susun "RBM-99"
                    // sebagai lebih besar daripada "RBM-137" (susunan teks).
                    var num = (e.num !== undefined && e.num !== null)
                        ? parseInt(e.num, 10)
                        : (parseInt(String(e.rbm || '').replace(/\D+/g, ''), 10) || 0);

                    html +=
                        '<tr>' +
                        '<td data-order="' + num + '">' + jQuery('<div>').text(e.rbm || '—').html() + '</td>' +
                        '<td>' + jQuery('<div>').text(e.title || '—').html() + '</td>' +
                        '</tr>';
                });

                destroyTable();
                tableBody.innerHTML = html;
                countBadge.textContent = entries.length + ' entries';

                if (typeof jQuery.fn.DataTable !== 'undefined') {
                    dataTable = jQuery('#changeLogTable').DataTable({
                        paging: true,
                        searching: true,
                        ordering: true,
                        order: [[0, 'desc']],
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                        language: {
                            search: "Search:",
                            lengthMenu: "Display _MENU_ entries",
                            info: "Showing _START_ to _END_ of _TOTAL_ entries",
                            infoEmpty: "Showing 0 to 0 of 0 entries",
                            infoFiltered: "(filtered from _MAX_ total entries)",
                            paginate: {
                                first: "First",
                                last: "Last",
                                next: "Next",
                                previous: "Previous"
                            },
                            emptyTable: "No data available in table"
                        }
                    });
                }
            }).fail(function () {
                destroyTable();
                showMessage('text-danger', 'fa-solid fa-wifi', 'Failed to load RBM entries. Please try again.');
            }).always(function () {
                setBusy(false);
            });
        }

        loadChangeLogData();

        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                loadChangeLogData();
            });
        }
    });
</script>
