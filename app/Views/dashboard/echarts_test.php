<?= $this->extend('layout/page_layout') ?>
<?= $this->section('content') ?>

<style>
    .echarts-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        border: none;
        overflow: hidden;
    }
    .echarts-card .card-header {
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        padding: 1rem 1.25rem;
        font-weight: 700;
        color: #212529;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .echarts-container {
        height: 320px;
        width: 100%;
    }
    .gauge-text {
        font-size: 0.875rem;
        color: #6c757d;
        text-align: center;
        margin-top: 0.5rem;
    }
    .echarts-badge {
        display: inline-block;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .badge-active { background: #d1e7dd; color: #0f5132; }
    .badge-cancelled { background: #f8d7da; color: #842029; }
    .badge-disposed { background: #e2e3e5; color: #41484c; }
</style>

<div id="layoutSidenav_content">
    <main>
        <div class="container-fluid px-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-4 gap-2">
                <h3 class="text-white mb-0">
                    Apache ECharts Dashboard (Ujian)
                    <span class="text-warning fw-normal fs-5 ms-2">— Test Mode</span>
                </h3>
                <a href="<?= base_url('/') ?>" class="btn btn-outline-light btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard Utama
                </a>
            </div>

            <!-- Row 1: Donut Status + Bar Harian -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card echarts-card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-circle-info text-primary"></i>
                            Specimens by Status (Donut)
                        </div>
                        <div class="card-body p-0">
                            <div id="echartsStatus" class="echarts-container"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card echarts-card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-calendar-days text-info"></i>
                            Daily Registrations (7 Hari)
                        </div>
                        <div class="card-body p-0">
                            <div id="echartsDaily" class="echarts-container"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Gauge Kapasiti Storan & Specimens by Storage -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card echarts-card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-gauge-high text-success"></i>
                            Storage Capacity Utilization (Gauge)
                        </div>
                        <div class="card-body p-0">
                            <div id="echartsGauge" class="echarts-container"></div>
                            <div class="gauge-text">Simulasi tahap penuh kotak storan untuk ujian visualisasi ECharts</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card echarts-card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-database text-secondary"></i>
                            Specimens by Storage (Column)
                        </div>
                        <div class="card-body p-0">
                            <div id="echartsStorage" class="echarts-container"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="alert alert-light border-start border-info border-3 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-flask text-info"></i>
                            <div>
                                <strong class="text-dark">Mod Ujian Apache ECharts</strong>
                                <div class="small text-muted">Ini adalah halaman ujian visualization alternatif bagi Dashboard i-DAM. Data yang dipaparkan adalah simulasi untuk ujian sahaja.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        // ---------------------------------------------------------
        // 1. DONUT: Specimens by Status
        // ---------------------------------------------------------
        const statusChart = echarts.init(document.getElementById('echartsStatus'));
        const statusOption = {
            tooltip: {
                trigger: 'item',
                formatter: '{b}: {c} ({d}%)'
            },
            legend: {
                orient: 'vertical',
                left: 'left',
                top: 'middle',
                textStyle: { color: '#6c757d', fontSize: 12 }
            },
            series: [{
                name: 'Status',
                type: 'pie',
                radius: ['40%', '70%'],
                avoidLabelOverlap: false,
                itemStyle: {
                    borderRadius: 8,
                    borderColor: '#fff',
                    borderWidth: 3
                },
                label: {
                    show: false,
                    position: 'center'
                },
                emphasis: {
                    label: {
                        show: true,
                        fontSize: 16,
                        fontWeight: 'bold'
                    }
                },
                labelLine: {
                    show: false
                },
                data: [
                    { value: 124, name: 'Active', itemStyle: { color: '#28a745' } },
                    { value: 45, name: 'Cancelled', itemStyle: { color: '#dc3545' } },
                    { value: 38, name: 'Disposed', itemStyle: { color: '#6c757d' } }
                ]
            }]
        };
        statusChart.setOption(statusOption);

        // ---------------------------------------------------------
        // 2. BAR: Daily Registrations (7 Hari)
        // ---------------------------------------------------------
        const dailyChart = echarts.init(document.getElementById('echartsDaily'));
        const dailyOption = {
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' }
            },
            xAxis: {
                type: 'category',
                data: ['Hari 1', 'Hari 2', 'Hari 3', 'Hari 4', 'Hari 5', 'Hari 6', 'Hari 7'],
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } }
            },
            yAxis: {
                type: 'value',
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } },
                splitLine: { lineStyle: { color: '#f1f3f5' } }
            },
            grid: { left: 30, right: 30, bottom: 40, top: 30 },
            series: [{
                name: 'Registrations',
                type: 'bar',
                data: [12, 19, 15, 25, 22, 30, 28],
                itemStyle: {
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: '#0d6efd' },
                        { offset: 1, color: '#0a58ca' }
                    ]),
                    borderRadius: [6, 6, 0, 0]
                },
                barWidth: 24,
                emphasis: {
                    itemStyle: { color: '#6610f2' }
                }
            }]
        };
        dailyChart.setOption(dailyOption);

        // ---------------------------------------------------------
        // 3. GAUGE: Storage Capacity Utilization
        // ---------------------------------------------------------
        const gaugeChart = echarts.init(document.getElementById('echartsGauge'));
        const gaugeOption = {
            tooltip: { formatter: '{a} <br/>{b} : {c}%' },
            series: [{
                name: 'Storage Utilization',
                type: 'gauge',
                startAngle: 180,
                endAngle: 0,
                min: 0,
                max: 100,
                position: 'center',
                progress: { show: true, width: 18, roundCap: true },
                axisLine: {
                    lineStyle: {
                        width: 18,
                        color: [
                            [0.33, '#28a745'],
                            [0.66, '#ffc107'],
                            [1, '#dc3545']
                        ]
                    }
                },
                pointer: { show: false },
                axisTick: { show: false },
                splitLine: {
                    show: true,
                    distance: 10,
                    length: 6,
                    lineStyle: { color: '#e9ecef', width: 1 }
                },
                axisLabel: {
                    distance: 20,
                    color: '#6c757d',
                    fontSize: 11,
                    formatter: '{value}%'
                },
                title: {
                    show: true,
                    offsetCenter: [0, '-20%'],
                    textStyle: { fontSize: 16, fontWeight: 'bold', color: '#212529' }
                },
                detail: {
                    valueAnimation: true,
                    offsetCenter: [0, '10%'],
                    fontSize: 32,
                    fontWeight: 'bold',
                    color: '#212529',
                    formatter: '{value}%'
                },
                data: [{ value: 72, name: 'Capacity Used' }]
            }]
        };
        gaugeChart.setOption(gaugeOption);

        // ---------------------------------------------------------
        // 4. BAR: Specimens by Duration
        // ---------------------------------------------------------
        const durationChart = echarts.init(document.getElementById('echartsDuration'));
        const durationOption = {
            tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
            xAxis: {
                type: 'category',
                data: ['7D Chiller', '14D Chiller', '14D Freezer', '21D Freezer', 'Custom'],
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } }
            },
            yAxis: {
                type: 'value',
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } },
                splitLine: { lineStyle: { color: '#f1f3f5' } }
            },
            grid: { left: 30, right: 30, bottom: 40, top: 30 },
            series: [{
                name: 'Duration',
                type: 'bar',
                data: [145, 98, 67, 41, 23],
                itemStyle: {
                    color: function(params) {
                        const colorMap = ['#0d6efd', '#00bcd4', '#ffc107', '#dc3545', '#6f42c1'];
                        return colorMap[params.dataIndex];
                    },
                    borderRadius: [6, 6, 0, 0]
                },
                barWidth: 28,
                emphasis: {
                    itemStyle: { shadowBlur: 10, shadowColor: 'rgba(0,0,0,0.2)' }
                }
            }]
        };
        durationChart.setOption(durationOption);

        // ---------------------------------------------------------
        // 5. COLUMN: Specimens by Storage
        // ---------------------------------------------------------
        const storageChart = echarts.init(document.getElementById('echartsStorage'));
        const storageOption = {
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' }
            },
            xAxis: {
                type: 'category',
                data: ['Chiller 1 - Hematology', 'Freezer 1 - Hematology', 'Chiller 1 - Biochemistry', 'Chiller B - Immunoassay', 'Freezer 1 - Biochemistry'],
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } }
            },
            yAxis: {
                type: 'value',
                axisLabel: { color: '#6c757d', fontSize: 11 },
                axisLine: { lineStyle: { color: '#e9ecef' } },
                splitLine: { lineStyle: { color: '#f1f3f5' } }
            },
            grid: { left: 40, right: 30, bottom: 40, top: 30 },
            series: [{
                name: 'Specimens',
                type: 'bar',
                data: [89, 67, 112, 54, 78],
                itemStyle: {
                    color: '#00bcd4',
                    borderRadius: [6, 6, 0, 0]
                },
                barWidth: 28,
                emphasis: {
                    itemStyle: { shadowBlur: 10, shadowColor: 'rgba(0,0,0,0.2)' }
                }
            }]
        };
        storageChart.setOption(storageOption);

        // Resize handler
        window.addEventListener('resize', function() {
            statusChart.resize();
            dailyChart.resize();
            gaugeChart.resize();
            durationChart.resize();
            storageChart.resize();
        });
    });
</script>

<?= $this->endSection() ?>