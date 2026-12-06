<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota &amp; Surat Jalan #{{ $order->order_code }} — SeaSupply</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            body {
                background: #FFFFFF !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .receipt-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-[#F7F9F8] text-[#25343A] min-h-screen py-6 px-4">

    {{-- ── ACTION BAR (TIDAK IKUT TERCETAK) ─────────────────────────── --}}
    <div class="no-print max-w-3xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('owner.orders') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#D9E1E2] text-sm font-medium text-[#123B4A] hover:bg-[#EAF6F5] transition">
            ← Kembali
        </a>
        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-[#168C83] hover:bg-[#123B4A] text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                🖨️ Cetak Nota / Resi (Ctrl+P)
            </button>
        </div>
    </div>

    {{-- ── LEMBAR NOTA / SURAT JALAN PENGIRIMAN ─────────────────────── --}}
    <main class="receipt-sheet max-w-3xl mx-auto bg-white rounded-xl shadow-sm border border-[#D9E1E2] overflow-hidden">

        {{-- Header Brand --}}
        <header class="bg-[#123B4A] text-white px-6 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-lg bg-[#168C83] flex items-center justify-center text-2xl shrink-0">
                    🌊
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">SeaSupply</h1>
                    <p class="text-xs text-[#83C5BE]">Marketplace UMKM Olahan Laut &bull; Pademawu, Pamekasan, Madura</p>
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-xs uppercase tracking-wider text-[#83C5BE] font-semibold">Nota &amp; Surat Jalan Pengiriman</div>
                <div class="text-lg font-mono font-bold mt-0.5">#{{ $order->order_code }}</div>
                <div class="text-xs text-white/80 mt-0.5">{{ ($order->created_at?->timezone('Asia/Jakarta') ?? now('Asia/Jakarta'))->format('d M Y, H:i') }} WIB</div>
            </div>
        </header>

        <div class="p-6 space-y-6">

            {{-- Informasi Pengirim & Penerima --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-lg bg-[#F7F9F8] border border-[#D9E1E2] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-[#168C83] mb-1.5">Pengirim (UMKM Asal)</div>
                    <div class="font-bold text-[#123B4A]">{{ $store->name ?? 'Sentra UMKM SeaSupply' }}</div>
                    <div class="text-xs text-[#66767B] mt-1">
                        Kec. Pademawu, Kab. Pamekasan, Madura<br>
                        Jawa Timur 69323
                    </div>
                </div>

                <div class="rounded-lg bg-[#F7F9F8] border border-[#D9E1E2] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-[#168C83] mb-1.5">Penerima / Tujuan Pengiriman</div>
                    <div class="font-bold text-[#123B4A]">
                        {{ $order->recipient_name ?? ($order->buyer?->name ?? 'Pembeli SeaSupply') }}
                    </div>
                    <div class="text-xs text-[#25343A] mt-1">
                        Telp: {{ $order->recipient_phone ?? ($order->buyer?->phone ?? '-') }}<br>
                        Alamat: {{ $order->delivery_address ?? 'Pamekasan / Sumenep, Madura' }}
                    </div>
                </div>
            </section>

            {{-- Info Ringkas Pengiriman --}}
            <section class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="border border-[#D9E1E2] rounded-lg p-3">
                    <span class="text-[#66767B] block">Status Pesanan</span>
                    <strong class="text-[#123B4A] uppercase mt-0.5 block">{{ $order->status }}</strong>
                </div>
                <div class="border border-[#D9E1E2] rounded-lg p-3">
                    <span class="text-[#66767B] block">Estimasi Jarak</span>
                    <strong class="text-[#123B4A] mt-0.5 block">{{ number_format($distanceKm ?? 8.5, 1, ',', '.') }} km</strong>
                </div>
                <div class="border border-[#D9E1E2] rounded-lg p-3">
                    <span class="text-[#66767B] block">Total Berat</span>
                    <strong class="text-[#123B4A] mt-0.5 block">{{ number_format($totalWeight ?? 1, 2, ',', '.') }} kg</strong>
                </div>
                <div class="border border-[#D9E1E2] rounded-lg p-3">
                    <span class="text-[#66767B] block">Metode Pengiriman</span>
                    <strong class="text-[#168C83] mt-0.5 block">Kurir Lokal Madura</strong>
                </div>
            </section>

            {{-- Tabel Rincian Produk --}}
            <section>
                <h2 class="text-sm font-semibold text-[#123B4A] mb-2">Rincian Item Pesanan</h2>
                <div class="overflow-x-auto border border-[#D9E1E2] rounded-lg">
                    <table class="min-w-full divide-y divide-[#D9E1E2] text-sm">
                        <thead class="bg-[#EAF6F5] text-[#123B4A]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">No</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Nama Produk Olahan Laut</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Jumlah</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Harga Satuan</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D9E1E2] bg-white">
                            @forelse($order->items as $idx => $item)
                            <tr>
                                <td class="px-4 py-2.5 text-[#66767B]">{{ $idx + 1 }}</td>
                                <td class="px-4 py-2.5 font-medium text-[#25343A]">{{ $item->product_name_snapshot }}</td>
                                <td class="px-4 py-2.5 text-center">{{ $item->quantity }} {{ $item->unit_snapshot }}</td>
                                <td class="px-4 py-2.5 text-right">Rp {{ number_format($item->unit_price_snapshot, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-[#123B4A]">Rp {{ number_format($item->line_total, 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-center text-[#66767B]">Tidak ada rincian item.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-[#F7F9F8] border-t-2 border-[#123B4A]">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-right font-bold text-[#123B4A]">TOTAL PEMBAYARAN</td>
                                <td class="px-4 py-3 text-right text-base font-bold text-[#168C83]">
                                    Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            @if(!empty($order->buyer_note))
            <section class="rounded-lg bg-[#FDF6E3] border border-[#D49A24]/30 px-4 py-3 text-xs text-[#25343A]">
                <strong class="text-[#123B4A]">Catatan Pembeli:</strong> {{ $order->buyer_note }}
            </section>
            @endif

            {{-- Kolom Tanda Tangan Kurir & Penerima --}}
            <section class="grid grid-cols-3 gap-4 pt-4 border-t border-dashed border-[#D9E1E2] text-center text-xs text-[#66767B]">
                <div>
                    <div class="font-semibold text-[#123B4A] mb-12">Admin / Pengirim</div>
                    <div class="border-t border-[#D9E1E2] pt-1 mx-4">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</div>
                </div>
                <div>
                    <div class="font-semibold text-[#123B4A] mb-12">Kurir Pengantar</div>
                    <div class="border-t border-[#D9E1E2] pt-1 mx-4">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</div>
                </div>
                <div>
                    <div class="font-semibold text-[#123B4A] mb-12">Penerima / Pembeli</div>
                    <div class="border-t border-[#D9E1E2] pt-1 mx-4">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</div>
                </div>
            </section>

            <footer class="text-center text-[11px] text-[#66767B] pt-2">
                Terima kasih telah berbelanja olahan laut segar UMKM Madura melalui <strong>SeaSupply</strong>.
            </footer>
        </div>
    </main>

</body>
</html>
