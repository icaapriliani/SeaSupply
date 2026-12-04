@extends('layouts.buyer')

@section('title', 'Produk Favorit')

@section('content')
<div class="ss-page">

    <section style="margin-bottom: var(--sp-5);">
        <div class="ss-section-header">
            <div>
                <h1 class="ss-h2" style="margin-bottom:4px;">❤️ Produk Favorit Saya</h1>
                <p class="ss-caption" id="favCountSubtitle">{{ count($products) }} produk tersimpan di daftar favorit Anda.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="ss-btn ss-btn--outline ss-btn--sm">
                Jelajahi Katalog
            </a>
        </div>
    </section>

    <div class="ss-empty" id="favoritesEmptyState" style="{{ count($products) > 0 ? 'display:none;' : '' }}" role="status">
        <div class="ss-empty__icon">🤍</div>
        <div class="ss-empty__title">Belum ada produk favorit</div>
        <p class="ss-empty__text">
            Tekan ikon hati pada produk olahan laut yang Anda suka agar mudah ditemukan kembali.
        </p>
        <a href="{{ route('catalog.index') }}" class="ss-btn ss-btn--primary" style="margin-top:8px;">
            Cari Produk Olahan Laut
        </a>
    </div>

    @if(count($products) > 0)
    <div class="ss-product-grid" id="favoritesGrid" role="list">
        @foreach($products as $product)
        <article class="ss-card ss-card--animated" data-fav-card="{{ $product['id'] }}" role="listitem">

            <div class="ss-card__image" style="position:relative;">
                <div class="ss-card__image-placeholder"
                     style="background:{{ $product['gradient'] }};height:100%;position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                    <span style="font-size:52px;filter:drop-shadow(0 2px 6px rgba(0,0,0,.12));">{{ $product['emoji'] }}</span>
                </div>
                <button type="button"
                        class="ss-fav-btn btn-toggle-favorite is-favorited"
                        data-product-id="{{ $product['id'] }}"
                        data-fav-url="{{ route('favorites.toggle', $product['id']) }}"
                        aria-label="Hapus {{ $product['name'] }} dari favorit"
                        aria-pressed="true"
                        title="Hapus dari Favorit">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </button>
                @if(! $product['is_available'])
                <div style="position:absolute;inset:0;background:rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;z-index:1;">
                    <span class="ss-badge ss-badge--out-of-stock">Stok Habis</span>
                </div>
                @endif
            </div>

            <div class="ss-card__body">
                <div class="ss-card__category">{{ $product['category'] }}</div>
                <h3 class="ss-card__name">{{ $product['name'] }}</h3>
                <div class="ss-card__store">
                    <svg class="ss-card__store-icon" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    </svg>
                    {{ $product['store_name'] }} &bull; {{ $product['store_location'] }}
                </div>
                <div class="ss-card__meta">
                    <div class="ss-card__price">
                        Rp {{ number_format($product['price'], 0, ',', '.') }}
                        <span class="ss-card__price-unit">/ {{ $product['unit'] }}</span>
                    </div>
                    <div class="ss-card__stock {{ $product['stock'] === 0 ? 'out' : ($product['stock'] <= 10 ? 'low' : '') }}">
                        @if($product['stock'] === 0)
                            Habis
                        @elseif($product['stock'] <= 10)
                            Sisa {{ $product['stock'] }}
                        @else
                            Stok {{ $product['stock'] }}
                        @endif
                    </div>
                </div>
            </div>

            <div class="ss-card__footer" style="display:flex;gap:6px;">
                @if($product['is_available'])
                <a href="{{ route('catalog.show', $product['id']) }}"
                   class="ss-btn ss-btn--primary ss-btn--sm"
                   style="flex:1;">
                    Detail
                </a>
                <button type="button"
                        class="ss-btn ss-btn--outline ss-btn--sm btn-add-to-cart"
                        data-product="{{ json_encode($product) }}"
                        aria-label="Tambah {{ $product['name'] }} ke keranjang"
                        title="Tambah ke Keranjang">
                    + 🛒
                </button>
                @else
                <button class="ss-btn ss-btn--disabled ss-btn--full" disabled aria-disabled="true">
                    Stok Habis
                </button>
                @endif
            </div>

        </article>
        @endforeach
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!window.SeaSupplyCart) return;
            const prod = JSON.parse(this.dataset.product);
            window.SeaSupplyCart.addItem(prod, 1);

            const toast = document.createElement('div');
            toast.className = 'ss-toast ss-toast--success';
            toast.textContent = `✓ "${prod.name}" ditambahkan ke keranjang.`;
            document.getElementById('toastContainer')?.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        });
    });

    window.addEventListener('seasupply:favorite-updated', function (e) {
        const { productId, favorited, count } = e.detail;
        const subtitle = document.getElementById('favCountSubtitle');
        if (subtitle) {
            subtitle.textContent = `${count} produk tersimpan di daftar favorit Anda.`;
        }
        if (!favorited) {
            const card = document.querySelector(`[data-fav-card="${productId}"]`);
            card?.remove();
            const remaining = document.querySelectorAll('#favoritesGrid [data-fav-card]').length;
            if (remaining === 0) {
                document.getElementById('favoritesGrid')?.remove();
                const empty = document.getElementById('favoritesEmptyState');
                if (empty) empty.style.display = 'flex';
            }
        }
    });
});
</script>
@endpush
