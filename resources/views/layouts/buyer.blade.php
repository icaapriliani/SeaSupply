<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SeaSupply') — Marketplace UMKM Olahan Laut</title>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body>

{{-- ── NAVIGATION — Buyer Topbar ───────────────────────────── --}}
<nav class="ss-nav" role="navigation" aria-label="Navigasi utama">
    <div class="ss-nav__inner">

        {{-- Brand --}}
        <a href="{{ route('home') }}" class="ss-nav__brand" aria-label="SeaSupply - Halaman Utama">
            <div class="ss-nav__brand-icon" aria-hidden="true">🌊</div>
            SeaSupply
        </a>

        {{-- Search --}}
        <form class="ss-nav__search" action="{{ route('catalog.index') }}" method="GET" role="search">
            <span class="ss-nav__search-icon" aria-hidden="true">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
            </span>
            @if(request('category_id'))
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            @endif
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari rajungan, ikan kering..."
                aria-label="Cari produk olahan laut"
                autocomplete="off"
            >
        </form>

        {{-- Nav Links --}}
        <ul class="ss-nav__links" role="list">
            <li>
                <a href="{{ route('home') }}"
                   class="ss-nav__link {{ request()->routeIs('home') ? 'active' : '' }}"
                   aria-label="Beranda">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </span>
                    <span>Beranda</span>
                </a>
            </li>
            <li>
                <a href="{{ route('catalog.index') }}"
                   class="ss-nav__link {{ request()->routeIs('catalog.index') || request()->routeIs('catalog.show') ? 'active' : '' }}"
                   aria-label="Produk">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>
                        </svg>
                    </span>
                    <span>Produk</span>
                </a>
            </li>
            <li>
                <a href="{{ route('cart.index') }}"
                   class="ss-nav__link ss-nav__cart-link {{ request()->routeIs('cart.*') ? 'active' : '' }}"
                   aria-label="Keranjang Belanja">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                        </svg>
                    </span>
                    <span>Keranjang</span>
                    <span class="ss-cart-badge" id="navCartBadge" style="display:none;">0</span>
                </a>
            </li>
            <li>
                <a href="{{ route('catalog.orders') }}" 
                   class="ss-nav__link {{ request()->routeIs('catalog.orders*') ? 'active' : '' }}" 
                   aria-label="Pesanan saya">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                        </svg>
                    </span>
                    <span>Pesanan</span>
                </a>
            </li>
            @auth
            <li>
                <a href="{{ route('profile.edit') }}" 
                   class="ss-nav__link {{ request()->routeIs('profile.*') ? 'active' : '' }}" 
                   aria-label="Profil saya">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                    <span>Profil</span>
                </a>
            </li>
            @endauth
            <li>
                <a href="{{ route('catalog.favorites') }}"
                   class="ss-nav__link ss-nav__fav-link {{ request()->routeIs('catalog.favorites*') ? 'active' : '' }}"
                   aria-label="Favorit">
                    <span class="ss-nav__link-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                    </span>
                    <span>Favorit</span>
                    <span class="ss-cart-badge" id="navFavBadge" style="{{ ($navFavoriteCount ?? 0) > 0 ? '' : 'display:none;' }}">{{ ($navFavoriteCount ?? 0) > 99 ? '99+' : ($navFavoriteCount ?? 0) }}</span>
                </a>
            </li>
        </ul>

        {{-- User Auth / Login Section --}}
        <div class="ss-nav__auth" style="display:flex;align-items:center;gap:8px;border-left:1px solid var(--color-border);padding-left:12px;">
            <a href="{{ route('cart.index') }}"
               class="ss-btn ss-btn--outline ss-btn--sm ss-nav__cart-link ss-mobile-top-cart"
               id="mobileTopCartBtn"
               style="padding:6px 10px;position:relative;"
               aria-label="Buka keranjang">
                🛒 <span class="ss-cart-badge" id="topBarCartBadge" style="display:none;top:-6px;right:-6px;">0</span>
            </a>
            @auth
                <div style="display:flex;align-items:center;gap:8px;">
                    <a href="{{ route('profile.edit') }}" style="text-align:right;text-decoration:none;" title="Buka profil akun">
                        <div style="font-size:12px;font-weight:600;color:var(--color-ink);line-height:1.2;">{{ Auth::user()->name }}</div>
                        <div style="font-size:10px;color:var(--color-sea-teal);font-weight:500;">
                            @php
                                $role = Auth::user()->memberships->first()?->role;
                            @endphp
                            {{ $role === 'owner' ? '👑 Owner' : ($role === 'employee' ? '💼 Pegawai' : '🛒 Pembeli') }}
                        </div>
                    </a>
                    <a href="{{ route('profile.edit') }}" class="ss-btn ss-btn--outline ss-btn--sm ss-nav__profile-btn" style="font-size:11px;padding:4px 8px;" title="Profil Saya">
                        Profil
                    </a>
                    <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="ss-btn ss-btn--outline ss-btn--sm" style="font-size:11px;padding:4px 8px;" title="Keluar">
                            Keluar
                        </button>
                    </form>
                </div>
            @else
                <a href="{{ route('login') }}" class="ss-btn ss-btn--primary ss-btn--sm" style="font-size:12px;padding:6px 12px;">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="ss-btn ss-btn--outline ss-btn--sm ss-nav__profile-btn" style="font-size:12px;padding:6px 12px;">
                    Daftar
                </a>
            @endauth
        </div>

    </div>
</nav>

{{-- ── MOBILE BOTTOM NAVIGATION (Khusus Layar Smartphone Android/iOS) ── --}}
<nav class="ss-mobile-nav" aria-label="Navigasi bawah mobile">
    <a href="{{ route('home') }}" class="ss-mobile-nav__item {{ request()->routeIs('home') || (request()->routeIs('catalog.index') && !request()->routeIs('catalog.orders*')) ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
        <span>Beranda</span>
    </a>
    <a href="{{ route('cart.index') }}" class="ss-mobile-nav__item {{ request()->routeIs('cart.*') ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        <span>Keranjang</span>
        <span class="ss-cart-badge ss-cart-badge--mobile" id="mobileCartBadge" style="display:none;">0</span>
    </a>
    <a href="{{ route('catalog.orders') }}" class="ss-mobile-nav__item {{ request()->routeIs('catalog.orders*') ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
        <span>Pesanan</span>
    </a>
    <a href="{{ route('catalog.favorites') }}" class="ss-mobile-nav__item {{ request()->routeIs('catalog.favorites*') ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
        </svg>
        <span>Favorit</span>
        <span class="ss-cart-badge ss-cart-badge--mobile" id="mobileFavBadge" style="{{ ($navFavoriteCount ?? 0) > 0 ? '' : 'display:none;' }}">{{ ($navFavoriteCount ?? 0) > 99 ? '99+' : ($navFavoriteCount ?? 0) }}</span>
    </a>
    @auth
    <a href="{{ route('profile.edit') }}" class="ss-mobile-nav__item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
        </svg>
        <span>Profil</span>
    </a>
    @else
    <a href="{{ route('login') }}" class="ss-mobile-nav__item {{ request()->routeIs('login*') ? 'active' : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
        </svg>
        <span>Masuk</span>
    </a>
    @endauth
</nav>

{{-- ── MAIN CONTENT ─────────────────────────────────────────── --}}
<main id="main-content" role="main">
    @yield('content')
</main>

{{-- ── FOOTER ───────────────────────────────────────────────── --}}
<footer class="ss-footer" role="contentinfo">
    <div class="ss-footer__inner">
        <div class="ss-footer__brand">🌊 SeaSupply</div>
        <div class="ss-footer__copy">© {{ date('Y') }} SeaSupply — Marketplace UMKM Olahan Laut Indonesia</div>
    </div>
</footer>

{{-- ── TOAST CONTAINER ─────────────────────────────────────── --}}
<div class="ss-toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    const STORAGE_KEY = 'seasupply_cart_v1';

    function readCart() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeCart(items) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
        syncBadges();
        window.dispatchEvent(new CustomEvent('seasupply:cart-updated', { detail: { items } }));
    }

    function getTotalCount() {
        return readCart().reduce((sum, item) => sum + (parseInt(item.quantity, 10) || 0), 0);
    }

    function syncBadges() {
        const count = getTotalCount();
        ['navCartBadge', 'mobileCartBadge', 'topBarCartBadge'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            if (count > 0) {
                el.textContent = count > 99 ? '99+' : String(count);
                el.style.display = 'inline-flex';
            } else {
                el.style.display = 'none';
            }
        });
    }

    window.SeaSupplyCart = {
        getItems: readCart,
        saveItems: writeCart,
        getTotalCount: getTotalCount,
        syncBadges: syncBadges,
        addItem: function (product, qty = 1) {
            const items = readCart();
            const addQty = Math.max(1, parseInt(qty, 10) || 1);
            const maxStock = parseInt(product.stock, 10) || 99;
            const idx = items.findIndex(i => Number(i.id) === Number(product.id));

            if (idx >= 0) {
                items[idx].quantity = Math.min(maxStock, (parseInt(items[idx].quantity, 10) || 0) + addQty);
                items[idx].stock = maxStock;
                items[idx].price = parseInt(product.price, 10);
            } else {
                items.push({
                    id: Number(product.id),
                    name: product.name,
                    category: product.category || 'Olahan Laut',
                    store_name: product.store_name || 'UMKM Olahan Laut',
                    price: parseInt(product.price, 10),
                    unit: product.unit || 'kg',
                    stock: maxStock,
                    emoji: product.emoji || '🐟',
                    gradient: product.gradient || 'linear-gradient(135deg,#D4E8F0,#A8D1E0)',
                    quantity: Math.min(maxStock, addQty)
                });
            }

            writeCart(items);
            return items;
        },
        updateQty: function (productId, delta) {
            const items = readCart();
            const idx = items.findIndex(i => Number(i.id) === Number(productId));
            if (idx < 0) return items;

            const maxStock = parseInt(items[idx].stock, 10) || 99;
            const nextQty = (parseInt(items[idx].quantity, 10) || 1) + delta;
            if (nextQty <= 0) {
                items.splice(idx, 1);
            } else {
                items[idx].quantity = Math.min(maxStock, nextQty);
            }
            writeCart(items);
            return items;
        },
        removeItem: function (productId) {
            const items = readCart().filter(i => Number(i.id) !== Number(productId));
            writeCart(items);
            return items;
        },
        clear: function () {
            writeCart([]);
        }
    };

    document.addEventListener('DOMContentLoaded', syncBadges);

    // ── FAVORIT PRODUK (AJAX DATABASE TOGGLE) ───────────────────────
    function syncFavBadges(count) {
        ['navFavBadge', 'mobileFavBadge'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            if (count > 0) {
                el.textContent = count > 99 ? '99+' : String(count);
                el.style.display = 'inline-flex';
            } else {
                el.style.display = 'none';
            }
        });
    }

    function showFavToast(message, isFavorited) {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = 'ss-toast ' + (isFavorited ? 'ss-toast--success' : '');
        toast.textContent = (isFavorited ? '❤️ ' : '🤍 ') + message;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('.btn-toggle-favorite');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        if (btn.disabled) return;
        btn.disabled = true;

        const url = btn.dataset.favUrl;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (res.status === 401) {
                window.location.href = '{{ route("login") }}';
                return;
            }

            const data = await res.json();
            if (res.ok && data.status === 'ok') {
                const productId = btn.dataset.productId;
                document.querySelectorAll(`.btn-toggle-favorite[data-product-id="${productId}"]`).forEach(el => {
                    el.classList.toggle('is-favorited', data.favorited);
                    el.setAttribute('aria-pressed', data.favorited ? 'true' : 'false');
                    el.setAttribute('title', data.favorited ? 'Hapus dari Favorit' : 'Simpan ke Favorit');
                    const label = el.querySelector('.ss-fav-btn__label');
                    if (label) {
                        label.textContent = data.favorited ? 'Tersimpan di Favorit' : 'Favorit';
                    }
                });

                syncFavBadges(Number(data.count || 0));
                showFavToast(data.message, data.favorited);

                window.dispatchEvent(new CustomEvent('seasupply:favorite-updated', {
                    detail: { productId: Number(productId), favorited: data.favorited, count: Number(data.count || 0), trigger: btn }
                }));
            }
        } catch (err) {
            console.error(err);
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>

@stack('scripts')
</body>
</html>
