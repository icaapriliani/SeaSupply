{{-- =========================================================================
     BUSINESS INTELLIGENCE (BI) OWNER — KONSOLIDASI 3 UMKM PADEMAWU
     Palet: Ocean Navy (#123B4A), Sea Teal (#168C83), Seafoam (#83C5BE), Surface (#F7F9F8)
     ========================================================================= --}}

@if(isset($bi))
<section aria-label="Business Intelligence Konsolidasi UMKM" class="mb-6">

    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-[#123B4A]">
                Business Intelligence Konsolidasi (3 UMKM Pademawu, Pamekasan)
            </h2>
            <p class="text-xs text-[#66767B]">
                Ringkasan performa omset, volume penjualan, laba bersih, dan porsi kategori olahan laut Madura.
            </p>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-medium bg-[#EAF6F5] text-[#168C83] border border-[#83C5BE]/50">
            <span class="w-2 h-2 rounded-full bg-[#168C83]"></span>
            Pademawu &bull; Pamekasan &amp; Sumenep
        </span>
    </div>

    {{-- 1. Kartu Metrik KPI BI (4 Kolom Responsif) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">

        {{-- KPI 1: Total Omset Konsolidasi --}}
        <div class="bg-white rounded-xl p-4 shadow-sm border border-[#D9E1E2] border-t-4 border-t-[#123B4A]">
            <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-medium text-[#66767B] uppercase tracking-wide">Total Omset Konsolidasi</span>
                <span class="w-8 h-8 rounded-lg bg-[#EAF2FB] text-[#123B4A] flex items-center justify-center text-sm shrink-0">💰</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-bold text-[#123B4A]">
                Rp {{ number_format($bi['consolidated_omzet'], 0, ',', '.') }}
            </div>
            <div class="mt-1.5 text-xs text-[#168C83] font-medium">
                Akumulasi 3 UMKM Olahan Laut
            </div>
        </div>

        {{-- KPI 2: Volume Terjual --}}
        <div class="bg-white rounded-xl p-4 shadow-sm border border-[#D9E1E2] border-t-4 border-t-[#168C83]">
            <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-medium text-[#66767B] uppercase tracking-wide">Volume Terjual</span>
                <span class="w-8 h-8 rounded-lg bg-[#EAF6F5] text-[#168C83] flex items-center justify-center text-sm shrink-0">⚖️</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-bold text-[#168C83]">
                {{ number_format($bi['consolidated_volume_kg'], 2, ',', '.') }} kg
            </div>
            <div class="mt-1.5 text-xs text-[#66767B]">
                Total berat produk terkirim
            </div>
        </div>

        {{-- KPI 3: Laba Bersih Usaha --}}
        <div class="bg-white rounded-xl p-4 shadow-sm border border-[#D9E1E2] border-t-4 border-t-[#83C5BE]">
            <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-medium text-[#66767B] uppercase tracking-wide">Laba Bersih Usaha</span>
                <span class="w-8 h-8 rounded-lg bg-[#E8F5EE] text-[#27845A] flex items-center justify-center text-sm shrink-0">📈</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-bold text-[#123B4A]">
                Rp {{ number_format($bi['net_profit'], 0, ',', '.') }}
            </div>
            <div class="mt-1.5 text-xs text-[#27845A] font-medium">
                Setelah HPP &amp; kas operasional (Rp {{ number_format($bi['total_expenses'], 0, ',', '.') }})
            </div>
        </div>

        {{-- KPI 4: Indikator Stok Minimum --}}
        @php
            $hasLowStock = ($bi['low_stock_count'] ?? 0) > 0;
        @endphp
        <div class="bg-white rounded-xl p-4 shadow-sm border border-[#D9E1E2] border-t-4 {{ $hasLowStock ? 'border-t-[#E76F51]' : 'border-t-[#27845A]' }}">
            <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-medium text-[#66767B] uppercase tracking-wide">Indikator Stok Minimum</span>
                <span class="w-8 h-8 rounded-lg {{ $hasLowStock ? 'bg-[#FAEAEA] text-[#C94C4C]' : 'bg-[#E8F5EE] text-[#27845A]' }} flex items-center justify-center text-sm shrink-0">
                    {{ $hasLowStock ? '⚠️' : '✅' }}
                </span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-bold {{ $hasLowStock ? 'text-[#C94C4C]' : 'text-[#27845A]' }}">
                {{ $bi['low_stock_count'] }} Produk
            </div>
            <div class="mt-1.5 text-xs {{ $hasLowStock ? 'text-[#C94C4C]' : 'text-[#27845A]' }}">
                @if($hasLowStock)
                    Perlu restock (&le; 20 unit)
                @else
                    Semua stok aman (&gt; 20 unit)
                @endif
            </div>
        </div>

    </div>

    {{-- 2. Grafik Tren Omset & Diagram Donat 3 UMKM --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Grafik Tren Omset Bulanan / Mingguan (2/3 width di desktop) --}}
        <div class="lg:col-span-2 bg-white rounded-xl p-4 sm:p-5 shadow-sm border border-[#D9E1E2]">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-semibold text-[#123B4A]">Tren Omset Penjualan</h3>
                    <p class="text-xs text-[#66767B]" id="biTrendSubtitle">Pertumbuhan omset konsolidasi 6 bulan terakhir</p>
                </div>
                <div class="inline-flex rounded-lg bg-[#F7F9F8] p-1 border border-[#D9E1E2] self-start sm:self-auto" role="group" aria-label="Pilih periode tren omset">
                    <button type="button"
                            id="btnTrendMonthly"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md bg-[#123B4A] text-white transition cursor-pointer">
                        Bulanan
                    </button>
                    <button type="button"
                            id="btnTrendWeekly"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md text-[#66767B] hover:text-[#123B4A] transition cursor-pointer">
                        Mingguan
                    </button>
                </div>
            </div>
            <div class="relative w-full h-64 sm:h-72">
                <canvas id="biRevenueTrendChart"></canvas>
            </div>
        </div>

        {{-- Diagram Donat Porsi Penjualan 3 UMKM (1/3 width di desktop) --}}
        <div class="bg-white rounded-xl p-4 sm:p-5 shadow-sm border border-[#D9E1E2] flex flex-col justify-between">
            <div>
                <h3 class="text-base font-semibold text-[#123B4A]">Porsi Penjualan 3 UMKM</h3>
                <p class="text-xs text-[#66767B] mb-3">Kontribusi kategori olahan laut Pademawu</p>
            </div>

            <div class="relative w-full h-48 flex items-center justify-center my-1">
                <canvas id="biUmkmDonutChart"></canvas>
            </div>

            <div class="mt-4 space-y-2 border-t border-[#D9E1E2] pt-3">
                @foreach($bi['umkm_share'] as $item)
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-sm shrink-0" style="background-color: {{ $item['color'] }};"></span>
                        <span class="font-medium text-[#25343A]">{{ $item['name'] }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-[#123B4A]">{{ $item['percent'] }}%</span>
                        <span class="text-[#66767B] ml-1">(Rp {{ number_format($item['omzet'], 0, ',', '.') }})</span>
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

    // 1. Tren Omset Chart (Bar + Line)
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
            activeBtn.classList.add('bg-[#123B4A]', 'text-white');
            activeBtn.classList.remove('text-[#66767B]');
            inactiveBtn.classList.remove('bg-[#123B4A]', 'text-white');
            inactiveBtn.classList.add('text-[#66767B]');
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
