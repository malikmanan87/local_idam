<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<style>
    .glowing {
        animation: glow 1.5s infinite alternate;
    }

    @keyframes glow {
        0% {
            box-shadow: 0 0 5px rgba(255, 193, 7, 0.4);
        }

        50% {
            box-shadow: 0 0 15px rgba(255, 193, 7, 0.8);
        }

        100% {
            box-shadow: 0 0 5px rgba(255, 193, 7, 0.4);
        }
    }

    /* iDAM AI Assistant — animated floating button */
    @keyframes aiPulse {
        0% {
            box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.7);
        }
        70% {
            box-shadow: 0 0 0 14px rgba(13, 110, 253, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(13, 110, 253, 0);
        }
    }
    @keyframes aiBtnBounce {
        0% { transform: translateY(0) scale(1); }
        25% { transform: translateY(-8px) scale(1.1); }
        50% { transform: translateY(0) scale(1); }
        75% { transform: translateY(-4px) scale(1.05); }
        100% { transform: translateY(0) scale(1); }
    }
    .aiBtnPulse {
        animation: aiPulse 2s infinite;
    }
    /* Bounce runs alongside the pulse so the glow never stops */
    .aiBtnBounce {
        animation: aiPulse 2s infinite, aiBtnBounce 0.6s ease-out;
    }
    .ai-agent-btn {
        width: 64px;
        height: 64px;
        padding: 0;
        border: 0;
        background: transparent;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        outline: none;
    }
    .ai-agent-avatar {
        width: 64px;
        height: 64px;
        object-fit: contain;
        border-radius: 50%;
        filter: drop-shadow(0 4px 10px rgba(0,0,0,0.3));
        transition: transform 0.2s ease;
    }
    .ai-agent-btn:hover .ai-agent-avatar,
    .ai-agent-btn:focus .ai-agent-avatar {
        transform: scale(1.08);
    }
    .ai-agent-avatar-sm {
        width: 20px;
        height: 20px;
        object-fit: contain;
        border-radius: 3px;
        margin-right: 0;
        filter: drop-shadow(0 1px 2px rgba(0,0,0,0.15));
    }
</style>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2">
                <h3 class="text-white mb-0">
                    Integrated Specimen Storage &amp; Disposal Manager (i-Dam)
                    <span class="text-warning fw-normal fs-5 ms-2">— <?= esc($unitLabel) ?></span>
                </h3>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm fw-semibold shadow-sm" id="btnShowDashboardGuide">
                        <i class="fa-solid fa-circle-question me-1"></i> Operations Guide
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm" id="readyDisposeCard">
                        <div class="card-body p-2">
                            <div id="readyDisposeChart" style="height:250px; cursor:pointer;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body p-2">
                            <div id="dailyChart" style="height:250px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body p-2">
                            <div id="durationChart" style="height:250px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body p-2">
                            <div id="statusChart" style="height:250px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body p-2">
                            <div id="storageChart" style="height:250px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://code.highcharts.com/highcharts.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    /* ===============================
        READY TO DISPOSE (Conditional Glow)
    ================================ */
    const readyDisposeData = [
        <?= (int)($readyDispose[1] ?? 0) ?>,
        <?= (int)($readyDispose[4] ?? 0) ?>,
        <?= (int)($readyDispose[2] ?? 0) ?>,
        <?= (int)($readyDispose[3] ?? 0) ?>,
        <?= (int)($readyDispose[5] ?? 0) ?>
    ];

    const totalReadyDispose = readyDisposeData.reduce((a, b) => a + b, 0);

    if (totalReadyDispose > 0) {
        document.getElementById('readyDisposeCard').classList.add('glowing');
    }

    Highcharts.chart('readyDisposeChart', {
        chart: {
            type: 'column',
            backgroundColor: null
        },
        title: {
            text: 'Ready to Dispose Specimens'
        },
        xAxis: {
            categories: ['7D Chiller', '14D Chiller', '14D Freezer', '21D Freezer', 'Custom']
        },
        yAxis: {
            title: {
                text: 'Specimens Count'
            }
        },
        plotOptions: {
            series: {
                cursor: 'pointer',
                point: {
                    events: {
                        click: function() {
                            window.location.href = "<?= site_url('specimen/disposal') ?>";
                        }
                    }
                }
            },
            column: {
                colorByPoint: true,
                colors: ['#007bff', '#00bcd4', '#ffc107', '#dc3545', '#6f42c1'],
                shadow: true
            }
        },
        series: [{
            name: 'Ready to Dispose',
            data: readyDisposeData
        }],
        accessibility: {
            enabled: false
        }
    });

    /* ===============================
        DAILY REGISTRATIONS
    ================================ */
    Highcharts.chart('dailyChart', {
        chart: {
            type: 'line',
            backgroundColor: null
        },
        title: {
            text: 'Daily Registrations'
        },
        xAxis: {
            categories: <?= json_encode(!empty($dailyRegistrations) ? array_keys($dailyRegistrations) : []) ?>
        },
        yAxis: {
            title: {
                text: 'Registrations'
            }
        },
        series: [{
            name: 'Registrations',
            data: <?= json_encode(!empty($dailyRegistrations) ? array_values($dailyRegistrations) : []) ?>
        }],
        accessibility: {
            enabled: false
        }
    });

    /* ===============================
        DURATION
    ================================ */
    Highcharts.chart('durationChart', {
        chart: {
            type: 'column',
            backgroundColor: null
        },
        title: {
            text: 'Specimens by Duration (<?= (int)($totalSpecimens ?? 0) ?>)'
        },
        xAxis: {
            categories: ['7D Chiller', '14D Chiller', '14D Freezer', '21D Freezer', 'Custom']
        },
        yAxis: {
            title: {
                text: 'Specimens Count'
            }
        },
        series: [{
            name: 'Duration',
            data: [
                <?= (int)($countsByDuration[1] ?? 0) ?>,
                <?= (int)($countsByDuration[4] ?? 0) ?>,
                <?= (int)($countsByDuration[2] ?? 0) ?>,
                <?= (int)($countsByDuration[3] ?? 0) ?>,
                <?= (int)($countsByDuration[5] ?? 0) ?>
            ],
            colorByPoint: true,
            colors: ['#007bff', '#00bcd4', '#ffc107', '#dc3545', '#6f42c1']
        }],
        accessibility: {
            enabled: false
        }
    });

    /* ===============================
        STATUS
    ================================ */
    /* ===============================
        STATUS (Updated to support 3 lifecycle states)
    ================================ */
    Highcharts.chart('statusChart', {
        chart: {
            type: 'pie',
            backgroundColor: null
        },
        title: {
            text: 'Specimens by Status'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.y}</b> ({point.percentage:.1f}%)'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: {
                    enabled: true,
                    format: '<b>{point.name}</b>: {point.y}'
                }
            }
        },
        series: [{
            name: 'Specimens',
            colorByPoint: true,
            data: [{
                    name: 'Cancelled',
                    y: <?= (int)($countsByStatus['Cancelled'] ?? 0) ?>,
                    color: '#dc3545' // Red
                },
                {
                    name: 'Active',
                    y: <?= (int)($countsByStatus['Active'] ?? 0) ?>,
                    color: '#28a745' // Green
                },
                {
                    name: 'Disposed',
                    y: <?= (int)($countsByStatus['Disposed'] ?? 0) ?>,
                    color: '#6c757d' // Muted Gray
                }
            ]
        }],
        accessibility: {
            enabled: false
        }
    });

    /* ===============================
        STORAGE
    ================================ */
    Highcharts.chart('storageChart', {
        chart: {
            type: 'column',
            backgroundColor: null
        },
        title: {
            text: 'Specimens by Storage'
        },
        xAxis: {
            categories: <?= json_encode(!empty($countsByStorage) ? array_keys($countsByStorage) : []) ?>
        },
        yAxis: {
            title: {
                text: 'Specimens Count'
            }
        },
        series: [{
            name: 'Storages',
            data: <?= json_encode(!empty($countsByStorage) ? array_values($countsByStorage) : []) ?>,
            color: '#6c757d'
        }],
        accessibility: {
            enabled: false
        }
    });

    /* ============================================================
      SweetAlert2: High-Volume Aggregated Notification Gateway
    ============================================================ */
    $(document).ready(function() {
        // Retrieve session parameters mapped as a clean integer format
        const userRole = <?= (int)session('role') ?>;
        const currentUserName = <?= json_encode(strtolower(session('username') ?: explode('@', session('email') ?? 'User')[0])) ?>;

        // Define shared English Welcome Alert HTML Layout
        const welcomeHtml = `
            <div class="text-start p-2 text-secondary" style="font-size: 0.9rem; line-height: 1.45;">
                <p class="mb-3">
                    Welcome! You have securely connected to your <strong>Specimen Management Dashboard Workspace</strong>.
                </p>
                <p class="mb-3 text-dark fw-medium">
                    From your account workspace profile panel, you can:
                </p>
                <ul class="text-muted mb-3 ps-3 small" style="list-style-type: square;">
                    <li class="mb-1">Register bulk specimen batches via <b>New Entry</b> (including backdated entries up to 7 days)</li>
                    <li class="mb-1">Inspect live container occupancy grids and filter categories in <b>List &amp; Containers</b></li>
                    <li class="mb-1">Process maturing queues in <b>Disposal Management</b> and monitor daily trends here</li>
                    <li class="mb-1">Customize your workspace background via <b>Wallpaper</b> in your profile dropdown (12 lab-themed presets)</li>
                </ul>
                <div class="p-2 bg-light border-start border-primary border-3 rounded text-muted small italic">
                    <i class="fa-solid fa-circle-nodes text-primary me-1"></i> Use the sidebar navigation menu link shortcuts to open your assigned laboratory workspaces.
                </div>
            </div>
        `;

        function showWelcomeGuideModal() {
            Swal.fire({
                title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-handshake text-primary me-2"></i>Welcome to iDam HoSZA System</div>',
                html: welcomeHtml,
                width: '520px',
                confirmButtonColor: '#0d6efd',
                confirmButtonText: 'Got It <i class="fa-solid fa-check ms-1" style="font-size: 11px;"></i>',
                customClass: {
                    popup: 'shadow-lg border-0 rounded-3',
                    actions: 'mt-1'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    sessionStorage.setItem('dashboard_welcome_shown', 'true');
                }
            });
        }

        // Helper function to render welcome alert once per window session tab footprint
        function triggerWelcomeAlert() {
            if (!sessionStorage.getItem('dashboard_welcome_shown')) {
                showWelcomeGuideModal();
            }
        }

        $(document).on('click', '#btnShowDashboardGuide', function() {
            showWelcomeGuideModal();
        });

        // ==========================================
        // BRANCH A: Role 2 (SuperUser) & Role 3 (Admin)
        // ==========================================
        if (userRole === 2 || userRole === 3) {
            if (typeof totalReadyDispose !== 'undefined' && totalReadyDispose > 0) {
                $.get("<?= site_url('specimen/disposal/details') ?>", function(data) {
                    let html = '<div class="px-1 text-start">';
                    const durations = {
                        1: '7-Day Retention Chiller',
                        4: '14-Day Retention Chiller',
                        2: '14-Day Retention Freezer',
                        3: '21-Day Retention Freezer',
                        5: 'Custom Days Retention'
                    };

                    let hasSpecimens = false;

                    // NEW HIGH-THROUGHPUT LOGIC: Aggregate raw items into summary buckets on the fly
                    const aggregatedSummary = {}; // Structure: { durationId: { unitName: count } }

                    for (const durationId in data) {
                        if (Object.prototype.hasOwnProperty.call(data, durationId) && data[durationId].length > 0) {
                            hasSpecimens = true;
                            if (!aggregatedSummary[durationId]) {
                                aggregatedSummary[durationId] = {};
                            }

                            data[durationId].forEach(specimen => {
                                const unitName = specimen.unit_name ? specimen.unit_name.trim() : 'Unassigned Unit';
                                aggregatedSummary[durationId][unitName] = (aggregatedSummary[durationId][unitName] || 0) + 1;
                            });
                        }
                    }

                    if (hasSpecimens) {
                        // Compute total pending count
                        let totalPending = 0;
                        for (const durationId in aggregatedSummary) {
                            for (const unitName in aggregatedSummary[durationId]) {
                                totalPending += aggregatedSummary[durationId][unitName];
                            }
                        }

                        // Color map for retention categories
                        const categoryColor = {
                            1: '#0d6efd',   // 7-Day Chiller - blue
                            4: '#17a2b8',   // 14-Day Chiller - teal
                            2: '#ffc107',   // 14-Day Freezer - amber
                            3: '#dc3545',   // 21-Day Freezer - red
                            5: '#6f42c1'    // Custom Days - purple
                        };

                        html += `
                            <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between gap-2 mb-3 p-3 small text-dark">
                                <div>
                                    <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
                                    <strong>Total Pending Disposals:</strong> <span class="badge bg-danger ms-2">${totalPending.toLocaleString()} sample(s)</span>
                                </div>
                                <a href="<?= site_url('specimen/disposal') ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-right-from-bracket me-1"></i> Go to Disposal
                                </a>
                            </div>
                            <div class="alert alert-light border-start border-primary border-3 py-2 px-3 mb-3 small text-dark">
                                <i class="fa-solid fa-user-check text-primary me-1"></i>
                                Welcome, <strong>${$('<div>').text(currentUserName).html()}</strong>!
                            </div>
                            <p class="text-muted small mb-3">
                                <i class="fa-solid fa-chart-pie me-1"></i> A high volume of stored samples have reached maturity. Below is a group category summary of actionable disposals:
                            </p>
                            <div class="table-responsive shadow-sm rounded border" style="max-height: 350px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover mb-0 align-middle" style="font-size: 0.85rem;">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th class="p-2 text-secondary small fw-semibold">Retention Category</th>
                                            <th class="p-2 text-secondary small fw-semibold">Laboratory Unit</th>
                                            <th class="p-2 text-center text-secondary small fw-semibold" style="width: 130px;">Disposable Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;

                        // Render table rows sequentially: Chiller 7D, Chiller 14D, Freezer 14D, Freezer 21D, Custom
                        const durationOrder = [1, 4, 2, 3, 5];
                        for (const durationId of durationOrder) {
                            if (!aggregatedSummary[durationId]) continue;
                            for (const unitName in aggregatedSummary[durationId]) {
                                const count = aggregatedSummary[durationId][unitName];
                                const color = categoryColor[durationId] ?? '#6c757d';
                                html += `
                                        <tr>
                                            <td class="p-2 fw-semibold text-dark small">
                                                <span class="badge" style="background:${color}; color:#fff; font-size:0.72rem; font-weight:600;">
                                                    <i class="fa-solid fa-clock-rotate-left me-1" style="font-size:0.65rem;"></i> ${durations[durationId]}
                                                </span>
                                            </td>
                                            <td class="p-2 text-dark fw-medium small">${unitName}</td>
                                            <td class="p-2 text-center fw-bold fs-6">
                                                <span class="badge bg-light-danger text-danger" style="font-size:0.85rem;">
                                                    ${count.toLocaleString()} samples
                                                </span>
                                            </td>
                                        </tr>`;
                            }
                        }

                        html += `
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3 text-center">
                                <small class="text-muted">
                                    <i class="fa-solid fa-info-circle me-1"></i> Click a category above or go to Disposal Management to process these specimens.
                                </small>
                            </div>`;
                    }
                    html += '</div>';

                    if (hasSpecimens) {
                        // Display the clean compact group summary table modal panel layout
                        Swal.fire({
                            title: '<div class="text-start fs-5 fw-bold text-dark border-bottom pb-2"><i class="fa-solid fa-dumpster-fire text-danger me-2"></i>Action Required: Actionable Disposals</div>',
                            html: html,
                            width: '680px',
                            confirmButtonColor: '#0d6efd',
                            confirmButtonText: '<i class="fa-solid fa-circle-check me-1"></i> Acknowledge Notice',
                            showDenyButton: false,
                            customClass: {
                                popup: 'shadow-lg border-0 rounded-3',
                                actions: 'mt-3',
                                confirmButton: 'btn btn-primary btn-sm'
                            },
                            buttonsStyling: false
                        });
                    } else {
                        // Fallback condition: Roles 2/3 have 0 pending approvals -> Fire Welcoming Panel
                        triggerWelcomeAlert();
                    }
                }, 'json').fail(function() {
                    triggerWelcomeAlert();
                });
            } else {
                triggerWelcomeAlert();
            }
        }
        // ==========================================
        // BRANCH B: Role 1 (Standard Lab User)
        // ==========================================
        else if (userRole === 1) {
            triggerWelcomeAlert();
        }
    });
</script>

<!-- iDAM AI Assistant — animated floating button (sudut kanan bawah) -->
<div id="aiAgentContainer" style="position: fixed; bottom: 24px; right: 24px; z-index: 1060;">
    <button type="button" id="aiAgentBtn" class="ai-agent-btn aiBtnPulse" title="iDAM Assistant" aria-label="iDAM Assistant">
        <img src="<?= base_url('assets/img/ai-agent.png') ?>" onerror="this.onerror=null;this.src='https://idam.unisza.edu.my/assets/img/ai-agent.png';" class="ai-agent-avatar" alt="AI Agent">
    </button>
</div>

<!-- iDAM AI Assistant — FAQ Chatbot Panel (slide from left) -->
<style>
    #aiBoxPanel {
        position: fixed;
        bottom: 104px;
        right: 100px;
        width: 300px;
        background: #ffffff;
        border: 1px solid #e3e6ea;
        border-radius: 16px 16px 4px 16px;
        color: #212529;
        padding: 0;
        z-index: 1061;
        display: none;
        animation: aiBoxSlideIn 0.35s ease-out;
        box-shadow: 0 10px 28px rgba(0,0,0,0.18);
        flex-direction: column;
        overflow: hidden;
        max-height: 420px;
    }
    /* Ekor bubble menghala ke avatar */
    #aiBoxPanel::after {
        content: "";
        position: absolute;
        right: 14px;
        bottom: -7px;
        width: 14px;
        height: 14px;
        background: #ffffff;
        border-right: 1px solid #e3e6ea;
        border-bottom: 1px solid #e3e6ea;
        transform: rotate(45deg);
        border-radius: 0 0 3px 0;
    }
    @keyframes aiBoxSlideIn {
        from { transform: translateX(-20px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes aiBoxSlideOut {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(-20px); }
    }
    /* Header panel */
    #aiBoxHeader {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        border-bottom: 1px solid #f0f2f5;
        background: #f8f9fa;
    }
    #aiBoxHeader .ai-status {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.66rem;
        font-weight: 600;
        color: #198754;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    #aiBoxHeader .ai-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #198754;
        box-shadow: 0 0 0 3px rgba(25,135,84,0.15);
        animation: aiStatusPulse 1.8s infinite;
    }
    @keyframes aiStatusPulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.35; }
    }
    /* FAQ list */
    #aiFaqList {
        overflow-y: auto;
        max-height: 260px;
    }
    .ai-faq-item {
        padding: 10px 14px;
        border-bottom: 1px solid #f0f2f5;
        cursor: pointer;
        font-size: 0.82rem;
        line-height: 1.4;
        transition: background 0.15s ease;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .ai-faq-item:last-child { border-bottom: none; }
    .ai-faq-item:hover { background: #f8f9fa; }
    .ai-faq-item .ai-q-icon {
        font-size: 0.85rem;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .ai-faq-item .ai-q-text { font-weight: 600; color: #343a40; }
    .ai-faq-item .ai-q-hint { font-size: 0.7rem; color: #6c757d; font-weight: 400; }
    /* Answer view */
    #aiAnswerView { display: none; flex-direction: column; height: 100%; }
    #aiBackBtn {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 10px 14px;
        border: none;
        background: #f8f9fa;
        color: #495057;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        border-bottom: 1px solid #e3e6ea;
        transition: background 0.15s ease;
    }
    #aiBackBtn:hover { background: #e9ecef; }
    #aiAnswerContent {
        padding: 14px;
        font-size: 0.84rem;
        line-height: 1.55;
        color: #212529;
        overflow-y: auto;
        flex: 1;
        white-space: pre-wrap;
    }
    /* Empty state */
    #aiEmptyState {
        padding: 20px 14px;
        text-align: center;
        color: #6c757d;
        font-size: 0.82rem;
    }
</style>

<div id="aiBoxPanel">
    <div id="aiBoxHeader">
        <img src="<?= base_url('assets/img/ai-agent.png') ?>" onerror="this.onerror=null;this.src='https://idam.unisza.edu.my/assets/img/ai-agent.png';" class="ai-agent-avatar-sm" alt="AI Agent">
        <span>iDAM Assistant</span>
        <span class="ai-status"><span class="ai-status-dot"></span>online</span>
    </div>

    <!-- FAQ List View -->
    <div id="aiFaqListView">
        <div id="aiFaqList"></div>
        <div id="aiEmptyState" style="display:none;">Tiada soalan untuk dipaparkan.</div>
    </div>

    <!-- Answer View -->
    <div id="aiAnswerView">
        <button type="button" id="aiBackBtn"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</button>
        <div id="aiAnswerContent"></div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const box = document.getElementById('aiBoxPanel');
        const btn = document.getElementById('aiAgentBtn');
        const faqList = document.getElementById('aiFaqList');
        const answerView = document.getElementById('aiAnswerView');
        const faqListView = document.getElementById('aiFaqListView');
        const answerContent = document.getElementById('aiAnswerContent');
        const backBtn = document.getElementById('aiBackBtn');

        // Fase 1: FAQ statis — tiada backend AI, tiada data keluar sistem
        const aiFaqs = [
            {
                q: 'Cara buat pelupusan specimen?',
                hint: 'Jadual pelupusan',
                a: 'Pergi ke <b>Disposal Management</b> di sidebar. Pilih specimen yang matang, klik <b>Dispose Selected</b> atau <b>Dispose All Queue</b>. Specimen akan dipindahkan ke status DISPOSED.'
            },
            {
                q: 'Cara muat naik gambar profil (avatar)?',
                hint: 'Profil pengguna',
                a: 'Klik ikon profil di sidebar → <b>Upload Avatar</b>. Pilih fail imej (JPG/PNG/WEBP, maksimum 2MB) dan simpan.'
            },
            {
                q: 'Cara tukar latar belakang (wallpaper)?',
                hint: 'Profil pengguna',
                a: 'Di panel profil, pilih salah satu dari 12 preset wallpaper atau gunakan video asal. Klik <b>Simpan</b> untuk apply.'
            },
            {
                q: 'Mana saya dapat lihat specimen yang tamat simpanan?',
                hint: 'Dashboard / Disposal',
                a: 'Dashboard menunjukkan <b>Ready to Dispose</b> di carta pertama. Atau pergi ke <b>Disposal Management</b> untuk senarai penuh specimen yang matang.'
            },
            {
                q: 'Apa maksud status specimen?',
                hint: 'Status lifecycle',
                a: '<b>Active</b> = sedang disimpan. <b>Disposed</b> = sudah dilupuskan. <b>Cancelled</b> = dibatalkan sebelum pelupusan.'
            },
            {
                q: 'Saya lupa kata laluan i-DAM, apa yang perlu buat?',
                hint: 'Akses iStaff',
                a: 'i-DAM menggunakan login SSO iStaff. Sila log masuk melalui iStaff dan klik ikon i-DAM. Tiada kata laluan terasing untuk i-DAM.'
            },
            {
                q: 'Cara daftar akaun pengguna baharu?',
                hint: 'New User',
                a: 'Pergi ke <b>New User</b> di sidebar dan isi borang pendaftaran. Admin akanulus permintaan anda.'
            },
            {
                q: 'Specimen saya ada di unit mana?',
                hint: 'Unit workspace',
                a: 'Unit anda ditetapkan oleh admin semasa login. Lihat di panel profil bawah halaman login, atau tanya admin unit anda.'
            },
            {
                q: 'Berapa specimen yang daftar hari ini?',
                hint: 'Statistik',
                a: '<b><?= (int)($dailyRegistrations[date("d M")] ?? 0) ?></b> specimen telah didaftarkan hari ini.'
            },
            {
                q: 'Berapa specimen yang dilupuskan hari ini?',
                hint: 'Statistik',
                a: '<b><?= (int)($disposedToday ?? 0) ?></b> specimen telah dilupuskan hari ini.'
            },
            {
                q: 'Jumlah specimen tahun ini?',
                hint: 'Statistik',
                a: '<b><?= (int)($totalSpecimensThisYear ?? 0) ?></b> specimen telah direkodkan tahun ini.'
            },
            {
                q: 'Saya perlu bantuan lebih lanjut, mana saya dapat hubungi?',
                hint: 'Sokongan',
                a: 'Sila hubungi administrator unit anda atau unit ICT UniSZA untuk sokongan teknikal i-DAM.'
            }
        ];

        // Time-based greeting
        function getTimeGreeting() {
            const hour = new Date().getHours();
            if (hour >= 5 && hour < 12) return 'Good morning';
            if (hour >= 12 && hour < 15) return 'Good afternoon';
            if (hour >= 15 && hour < 19) return 'Good evening';
            return 'Good night';
        }

        const aiUserName = <?= json_encode(strtolower(session('username') ?: explode('@', session('email') ?? 'User')[0])) ?>;

        let typingSession = 0;
        let isTyping = false;
        let isHovering = false;
        let dismissTimer = null;
        let currentFaqIndex = null;

        function renderFaqList() {
            faqList.innerHTML = '';
            aiFaqs.forEach((faq, index) => {
                const item = document.createElement('div');
                item.className = 'ai-faq-item';
                item.innerHTML = `
                    <span class="ai-q-icon">❓</span>
                    <div>
                        <div class="ai-q-text">${faq.q}</div>
                        <div class="ai-q-hint">${faq.hint}</div>
                    </div>
                `;
                item.addEventListener('click', () => showAnswer(index));
                faqList.appendChild(item);
            });
        }

        function typeWriter(text, index, sessionId, callback) {
            if (sessionId !== typingSession) return;
            if (index < text.length) {
                // Gunakan textContent semasa menaip supaya tag HTML (<b>, <i>) tidak pecah
                answerContent.textContent += text.charAt(index);
                setTimeout(function() {
                    typeWriter(text, index + 1, sessionId, callback);
                }, 30);
            } else if (callback) {
                // Setelah menaip selesai, tukar kepada innerHTML supaya tag HTML ditafsirkan betul
                answerContent.innerHTML = answerContent.textContent;
                callback();
            }
        }

        function showAnswer(faqIndex) {
            typingSession++;
            const sessionId = typingSession;
            currentFaqIndex = faqIndex;
            const faq = aiFaqs[faqIndex];

            // Switch to answer view
            faqListView.style.display = 'none';
            answerView.style.display = 'flex';
            answerContent.innerHTML = '';
            box.style.display = 'block';
            box.style.animation = 'aiBoxSlideIn 0.35s ease-out';
            btn.classList.add('aiBtnBounce');

            // Auto-scroll answer to top
            answerContent.scrollTop = 0;

            typeWriter(faq.a, 0, sessionId, function() {
                if (sessionId !== typingSession) return;
                scheduleDismiss();
            });
        }

        function showFaqList() {
            typingSession++;
            currentFaqIndex = null;
            answerView.style.display = 'none';
            faqListView.style.display = 'block';
            answerContent.innerHTML = '';
            if (box.style.display === 'none') {
                box.style.display = 'block';
                box.style.animation = 'aiBoxSlideIn 0.35s ease-out';
            }
            btn.classList.add('aiBtnBounce');
        }

        function scheduleDismiss() {
            if (!typingDone) return;
            dismissTimer = setTimeout(function() {
                dismissTimer = null;
                box.style.animation = 'aiBoxSlideOut 0.4s ease-out';
                setTimeout(function() {
                    box.style.display = 'none';
                    box.style.animation = '';
                    btn.classList.remove('aiBtnBounce');
                }, 400);
            }, 6000);
        }

        let typingDone = false;

        // Back button
        backBtn.addEventListener('click', function() {
            typingDone = false;
            if (dismissTimer) { clearTimeout(dismissTimer); dismissTimer = null; }
            showFaqList();
        });

        // Main button click: toggle panel
        btn.addEventListener('click', function() {
            if (box.style.display === 'block' && !box.style.display.includes('none')) {
                // Already open — toggle back to FAQ list
                typingDone = false;
                if (dismissTimer) { clearTimeout(dismissTimer); dismissTimer = null; }
                showFaqList();
            } else {
                // Open or reopen
                typingDone = false;
                if (dismissTimer) { clearTimeout(dismissTimer); dismissTimer = null; }
                renderFaqList();
                showFaqList();
            }
        });

        // Pause dismiss while hovering
        box.addEventListener('mouseenter', function() {
            isHovering = true;
            if (dismissTimer) { clearTimeout(dismissTimer); dismissTimer = null; }
        });
        box.addEventListener('mouseleave', function() {
            isHovering = false;
            if (typingDone) scheduleDismiss();
        });

        // Auto-start on page load
        renderFaqList();
        showNextContent();

        function showNextContent() {
            // Show greeting first then FAQ list
            typingSession++;
            const sessionId = typingSession;
            const greeting = getTimeGreeting() + ', ' + aiUserName + ' 👋';
            answerContent.innerHTML = '';
            answerView.style.display = 'flex';
            faqListView.style.display = 'none';
            box.style.display = 'block';
            box.style.animation = 'aiBoxSlideIn 0.35s ease-out';
            box.style.transform = 'translateX(0)';
            btn.classList.add('aiBtnBounce');

            typeWriter(greeting, 0, sessionId, function() {
                if (sessionId !== typingSession) return;
                typingDone = true;
                // After short pause, switch to FAQ list
                setTimeout(function() {
                    if (sessionId !== typingSession) return;
                    showFaqList();
                }, 1500);
                scheduleDismiss();
            });
        }
    });
</script>

<?= $this->endSection() ?>