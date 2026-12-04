@extends('layouts.owner')

@section('title', 'Manajemen Pesanan')
@section('header-title', 'Kelola Pesanan Masuk')

@section('content')

{{-- ── FILTER TABS & INFO ──────────────────────────────────────────── --}}
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--sp-4);flex-wrap:wrap;gap:var(--sp-3);">
    <div>
        <h2 class="ss-h3" style="margin-bottom:2px;">Daftar Transaksi Pesanan Toko</h2>
        <p class="ss-caption">Pantau dan ubah status pesanan masuk dari pembeli secara langsung.</p>
    </div>

    {{-- Filter Tab Status --}}
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="{{ route('owner.orders') }}" 
           class="ss-chip {{ !request('status') || request('status') === 'all' ? 'active' : '' }}" style="padding:5px 12px;font-size:11px;">
            Semua ({{ count($allOrders) }})
        </a>
        <a href="{{ route('owner.orders', ['status' => 'pending']) }}" 
           class="ss-chip {{ request('status') === 'pending' ? 'active' : '' }}" style="padding:5px 12px;font-size:11px;">
            Menunggu ({{ $counts['pending'] ?? 0 }})
        </a>
        <a href="{{ route('owner.orders', ['status' => 'processing']) }}" 
           class="ss-chip {{ request('status') === 'processing' ? 'active' : '' }}" style="padding:5px 12px;font-size:11px;">
            Diproses ({{ $counts['processing'] ?? 0 }})
        </a>
        <a href="{{ route('owner.orders', ['status' => 'shipped']) }}" 
           class="ss-chip {{ request('status') === 'shipped' ? 'active' : '' }}" style="padding:5px 12px;font-size:11px;">
            Dikirim ({{ $counts['shipped'] ?? 0 }})
        </a>
        <a href="{{ route('owner.orders', ['status' => 'completed']) }}" 
           class="ss-chip {{ request('status') === 'completed' ? 'active' : '' }}" style="padding:5px 12px;font-size:11px;">
            Selesai ({{ $counts['completed'] ?? 0 }})
        </a>
        <a href="{{ route('owner.orders.spk_priority') }}" 
           class="ss-btn ss-btn--primary ss-btn--sm" style="padding:5px 12px;font-size:11px;">
            🎯 Prioritas SPK TOPSIS
        </a>
    </div>
</div>

{{-- ── TABEL PESANAN ───────────────────────────────────────────────── --}}
<section class="ss-surface-card" style="margin-bottom:var(--sp-6);">
    <div class="ss-table-wrapper">
        <table class="ss-table">
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pembeli & Kontak</th>
                    <th>Produk Pesanan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th style="text-align:right;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                <tr id="rowOrder-{{ $o['order_code'] }}">
                    {{-- ID Pesanan --}}
                    <td>
                        <strong style="color:var(--color-ocean-navy);font-family:monospace;font-size:14px;">
                            #{{ $o['order_code'] }}
                        </strong>
                        <div class="ss-caption">{{ $o['date'] }}</div>
                        <div class="ss-caption" style="color:var(--color-sea-teal);font-weight:600;">{{ $o['store_name'] ?? 'UMKM SeaSupply' }}</div>
                    </td>

                    {{-- Pembeli --}}
                    <td>
                        <div style="font-weight:600;">{{ $o['buyer_name'] }}</div>
                        <div class="ss-caption">{{ $o['buyer_phone'] }}</div>
                    </td>

                    {{-- Produk & Kuantitas --}}
                    <td>
                        <div style="font-size:var(--fs-body);font-weight:500;">{{ $o['item_name'] }}</div>
                        <div class="ss-caption">{{ $o['quantity'] }} {{ $o['unit'] }}</div>
                    </td>

                    {{-- Total --}}
                    <td>
                        <strong style="color:var(--color-ocean-navy);">
                            Rp {{ number_format($o['total_amount'], 0, ',', '.') }}
                        </strong>
                    </td>

                    {{-- Status Badge --}}
                    <td id="statusCell-{{ $o['order_code'] }}">
                        @if($o['status'] === 'pending')
                            <span class="ss-badge ss-badge--pending">Menunggu</span>
                        @elseif($o['status'] === 'processing')
                            <span class="ss-badge ss-badge--processing">Diproses</span>
                        @elseif($o['status'] === 'shipped')
                            <span class="ss-badge ss-badge--shipped">Dikirim</span>
                        @elseif($o['status'] === 'completed')
                            <span class="ss-badge ss-badge--completed">Selesai</span>
                        @elseif($o['status'] === 'cancelled')
                            <span class="ss-badge ss-badge--cancelled">Dibatalkan</span>
                        @endif
                        <div style="margin-top:4px;">
                            @if(($o['transaction_type'] ?? 'online') === 'offline_cash')
                                <span class="ss-caption" style="color:var(--color-success);font-weight:600;">✓ Tunai Lunas</span>
                            @elseif(!empty($o['payment_proof']))
                                <span class="ss-caption" style="color:var(--color-sea-teal);font-weight:600;">✓ Bukti Terunggah</span>
                            @else
                                <span class="ss-caption" style="color:var(--color-danger);font-weight:600;">⏳ Belum Bayar</span>
                            @endif
                        </div>
                    </td>

                    {{-- Tindakan --}}
                    <td style="text-align:right;white-space:nowrap;">
                        @if(!empty($o['payment_proof']))
                        <button type="button"
                                class="ss-btn ss-btn--primary ss-btn--sm btn-verify-proof"
                                style="margin-right:4px;"
                                data-order="{{ json_encode($o) }}"
                                title="Lihat & Verifikasi Bukti Pembayaran">
                            🖼️ Bukti
                        </button>
                        @endif
                        <a href="{{ route('owner.orders.receipt', $o['order_code']) }}"
                           target="_blank"
                           class="ss-btn ss-btn--outline ss-btn--sm"
                           style="margin-right:4px;"
                           title="Cetak Nota / Surat Jalan">
                            🖨️ Nota
                        </a>
                        <button class="ss-btn ss-btn--outline ss-btn--sm btn-manage-order"
                                data-order="{{ json_encode($o) }}">
                            Ubah Status
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:var(--sp-7);color:var(--color-muted);">
                        Tidak ada pesanan pada filter ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- ── MODAL UBAH STATUS PESANAN ───────────────────────────────────── --}}
<div class="ss-modal-overlay" id="modalManageOrder" role="dialog" aria-modal="true">
    <div class="ss-modal" style="max-width:440px;">
        <h2 class="ss-modal__title">Kelola Status Pesanan</h2>
        
        <div id="manageOrderContent" style="background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-sm);padding:var(--sp-3);margin:var(--sp-3) 0;">
            {{-- Dynamic via JS --}}
        </div>

        <div id="manageOrderPaymentWarn" style="display:none;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:var(--radius-xs);padding:8px 10px;font-size:12px;margin-bottom:var(--sp-3);"></div>

        <div class="ss-input-group" style="margin-bottom:var(--sp-4);">
            <label class="ss-label" for="selectManageStatus">Pilih Status Baru</label>
            <select class="ss-select" id="selectManageStatus">
                <option value="pending">Menunggu</option>
                <option value="processing">Diproses</option>
                <option value="shipped">Dikirim</option>
                <option value="completed">Selesai</option>
                <option value="cancelled">Dibatalkan</option>
            </select>
        </div>

        <div class="ss-modal__actions">
            <button type="button" class="ss-btn ss-btn--outline" id="btnCancelManage">Tutup</button>
            <button type="button" class="ss-btn ss-btn--primary" id="btnSaveManageStatus">Simpan Status</button>
        </div>
    </div>
</div>

{{-- ── MODAL VERIFIKASI BUKTI PEMBAYARAN ──────────────────────────── --}}
<div class="ss-modal-overlay" id="modalVerifyProof" role="dialog" aria-modal="true">
    <div class="ss-modal" style="max-width:460px;max-height:90vh;overflow-y:auto;">
        <h2 class="ss-modal__title" id="verifyProofTitle">Verifikasi Pembayaran</h2>
        <p class="ss-caption" id="verifyProofMeta" style="margin-bottom:var(--sp-3);"></p>
        <div style="background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-sm);padding:8px;text-align:center;margin-bottom:var(--sp-4);">
            <img id="verifyProofImg" src="" alt="Bukti transfer pembeli" style="max-width:100%;max-height:300px;margin:0 auto;border-radius:var(--radius-xs);">
        </div>
        <div class="ss-modal__actions" style="flex-wrap:wrap;gap:8px;">
            <button type="button" class="ss-btn ss-btn--outline" id="btnCloseVerifyProof">Tutup</button>
            <button type="button" class="ss-btn ss-btn--danger-soft" id="btnRejectProof">Tolak Bukti</button>
            <button type="button" class="ss-btn ss-btn--primary" id="btnApproveProof">Setujui &amp; Proses</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const modal     = document.getElementById('modalManageOrder');
    const btnCancel = document.getElementById('btnCancelManage');
    const btnSave   = document.getElementById('btnSaveManageStatus');
    const content   = document.getElementById('manageOrderContent');
    const select    = document.getElementById('selectManageStatus');
    let activeCode  = '';

    const modalVerify     = document.getElementById('modalVerifyProof');
    const btnCloseVerify  = document.getElementById('btnCloseVerifyProof');
    const btnApproveProof = document.getElementById('btnApproveProof');
    const btnRejectProof  = document.getElementById('btnRejectProof');
    let verifyCode        = '';

    document.querySelectorAll('.btn-verify-proof').forEach(btn => {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.order);
            verifyCode = data.order_code;
            document.getElementById('verifyProofTitle').textContent = 'Bukti Transfer #' + data.order_code;
            document.getElementById('verifyProofMeta').innerHTML =
                `<strong>Pembeli:</strong> ${data.buyer_name} &bull; <strong>Toko:</strong> ${data.store_name || '-'}<br><strong>Total:</strong> Rp ${parseInt(data.total_amount, 10).toLocaleString('id-ID')}`;
            document.getElementById('verifyProofImg').src = data.payment_proof;
            modalVerify.classList.add('open');
        });
    });

    btnCloseVerify.addEventListener('click', () => modalVerify.classList.remove('open'));
    modalVerify.addEventListener('click', (e) => { if (e.target === modalVerify) modalVerify.classList.remove('open'); });

    function submitPaymentAction(action) {
        btnApproveProof.disabled = true;
        btnRejectProof.disabled = true;
        fetch('/owner/orders/' + verifyCode + '/verify-payment', {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ action })
        })
        .then(res => res.json())
        .then(data => {
            btnApproveProof.disabled = false;
            btnRejectProof.disabled = false;
            modalVerify.classList.remove('open');
            showToast('✓ ' + (data.message || 'Status pembayaran diperbarui.'), 'success');
            setTimeout(() => window.location.reload(), 900);
        });
    }

    btnApproveProof.addEventListener('click', () => submitPaymentAction('approve'));
    btnRejectProof.addEventListener('click', () => submitPaymentAction('reject'));

    const payWarn   = document.getElementById('manageOrderPaymentWarn');

    document.querySelectorAll('.btn-manage-order').forEach(btn => {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.order);
            activeCode = data.order_code;
            const hasPaid = (data.transaction_type === 'offline_cash') || Boolean(data.payment_proof);

            content.innerHTML = `
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span class="ss-caption">Kode Pesanan</span>
                    <strong style="color:var(--color-ocean-navy);">#${data.order_code}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span class="ss-caption">Pembeli</span>
                    <span style="font-weight:500;">${data.buyer_name} (${data.buyer_phone})</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span class="ss-caption">Produk</span>
                    <span>${data.item_name} &bull; ${data.quantity} ${data.unit}</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding-top:6px;border-top:1px solid var(--color-border);">
                    <span style="font-weight:600;">Total</span>
                    <strong style="color:var(--color-ocean-navy);">Rp ${parseInt(data.total_amount).toLocaleString('id-ID')}</strong>
                </div>
            `;

            const optProc = select.querySelector('option[value="processing"]');
            const optShip = select.querySelector('option[value="shipped"]');
            const optComp = select.querySelector('option[value="completed"]');

            optProc.disabled = !hasPaid;
            optShip.disabled = !hasPaid || data.status === 'pending';
            optComp.disabled = !hasPaid || data.status === 'pending';

            if (!hasPaid) {
                payWarn.textContent = '⚠️ Pembayaran belum selesai (pembeli belum mengunggah bukti transfer). Pesanan tidak dapat diproses atau dikirim.';
                payWarn.style.display = 'block';
            } else if (data.status === 'pending') {
                payWarn.textContent = 'ℹ️ Bukti transfer sudah ada. Ubah ke Diproses atau verifikasi lewat tombol Bukti terlebih dahulu sebelum dikirim.';
                payWarn.style.display = 'block';
            } else {
                payWarn.style.display = 'none';
            }

            select.value = data.status;
            modal.classList.add('open');
        });
    });

    btnCancel.addEventListener('click', () => modal.classList.remove('open'));

    btnSave.addEventListener('click', function () {
        const newStatus = select.value;
        btnSave.disabled = true;

        fetch('/owner/orders/' + activeCode + '/status', {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ status: newStatus })
        })
        .then(res => res.json().then(body => ({ ok: res.ok, body })))
        .then(({ ok, body }) => {
            btnSave.disabled = false;
            if (!ok) {
                const msg = body.error?.message || body.message || 'Gagal memperbarui status pesanan.';
                showToast('⚠️ ' + msg, 'danger');
                return;
            }
            modal.classList.remove('open');
            showToast('✓ ' + body.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        });
    });

    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'ss-toast ss-toast--' + (type || 'success');
        toast.textContent = message;
        document.getElementById('toastContainer').appendChild(toast);
        setTimeout(() => toast.remove(), 3500);
    }
});
</script>
@endpush
