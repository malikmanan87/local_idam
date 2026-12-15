<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<div class="card mb-4 shadow-sm">
    <div class="card-header bg-white d-flex align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fa-solid fa-file-invoice-dollar me-2 text-primary"></i>Change Log</h5>
        <span class="badge bg-secondary rounded-pill" id="changeLogCount">
            <i class="fa-solid fa-database me-1"></i>
            0 entri
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0" id="changeLogTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 12%;">RBM</th>
                        <th style="width: 60%;">Change Description</th>
                        <th style="width: 28%;">Module(s)</th>
                    </tr>
                </thead>
                <tbody id="changeLogBody">
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">
                            <i class="fa-solid fa-circle-notch fa-spin me-2"></i>Memuatkan entri RBM…
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-light text-muted small">
        Sumber: <code>ChangeRequestByUser.md</code> (dipotong daripada Git, versi-terkini).
        Setiap entri direkodkan sebagai komit terpisah di GitHub.
    </div>
</div>

<?= $this->endSection() ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var tableBody = document.getElementById('changeLogBody');
        var countBadge = document.getElementById('changeLogCount');

        if (typeof jQuery === 'undefined') {
            tableBody.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-4">jQuery tidak dimuatkan.</td></tr>';
            return;
        }

        jQuery.getJSON('<?= base_url('admin/change-log/ajax') ?>', function (data) {
            if (!data.success) {
                tableBody.innerHTML =
                    '<tr><td colspan="3" class="text-center text-danger py-4">' +
                    '<i class="fa-solid fa-triangle-exclamation me-2"></i>' +
                    jQuery('<div>').text(data.error || 'Ralat tidak diketahui.').html() +
                    '</td></tr>';
                return;
            }

            var entries = data.entries || [];

            if (entries.length === 0) {
                tableBody.innerHTML =
                    '<tr><td colspan="3" class="text-center text-muted py-4">' +
                    '<i class="fa-solid fa-inbox me-2"></i>Tiada entri RBM dijumpai.</td></tr>';
                countBadge.textContent = '0 entri';
                return;
            }

            var html = '';
            entries.forEach(function (e) {
                var statusClass = e.status === 'SELESAI' ? 'success' : 'secondary';
                html +=
                    '<tr>' +
                    '<td>' + jQuery('<div>').text(e.rbm || '—').html() + '</td>' +
                    '<td>' + jQuery('<div>').text(e.title || '—').html() + '</td>' +
                    '<td>' + jQuery('<div>').text(e.module || '—').html() + '</td>' +
                    '</tr>';
            });

            tableBody.innerHTML = html;
            countBadge.textContent = entries.length + ' entri';
        }).fail(function () {
            tableBody.innerHTML =
                '<tr><td colspan="3" class="text-center text-danger py-4">' +
                '<i class="fa-solid fa-wifi me-2"></i>Gagal memuatkan entri RBM. Sila cuba lagi.</td></tr>';
        });
    });
</script>
