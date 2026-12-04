{{-- =========================================================================
     BUSINESS INTELLIGENCE (BI) OWNER — KONSOLIDASI 3 UMKM PADEMAWU
     Palet: Ocean Navy (#123B4A), Sea Teal (#168C83), Seafoam (#83C5BE), Surface (#F7F9F8)
     ========================================================================= --}}

@if(isset($bi))
<section aria-label="Business Intelligence Konsolidasi UMKM" class="ss-bi-panel">

    {{-- Header Section --}}
    <div class="ss-bi-header">
        <div>
            <h2 style="font-size:17px;font-weight:700;color:var(--color-ocean-navy);line-height:1.35;margin-bottom:4px;">
                Business Intelligence Konsolidasi (3 UMKM Pademawu, Pamekasan)
            </h2>
            <p style="font-size:12px;color:var(--color-muted);line-height:1.5;">
                Ringkasan performa omset, volume penjualan, laba bersih, dan porsi kategori olahan laut Madura.
            </p>
        </div>
        <span style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:9999px;font-size:12px;font-weight:600;background:#EAF6F5;color:#168C83;border:1px solid rgba(131,197,190,0.55);white-space:nowrap;">
            <span style="width:8px;height:8px;border-radius:9999px;background:#168C83;display:inline-block;"></span>
            Pademawu &bull; Pamekasan &amp; Sumenep
        </span>
    </div>

    {{-- 1. Kartu Metrik KPI BI (4 Kolom Responsif dengan Jarak Rapi) --}}
    <div class="ss-bi-kpi-grid">

        {{-- KPI 1: Total Omset Konsolidasi --}}
        <div class="ss-bi-kpi-card" style="border-top:4px solid #123B4A;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                <span style="font-size:11px;font-weight:600;color:#66767B;text-transform:uppercase;letter-spacing:.04em;line-height:1.4;">
                    Total Omset Konsolidasi
                </span>
                <span style="width:32px;height:32px;border-radius:8px;background:#EAF2FB;color:#123B4A;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
                    💰
                </span>
            </div>
            <div style="font-size:21px;font-weight:700;color:#123B4A;line-height:1.2;">
                Rp {{ number_format($bi['consolidated_omzet'], 0, ',', '.') }}
            </div>
            <div style="font-size:12px;color:#168C83;font-weight:500;line-height:1.4;">
                Akumulasi 3 UMKM Olahan Laut
            </div>
        </div>

        {{-- KPI 2: Volume Terjual --}}
        <div class="ss-bi-kpi-card" style="border-top:4px solid #168C83;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                <span style="font-size:11px;font-weight:600;color:#66767B;text-transform:uppercase;letter-spacing:.04em;line-height:1.4;">
                    Volume Terjual
                </span>
                <span style="width:32px;height:32px;border-radius:8px;background:#EAF6F5;color:#168C83;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
                    ⚖️
                </span>
            </div>
            <div style="font-size:21px;font-weight:700;color:#168C83;line-height:1.2;">
                {{ number_format($bi['consolidated_volume_kg'], 2, ',', '.') }} kg
            </div>
            <div style="font-size:12px;color:#66767B;line-height:1.4;">
                Total berat produk terkirim
            </div>
        </div>

        {{-- KPI 3: Laba Bersih Usaha --}}
        <div class="ss-bi-kpi-card" style="border-top:4px solid #83C5BE;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                <span style="font-size:11px;font-weight:600;color:#66767B;text-transform:uppercase;letter-spacing:.04em;line-height:1.4;">
                    Laba Bersih Usaha
                </span>
                <span style="width:32px;height:32px;border-radius:8px;background:#E8F5EE;color:#27845A;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
                    📈
                </span>
            </div>
            <div style="font-size:21px;font-weight:700;color:#123B4A;line-height:1.2;">
                Rp {{ number_format($bi['net_profit'], 0, ',', '.') }}
            </div>
            <div style="font-size:12px;color:#27845A;font-weight:500;line-height:1.4;">
                Setelah kas operasional Rp {{ number_format($bi['total_expenses'], 0, ',', '.') }}
            </div>
        </div>

        {{-- KPI 4: Indikator Stok Minimum --}}
        @php
            $hasLowStock = ($bi['low_stock_count'] ?? 0) > 0;
        @endphp
        <div class="ss-bi-kpi-card" style="border-top:4px solid {{ $hasLowStock ? '#E76F51' : '#27845A' }};">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
                <span style="font-size:11px;font-weight:600;color:#66767B;text-transform:uppercase;letter-spacing:.04em;line-height:1.4;">
                    Indikator Stok Minimum
                </span>
                <span style="width:32px;height:32px;border-radius:8px;background:{{ $hasLowStock ? '#FAEAEA' : '#E8F5EE' }};color:{{ $hasLowStock ? '#C94C4C' : '#27845A' }};display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
                    {{ $hasLowStock ? '⚠️' : '✅' }}
                </span>
            </div>
            <div style="font-size:21px;font-weight:700;color:{{ $hasLowStock ? '#C94C4C' : '#27845A' }};line-height:1.2;">
                {{ $bi['low_stock_count'] }} Produk
            </div>
            <div style="font-size:12px;color:{{ $hasLowStock ? '#C94C4C' : '#27845A' }};line-height:1.4;">
                @if($hasLowStock)
                    Perlu restock (&le; 20 unit)
                @else
                    Semua stok aman (&gt; 20 unit)
                @endif
            </div>
        </div>

    </div>

    {{-- 2. Grafik Tren Omset & Diagram Donat 3 UMKM --}}
    <div class="ss-bi-chart-grid">

        {{-- Grafik Tren Omset Bulanan / Mingguan --}}
        <div class="ss-bi-chart-card">
            <div class="ss-bi-chart-card__header">
                <div>
                    <h3 style="font-size:15px;font-weight:600;color:#123B4A;margin-bottom:2px;">Tren Omset Penjualan</h3>
                    <p style="font-size:12px;color:#66767B;" id="biTrendSubtitle">Pertumbuhan omset konsolidasi 6 bulan terakhir</p>
                </div>
                <div class="ss-bi-toggle" role="group" aria-label="Pilih periode tren omset">
                    <button type="button"
                            id="btnTrendMonthly"
                            class="ss-bi-toggle__btn is-active">
                        Bulanan
                    </button>
                    <button type="button"
                            id="btnTrendWeekly"
                            class="ss-bi-toggle__btn">
                        Mingguan
                    </button>
                </div>
            </div>
            <div style="position:relative;width:100%;height:260px;">
                <canvas id="biRevenueTrendChart"></canvas>
            </div>
        </div>

        {{-- Diagram Donat Porsi Penjualan 3 UMKM --}}
        <div class="ss-bi-chart-card" style="justify-content:space-between;">
            <div style="margin-bottom:12px;">
                <h3 style="font-size:15px;font-weight:600;color:#123B4A;margin-bottom:2px;">Porsi Penjualan 3 UMKM</h3>
                <p style="font-size:12px;color:#66767B;">Kontribusi kategori olahan laut Pademawu</p>
            </div>

            <div style="position:relative;width:100%;height:190px;display:flex;align-items:center;justify-content:center;margin:6px 0;">
                <canvas id="biUmkmDonutChart"></canvas>
            </div>

            <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--color-border);display:flex;flex-direction:column;gap:8px;">
                @foreach($bi['umkm_share'] as $item)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;">
                    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                        <span style="width:11px;height:11px;border-radius:3px;flex-shrink:0;background-color:{{ $item['color'] }};"></span>
                        <span style="font-weight:500;color:#25343A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $item['name'] }}</span>
                    </div>
                    <div style="text-align:right;white-space:nowrap;">
                        <span style="font-weight:700;color:#123B4A;">{{ $item['percent'] }}%</span>
                        <span style="color:#66767B;margin-left:4px;">(Rp {{ number_format($item['omzet'], 0, ',', '.') }})</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>
</section>

@once
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const monthlyData = @json($bi['monthly_trend']);
    const weeklyData  = @json($bi['weekly_trend']);
    const umkmShare   = @json($bi['umkm_share']);

    // 1. Tren Omset Chart
    const trendCanvas = document.getElementById('biRevenueTrendChart');
    if (trendCanvas) {
        const trendCtx = trendCanvas.getContext('2d');
        const trendChart = new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.labels,
                datasets: [{
                    label: 'Omset Penjualan (Rp)',
                    data: monthlyData.values,
                    backgroundColor: 'rgba(22, 140, 131, 0.85)',
                    hoverBackgroundColor: '#123B4A',
                    borderColor: '#123B4A',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 44
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#123B4A',
                        callbacks: {
                            label: ctx => 'Omset: Rp ' + Number(ctx.raw).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#EEF2F3' },
                        ticks: {
                            color: '#66767B',
                            font: { size: 11 },
                            callback: val => 'Rp ' + (val / 1000000).toFixed(1) + ' jt'
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#25343A', font: { size: 11 } }
                    }
                }
            }
        });

        const btnMonthly = document.getElementById('btnTrendMonthly');
        const btnWeekly  = document.getElementById('btnTrendWeekly');
        const subtitle   = document.getElementById('biTrendSubtitle');

        const setActiveButton = (activeBtn, inactiveBtn) => {
            activeBtn.classList.add('is-active');
            inactiveBtn.classList.remove('is-active');
        };

        btnMonthly?.addEventListener('click', () => {
            trendChart.data.labels = monthlyData.labels;
            trendChart.data.datasets[0].data = monthlyData.values;
            trendChart.update();
            subtitle.textContent = 'Pertumbuhan omset konsolidasi 6 bulan terakhir';
            setActiveButton(btnMonthly, btnWeekly);
        });

        btnWeekly?.addEventListener('click', () => {
            trendChart.data.labels = weeklyData.labels;
            trendChart.data.datasets[0].data = weeklyData.values;
            trendChart.update();
            subtitle.textContent = 'Pertumbuhan omset konsolidasi 4 minggu terakhir';
            setActiveButton(btnWeekly, btnMonthly);
        });
    }

    // 2. Donut Chart 3 UMKM
    const donutCanvas = document.getElementById('biUmkmDonutChart');
    if (donutCanvas) {
        new Chart(donutCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: umkmShare.map(item => item.name),
                datasets: [{
                    data: umkmShare.map(item => item.percent),
                    backgroundColor: umkmShare.map(item => item.color),
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#123B4A',
                        callbacks: {
                            label: ctx => `${ctx.label}: ${ctx.raw}%`
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
@endif
@endif
