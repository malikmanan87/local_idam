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
        var tableBody = document.getElementById('changeLogBody');
        var countBadge = document.getElementById('changeLogCount');
        var refreshBtn = document.getElementById('btnRefreshLogs');
        var dataTable = null;

        if (typeof jQuery === 'undefined') {
            tableBody.innerHTML = '<tr><td colspan="2" class="text-center text-danger py-4">jQuery not loaded.</td></tr>';
            return;
        }

        function loadChangeLogData() {
            jQuery.getJSON('<?= base_url('admin/change-log/ajax') ?>', function (data) {
                if (!data.success) {
                    tableBody.innerHTML =
                        '<tr><td colspan="2" class="text-center text-danger py-4">' +
                        '<i class="fa-solid fa-triangle-exclamation me-2"></i>' +
                        jQuery('<div>').text(data.error || 'Unknown error.').html() +
                        '</td></tr>';
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs';
                    return;
                }

                var entries = data.entries || [];

                if (entries.length === 0) {
                    tableBody.innerHTML =
                        '<tr><td colspan="2" class="text-center text-muted py-4">' +
                        '<i class="fa-solid fa-inbox me-2"></i>No RBM entries found.</td></tr>';
                    countBadge.textContent = '0 entries';
                    if (dataTable) {
                        dataTable.clear().destroy();
                        dataTable = null;
                    }
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs';
                    return;
                }

                var html = '';
                entries.forEach(function (e) {
                    html +=
                        '<tr>' +
                        '<td>' + jQuery('<div>').text(e.rbm || '—').html() + '</td>' +
                        '<td>' + jQuery('<div>').text(e.title || '—').html() + '</td>' +
                        '</tr>';
                });

                tableBody.innerHTML = html;
                countBadge.textContent = entries.length + ' entries';

                // Initialize or reinitialize DataTables with paging, search, and sorting
                if (typeof jQuery.fn.DataTable !== 'undefined') {
                    if (dataTable) {
                        dataTable.clear().destroy();
                    }
                    dataTable = $('#changeLogTable').DataTable({
                        paging: true,
                        searching: true,
                        ordering: true,
                        order: [[0, 'desc']],
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                        responsive: true,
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
                refreshBtn.disabled = false;
                refreshBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs';
            }).fail(function () {
                tableBody.innerHTML =
                    '<tr><td colspan="2" class="text-center text-danger py-4">' +
                    '<i class="fa-solid fa-wifi me-2"></i>Failed to load RBM entries. Please try again.</td></tr>';
                refreshBtn.disabled = false;
                refreshBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i>Refresh Logs';
            });
        }

        // Initial load
        loadChangeLogData();

        // Refresh button click handler
        refreshBtn.addEventListener('click', function () {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-1"></i>Refreshing…';
            loadChangeLogData();
        });
    });
</script>
