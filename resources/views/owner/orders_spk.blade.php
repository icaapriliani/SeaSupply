@extends('layouts.owner')

@section('title', 'Prioritas Pengiriman SPK TOPSIS')
@section('header-title', 'Rekomendasi Prioritas Pengiriman (SPK TOPSIS)')

@section('content')

{{-- ── TAB NAVIGASI & RINGKASAN TOPSIS ──────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h2 class="text-lg font-semibold text-[#123B4A]">Antrian Pengiriman Berbasis SPK TOPSIS</h2>
        <p class="text-xs text-[#66767B]">
            Urutan prioritas pengiriman dari pusat UMKM Pademawu, Pamekasan ke wilayah Pamekasan &amp; Sumenep berdasarkan nilai preferensi (V<sub>i</sub>).
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('owner.orders') }}"
           class="ss-chip" style="padding:6px 14px;font-size:12px;">
            ← Semua Pesanan ({{ $counts['all'] ?? 0 }})
        </a>
        <a href="{{ route('owner.orders.spk_priority') }}"
           class="ss-chip active" style="padding:6px 14px;font-size:12px;">
            🎯 Prioritas SPK TOPSIS
        </a>
    </div>
</div>

{{-- ── RINGKASAN KATEGORI PRIORITAS ─────────────────────────────────── --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl p-4 border border-[#D9E1E2] border-l-4 border-l-[#C94C4C] shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs text-[#66767B] font-medium">Prioritas Tinggi (V<sub>i</sub> &ge; 0,65)</div>
            <div class="text-xl font-bold text-[#123B4A] mt-0.5">{{ $counts['high'] ?? 0 }} Pesanan</div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FAEAEA] text-[#C94C4C]">Tinggi</span>
    </div>

    <div class="bg-white rounded-xl p-4 border border-[#D9E1E2] border-l-4 border-l-[#D49A24] shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs text-[#66767B] font-medium">Prioritas Sedang (0,40 – 0,64)</div>
            <div class="text-xl font-bold text-[#123B4A] mt-0.5">{{ $counts['medium'] ?? 0 }} Pesanan</div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FDF6E3] text-[#D49A24]">Sedang</span>
    </div>

    <div class="bg-white rounded-xl p-4 border border-[#D9E1E2] border-l-4 border-l-[#168C83] shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs text-[#66767B] font-medium">Prioritas Normal (&lt; 0,40)</div>
            <div class="text-xl font-bold text-[#123B4A] mt-0.5">{{ $counts['normal'] ?? 0 }} Pesanan</div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EAF6F5] text-[#168C83]">Normal</span>
    </div>
</div>

{{-- ── TABEL RANKING SPK TOPSIS ─────────────────────────────────────── --}}
<section class="bg-white rounded-xl shadow-sm border border-[#D9E1E2] overflow-hidden mb-6" aria-label="Tabel Prioritas Pengiriman SPK TOPSIS">
    <div class="px-4 sm:px-5 py-3.5 bg-[#F7F9F8] border-b border-[#D9E1E2] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="text-xs text-[#25343A]">
            <strong class="text-[#123B4A]">Kriteria Pembobotan TOPSIS:</strong>
            C1: Ongkos Kirim (Cost 20%) &bull; C2: Jarak Pengiriman (Cost 25%) &bull; C3: Kuantitas Pesanan (Benefit 25%) &bull; C4: Tingkat Keawetan (Benefit 30%)
        </div>
        <span class="text-xs font-medium text-[#168C83]">Asal: Pademawu, Pamekasan</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#D9E1E2] text-sm">
            <thead class="bg-[#123B4A] text-white">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Peringkat</th>
                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">ID Pesanan</th>
                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Nama Pembeli</th>
                    <th class="px-4 py-3 text-left font-semibold">Alamat Tujuan</th>
                    <th class="px-4 py-3 text-right font-semibold whitespace-nowrap">Jarak (km)</th>
                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Nilai Preferensi (V<sub>i</sub>)</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Prioritas</th>
                    <th class="px-4 py-3 text-right font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#D9E1E2] bg-white">
                @forelse($rankedOrders as $row)
                @php
                    $badgeClass = match($row['priority_badge']) {
                        'Tinggi' => 'bg-[#FAEAEA] text-[#C94C4C] border border-[#C94C4C]/30',
                        'Sedang' => 'bg-[#FDF6E3] text-[#D49A24] border border-[#D49A24]/30',
                        default  => 'bg-[#EAF6F5] text-[#168C83] border border-[#83C5BE]',
                    };
                    $viPercent = min(100, max(5, round($row['vi'] * 100)));
                    $isAlreadyShipped = in_array($row['status'], ['shipped', 'completed']);
                @endphp
                <tr id="spk-row-{{ $row['order_code'] }}" class="hover:bg-[#F7F9F8] transition">
                    {{-- Peringkat --}}
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $row['rank'] === 1 ? 'bg-[#123B4A] text-white' : ($row['rank'] <= 3 ? 'bg-[#EAF6F5] text-[#123B4A]' : 'bg-[#F7F9F8] text-[#66767B]') }}">
                            Rank {{ $row['rank'] }}
                        </span>
                    </td>

                    {{-- ID Pesanan --}}
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="font-mono font-bold text-[#123B4A]">#{{ $row['order_code'] }}</div>
                        <div class="text-xs text-[#66767B]">Rp {{ number_format($row['total_amount'], 0, ',', '.') }} &bull; {{ $row['total_weight'] }} kg</div>
                    </td>

                    {{-- Nama Pembeli --}}
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="font-medium text-[#25343A]">{{ $row['buyer_name'] }}</div>
                        <div class="text-xs text-[#66767B]">{{ $row['buyer_phone'] }}</div>
                    </td>

                    {{-- Alamat Tujuan --}}
                    <td class="px-4 py-3 max-w-xs">
                        <div class="text-[#25343A] line-clamp-2">{{ $row['destination'] }}</div>
                        <div class="text-xs text-[#66767B]">{{ $row['item_summary'] }}</div>
                    </td>

                    {{-- Jarak Pengiriman --}}
                    <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-[#123B4A]">
                        {{ number_format($row['distance_km'], 1, ',', '.') }} km
                    </td>

                    {{-- Nilai Preferensi Vi --}}
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-[#123B4A] w-14">{{ number_format($row['vi'], 4, ',', '.') }}</span>
                            <div class="w-16 h-2 rounded-full bg-[#EEF2F3] overflow-hidden hidden sm:block">
                                <div class="h-full rounded-full bg-[#168C83]" style="width: {{ $viPercent }}%;"></div>
                            </div>
                        </div>
                    </td>

                    {{-- Badge Status Prioritas --}}
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                            {{ $row['priority_badge'] }}
                        </span>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('owner.orders.receipt', $row['order_code']) }}"
                               target="_blank"
                               class="px-2.5 py-1.5 rounded-lg border border-[#D9E1E2] text-xs font-medium text-[#123B4A] hover:bg-[#F7F9F8] transition"
                               title="Cetak Nota / Surat Jalan">
                                🖨️ Nota
                            </a>
                            <button type="button"
                                    class="btn-dispatch-order px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $isAlreadyShipped ? 'bg-[#D9E1E2] text-[#66767B] cursor-not-allowed' : 'bg-[#168C83] hover:bg-[#123B4A] text-white' }}"
                                    data-order-code="{{ $row['order_code'] }}"
                                    {{ $isAlreadyShipped ? 'disabled' : '' }}>
                                {{ $isAlreadyShipped ? 'Sudah Dikirim' : 'Kirim Pesanan' }}
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-[#66767B]">
                        Belum ada pesanan yang perlu diprioritaskan untuk pengiriman.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- ── TABEL SIMULASI SPK TOPSIS INDAH (GROUND TRUTH MATEMATIS) ──────── --}}
@if(isset($indahSimulation['orders']) && count($indahSimulation['orders']) > 0)
<section class="bg-white rounded-xl shadow-sm border border-[#83C5BE] overflow-hidden mb-8" aria-label="Simulasi SPK TOPSIS Indah">
    <div class="px-4 sm:px-5 py-3.5 bg-[#EAF6F5] border-b border-[#83C5BE] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="text-base">📊</span>
            <div>
                <h3 class="text-sm font-bold text-[#123B4A]">Simulasi Validasi SPK TOPSIS (Data Analisis Indah — 5 Sampel Pesanan)</h3>
                <p class="text-xs text-[#25343A]">
                    Rujukan matematis acuan pengujian: Pademawu, Pamekasan &rarr; Tujuan Pamekasan (8 km) &amp; Sumenep (55 km)
                </p>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#123B4A] text-white">
            Ground Truth Validasi
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#D9E1E2] text-sm">
            <thead class="bg-[#F7F9F8] text-[#123B4A]">
                <tr>
                    <th class="px-3.5 py-2.5 text-center font-semibold whitespace-nowrap">Ranking</th>
                    <th class="px-3.5 py-2.5 text-left font-semibold whitespace-nowrap">Alternatif &amp; ID</th>
                    <th class="px-3.5 py-2.5 text-left font-semibold">Produk Olahan Laut</th>
                    <th class="px-3.5 py-2.5 text-left font-semibold whitespace-nowrap">Tujuan</th>
                    <th class="px-3.5 py-2.5 text-right font-semibold whitespace-nowrap">C1 Ongkir</th>
                    <th class="px-3.5 py-2.5 text-right font-semibold whitespace-nowrap">C2 Jarak</th>
                    <th class="px-3.5 py-2.5 text-right font-semibold whitespace-nowrap">C3 Bobot</th>
                    <th class="px-3.5 py-2.5 text-center font-semibold whitespace-nowrap">C4 Urgensi</th>
                    <th class="px-3.5 py-2.5 text-right font-semibold whitespace-nowrap">D+</th>
                    <th class="px-3.5 py-2.5 text-right font-semibold whitespace-nowrap">D-</th>
                    <th class="px-3.5 py-2.5 text-left font-semibold whitespace-nowrap">Nilai Preferensi (V<sub>i</sub>)</th>
                    <th class="px-3.5 py-2.5 text-center font-semibold whitespace-nowrap">Prioritas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#D9E1E2] bg-white">
                @foreach($indahSimulation['orders'] as $sim)
                <tr class="hover:bg-[#F7F9F8] transition {{ $sim['rank'] === 1 ? 'bg-[#EAF6F5]/40 font-medium' : '' }}">
                    <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $sim['rank'] === 1 ? 'bg-[#123B4A] text-white' : ($sim['rank'] <= 3 ? 'bg-[#168C83] text-white' : 'bg-[#D9E1E2] text-[#25343A]') }}">
                            Rank {{ $sim['rank'] }}
                        </span>
                    </td>
                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                        <span class="text-xs font-bold text-[#123B4A]">{{ $sim['alt'] }}</span>
                        <span class="text-xs text-[#66767B] font-mono">({{ $sim['order_code'] }})</span>
                    </td>
                    <td class="px-3.5 py-2.5 text-xs text-[#123B4A] font-medium">
                        {{ $sim['product_name'] }}
                    </td>
                    <td class="px-3.5 py-2.5 text-xs text-[#25343A] whitespace-nowrap">
                        {{ $sim['destination'] }}
                    </td>
                    <td class="px-3.5 py-2.5 text-right text-xs font-mono whitespace-nowrap">
                        Rp {{ number_format($sim['c1'], 0, ',', '.') }}
                    </td>
                    <td class="px-3.5 py-2.5 text-right text-xs font-mono whitespace-nowrap">
                        {{ $sim['c2'] }} km
                    </td>
                    <td class="px-3.5 py-2.5 text-right text-xs font-mono whitespace-nowrap">
                        {{ $sim['c3'] }} kg
                    </td>
                    <td class="px-3.5 py-2.5 text-center text-xs whitespace-nowrap">
                        <span class="inline-block px-1.5 py-0.5 rounded text-[11px] font-semibold bg-[#F7F9F8] text-[#123B4A] border border-[#D9E1E2]">
                            Skor {{ $sim['c4'] }} ({{ $sim['c4_label'] }})
                        </span>
                    </td>
                    <td class="px-3.5 py-2.5 text-right text-xs font-mono text-[#66767B] whitespace-nowrap">
                        {{ number_format($sim['d_pos'], 4) }}
                    </td>
                    <td class="px-3.5 py-2.5 text-right text-xs font-mono text-[#66767B] whitespace-nowrap">
                        {{ number_format($sim['d_neg'], 4) }}
                    </td>
                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-[#123B4A]">
                                {{ number_format($sim['vi'], 4) }}
                            </span>
                            <div class="w-16 bg-[#D9E1E2] rounded-full h-1.5 overflow-hidden">
                                <div class="bg-[#168C83] h-1.5 rounded-full" style="width: {{ round($sim['vi'] * 100) }}%"></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $sim['badge_class'] }}">
                            {{ $sim['priority_badge'] }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Keterangan Normalisasi & Nilai Ideal --}}
    <div class="px-4 py-2.5 bg-[#F7F9F8] border-t border-[#D9E1E2] text-[11px] text-[#66767B] flex flex-wrap items-center justify-between gap-3">
        <div>
            <strong>Penyebut Normalisasi (&radic;&Sigma;x&sup2;):</strong>
            C1 = 65.711,49 &bull; C2 = 79,01 &bull; C3 = 19,98 &bull; C4 = 8,43
        </div>
        <div>
            <strong>Solusi Ideal Positif (A+):</strong> [0,0365; 0,0253; 0,1877; 0,1780] &bull;
            <strong>Ideal Negatif (A-):</strong> [0,1370; 0,1740; 0,0250; 0,0356]
        </div>
    </div>
</section>
@endif

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    document.querySelectorAll('.btn-dispatch-order').forEach(btn => {
        btn.addEventListener('click', function () {
            if (this.disabled) return;
            const orderCode = this.dataset.orderCode;
            const originalText = this.textContent.trim();

            this.disabled = true;
            this.textContent = 'Memproses...';

            fetch('/owner/orders/' + encodeURIComponent(orderCode) + '/status', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ status: 'shipped' })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    this.disabled = false;
                    this.textContent = originalText;
                    showToast(data.error.message || 'Gagal memperbarui status.', 'error');
                    return;
                }

                this.textContent = 'Sudah Dikirim';
                this.classList.remove('bg-[#168C83]', 'hover:bg-[#123B4A]', 'text-white');
                this.classList.add('bg-[#D9E1E2]', 'text-[#66767B]', 'cursor-not-allowed');
                showToast('✓ ' + (data.message || 'Pesanan #' + orderCode + ' siap dikirim!'), 'success');
            })
            .catch(() => {
                this.disabled = false;
                this.textContent = originalText;
                showToast('Terjadi kesalahan jaringan saat mengirim pesanan.', 'error');
            });
        });
    });

    function showToast(message, type) {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = 'ss-toast ss-toast--' + (type || 'success');
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3500);
    }
});
</script>
@endpush
