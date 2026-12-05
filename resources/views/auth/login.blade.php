<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — SeaSupply Marketplace</title>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="background-color: var(--color-surface); min-height: 100vh; display: flex; flex-direction: column;">

<div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: var(--sp-6) var(--sp-4);">
    <div style="width: 100%; max-width: 440px;">

        {{-- Brand Logo --}}
        <div style="text-align: center; margin-bottom: var(--sp-5);">
            <a href="{{ url('/') }}" style="display: inline-flex; align-items: center; gap: 8px; font-size: 24px; font-weight: 700; color: var(--color-ocean-navy);">
                <div style="width: 40px; height: 40px; border-radius: var(--radius-sm); background: linear-gradient(135deg, var(--color-sea-teal), var(--color-seafoam)); display: flex; align-items: center; justify-content: center; font-size: 20px;">
                    🌊
                </div>
                SeaSupply
            </a>
            <p class="ss-caption" style="margin-top: 4px;">Marketplace UMKM Olahan Laut</p>
        </div>

        {{-- Login Card --}}
        <div class="ss-surface-card" style="padding: var(--sp-6); box-shadow: var(--shadow-medium);">
            <h1 class="ss-h2" style="font-size: 20px; margin-bottom: 4px;">Selamat Datang</h1>
            <p class="ss-caption" style="margin-bottom: var(--sp-5);">Masuk menggunakan email dan kata sandi akun Anda (Pembeli, Pegawai, atau Pemilik Usaha).</p>

            {{-- Alert Error --}}
            @if($errors->any())
            <div class="ss-alert ss-alert--danger" role="alert" style="margin-bottom: var(--sp-4); font-size: 13px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                {{ $errors->first() }}
            </div>
            @endif

            @if(session('info'))
            <div class="ss-alert ss-alert--info" style="margin-bottom: var(--sp-4); font-size: 13px;">
                {{ session('info') }}
            </div>
            @endif

            {{-- Form Login Manual (Wajib Email & Kata Sandi) --}}
            <form action="{{ route('login.post') }}" method="POST" style="display: flex; flex-direction: column; gap: var(--sp-3);">
                @csrf

                <div class="ss-input-group">
                    <label class="ss-label" for="email">Alamat Email</label>
                    <input type="email" 
                           name="email" 
                           id="email" 
                           class="ss-input" 
                           placeholder="nama@email.com" 
                           value="{{ old('email') }}" 
                           required 
                           autofocus>
                </div>

                <div class="ss-input-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="ss-label" for="password">Kata Sandi</label>
                    </div>
                    <input type="password" 
                           name="password" 
                           id="password" 
                           class="ss-input" 
                           placeholder="••••••••" 
                           required>
                </div>

                {{-- Checkbox "Ingat saya" (Sesuai Design System Section 7) --}}
                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 2px;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: var(--fs-body);">
                        <input type="checkbox" name="remember" style="accent-color: var(--color-sea-teal); width: 16px; height: 16px; border-radius: 4px;">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="ss-btn ss-btn--primary ss-btn--full" style="margin-top: var(--sp-2);">
                    Masuk ke SeaSupply
                </button>
            </form>

            {{-- Register Link --}}
            <div style="text-align: center; margin-top: var(--sp-4); padding-top: var(--sp-4); border-top: 1px solid var(--color-border); display: flex; flex-direction: column; gap: 8px;">
                <p class="ss-caption">
                    Belum punya akun? 
                    <a href="{{ route('register') }}" style="color: var(--color-sea-teal); font-weight: 600; text-decoration: underline;">
                        Daftar sebagai Pembeli
                    </a>
                </p>
                <p class="ss-caption">
                    <a href="{{ route('home') }}" style="color: var(--color-ocean-navy); font-weight: 600;">
                        &larr; Kembali ke Beranda
                    </a>
                </p>
            </div>

        </div>

    </div>
</div>

</body>
</html>
