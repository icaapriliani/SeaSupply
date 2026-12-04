import os
import subprocess
import tempfile

EDGE_PATH = r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe'
OUT_DIR = r'd:\ProjectLaravel\SeaSupply\diagrams'


def render_svg_to_png(svg_markup: str, out_png: str, width: int, height: int):
    os.makedirs(os.path.dirname(out_png), exist_ok=True)
    html = f"""<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  * {{ margin: 0; padding: 0; box-sizing: border-box; }}
  html, body {{
    width: {width}px;
    height: {height}px;
    overflow: hidden;
    background: #FFFFFF;
    font-family: 'Segoe UI', Arial, sans-serif;
  }}
</style>
</head>
<body>
{svg_markup}
</body>
</html>"""
    with tempfile.NamedTemporaryFile('w', suffix='.html', delete=False, encoding='utf-8') as tf:
        tf.write(html)
        html_path = tf.name

    try:
        user_data_dir = tempfile.mkdtemp(prefix='edge_diag_')
        cmd = [
            EDGE_PATH,
            '--headless=new',
            '--disable-gpu',
            '--no-sandbox',
            f'--user-data-dir={user_data_dir}',
            f'--window-size={width},{height}',
            '--force-device-scale-factor=2',
            f'--screenshot={out_png}',
            'file:///' + html_path.replace('\\', '/'),
        ]
        subprocess.run(cmd, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    finally:
        if os.path.exists(html_path):
            os.remove(html_path)


def build_flowchart_sistem():
    w, h = 1100, 820
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">
  <defs>
    <marker id="arr" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#123B4A"/>
    </marker>
    <style>
      .title {{ font: bold 18px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .lbl {{ font: 600 12.5px 'Segoe UI', Arial, sans-serif; fill: #0F172A; }}
      .lbl-w {{ font: bold 13px 'Segoe UI', Arial, sans-serif; fill: #FFFFFF; }}
      .sub {{ font: 11px 'Segoe UI', Arial, sans-serif; fill: #475569; }}
      .edge {{ font: bold 11.5px 'Segoe UI', Arial, sans-serif; fill: #0F766E; }}
      .box {{ fill: #F8FAFC; stroke: #123B4A; stroke-width: 1.8; rx: 8; }}
      .box-accent {{ fill: #EAF6F5; stroke: #168C83; stroke-width: 1.8; rx: 8; }}
      .term {{ fill: #123B4A; rx: 20; }}
      .dec {{ fill: #FEF3C7; stroke: #D97706; stroke-width: 1.8; }}
      .line {{ stroke: #123B4A; stroke-width: 1.8; fill: none; }}
    </style>
  </defs>

  <rect x="10" y="10" width="{w-20}" height="{h-20}" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
  <text x="{w//2}" y="38" text-anchor="middle" class="title">FLOWCHART ALUR KERJA UTAMA SISTEM SEASUPPLY</text>

  <!-- Start -->
  <rect x="470" y="56" width="160" height="36" class="term"/>
  <text x="550" y="79" text-anchor="middle" class="lbl-w">MULAI</text>
  <line x1="550" y1="92" x2="550" y2="112" class="line" marker-end="url(#arr)"/>

  <!-- Access / -->
  <rect x="425" y="114" width="250" height="40" class="box"/>
  <text x="550" y="139" text-anchor="middle" class="lbl">Pengguna Mengakses Rute Utama (/)</text>
  <line x1="550" y1="154" x2="550" y2="176" class="line" marker-end="url(#arr)"/>

  <!-- Decision: Sudah Login? -->
  <polygon points="550,178 645,212 550,246 455,212" class="dec"/>
  <text x="550" y="216" text-anchor="middle" class="lbl">Sudah Login?</text>

  <!-- Tidak -> /login -->
  <line x1="455" y1="212" x2="365" y2="212" class="line" marker-end="url(#arr)"/>
  <text x="412" y="204" text-anchor="middle" class="edge">Tidak</text>
  <rect x="185" y="190" width="178" height="44" class="box-accent"/>
  <text x="274" y="210" text-anchor="middle" class="lbl">Halaman /login</text>
  <text x="274" y="226" text-anchor="middle" class="sub">Email &amp; Sandi / Demo Login</text>

  <!-- Decision: Punya Akun? -->
  <line x1="274" y1="234" x2="274" y2="262" class="line" marker-end="url(#arr)"/>
  <polygon points="274,264 360,294 274,324 188,294" class="dec"/>
  <text x="274" y="298" text-anchor="middle" class="lbl">Punya Akun?</text>

  <!-- Register path (cleanly above role branch) -->
  <line x1="188" y1="294" x2="115" y2="294" class="line"/>
  <text x="155" y="286" text-anchor="middle" class="edge">Belum</text>
  <line x1="115" y1="294" x2="115" y2="332" class="line" marker-end="url(#arr)"/>
  <rect x="30" y="334" width="170" height="44" class="box"/>
  <text x="115" y="354" text-anchor="middle" class="lbl">Form /register</text>
  <text x="115" y="370" text-anchor="middle" class="sub">Simpan Pembeli Baru</text>
  <polyline points="200,356 410,356 410,310 435,310" class="line" marker-end="url(#arr)"/>

  <!-- Login Ya -> Cek Role -->
  <line x1="360" y1="294" x2="435" y2="294" class="line" marker-end="url(#arr)"/>
  <text x="396" y="286" text-anchor="middle" class="edge">Sudah</text>

  <!-- Ya from Sudah Login -->
  <line x1="645" y1="212" x2="730" y2="212" class="line"/>
  <text x="688" y="204" text-anchor="middle" class="edge">Ya</text>
  <polyline points="730,212 730,298 666,298" class="line" marker-end="url(#arr)"/>

  <!-- Cek Membership & Role -->
  <rect x="437" y="276" width="226" height="44" class="box-accent"/>
  <text x="550" y="295" text-anchor="middle" class="lbl">Verifikasi Auth &amp; StoreMembership</text>
  <text x="550" y="311" text-anchor="middle" class="sub">Hapus url.intended &amp; cek role aktif</text>
  <line x1="550" y1="320" x2="550" y2="380" class="line" marker-end="url(#arr)"/>

  <!-- Decision Role (placed cleanly lower at y=422) -->
  <polygon points="550,382 670,422 550,462 430,422" class="dec"/>
  <text x="550" y="426" text-anchor="middle" class="lbl">Peran Pengguna (RBAC)?</text>

  <!-- Left Branch: Buyer -->
  <line x1="430" y1="422" x2="185" y2="422" class="line"/>
  <text x="315" y="413" text-anchor="middle" class="edge">Buyer (Pembeli)</text>
  <line x1="185" y1="422" x2="185" y2="482" class="line" marker-end="url(#arr)"/>

  <rect x="45" y="484" width="280" height="48" class="box"/>
  <text x="185" y="504" text-anchor="middle" class="lbl">1. Katalog (/catalog)</text>
  <text x="185" y="521" text-anchor="middle" class="sub">Cari produk, filter kategori, lihat detail</text>
  <line x1="185" y1="532" x2="185" y2="552" class="line" marker-end="url(#arr)"/>

  <rect x="45" y="554" width="280" height="52" class="box"/>
  <text x="185" y="574" text-anchor="middle" class="lbl">2. Keranjang &amp; Checkout (/cart)</text>
  <text x="185" y="591" text-anchor="middle" class="sub">DB::transaction + lockForUpdate() potong stok</text>
  <line x1="185" y1="606" x2="185" y2="626" class="line" marker-end="url(#arr)"/>

  <rect x="45" y="628" width="280" height="48" class="box-accent"/>
  <text x="185" y="648" text-anchor="middle" class="lbl">3. Pesanan (/catalog/orders)</text>
  <text x="185" y="665" text-anchor="middle" class="sub">Upload bukti bayar &amp; pantau status kirim</text>

  <!-- Center Branch: Employee -->
  <line x1="550" y1="462" x2="550" y2="482" class="line" marker-end="url(#arr)"/>
  <text x="598" y="474" text-anchor="middle" class="edge">Employee</text>

  <rect x="395" y="484" width="310" height="52" class="box"/>
  <text x="550" y="504" text-anchor="middle" class="lbl">1. Panel Pegawai (/employee/orders)</text>
  <text x="550" y="521" text-anchor="middle" class="sub">Cek izin RBAC &amp; antrean pesanan masuk</text>
  <line x1="550" y1="536" x2="550" y2="556" class="line" marker-end="url(#arr)"/>

  <rect x="395" y="558" width="310" height="54" class="box"/>
  <text x="550" y="578" text-anchor="middle" class="lbl">2. Kasir Luring (Quick Sale)</text>
  <text x="550" y="595" text-anchor="middle" class="sub">Catat penjualan tunai (SS-POS-*) &amp; potong stok</text>
  <line x1="550" y1="612" x2="550" y2="628" class="line" marker-end="url(#arr)"/>

  <rect x="395" y="630" width="310" height="46" class="box-accent"/>
  <text x="550" y="650" text-anchor="middle" class="lbl">3. Update Status Pesanan</text>
  <text x="550" y="666" text-anchor="middle" class="sub">Pulihkan stok otomatis jika dibatalkan</text>

  <!-- Right Branch: Owner -->
  <line x1="670" y1="422" x2="915" y2="422" class="line"/>
  <text x="790" y="413" text-anchor="middle" class="edge">Owner (Pemilik Usaha)</text>
  <line x1="915" y1="422" x2="915" y2="482" class="line" marker-end="url(#arr)"/>

  <rect x="765" y="484" width="300" height="52" class="box"/>
  <text x="915" y="504" text-anchor="middle" class="lbl">1. Dashboard BI (/owner/dashboard)</text>
  <text x="915" y="521" text-anchor="middle" class="sub">KPI omzet 3 UMKM, grafik, laba bersih</text>
  <line x1="915" y1="536" x2="915" y2="556" class="line" marker-end="url(#arr)"/>

  <rect x="765" y="558" width="300" height="54" class="box"/>
  <text x="915" y="578" text-anchor="middle" class="lbl">2. Produk, Pegawai &amp; Kas (FR-10)</text>
  <text x="915" y="595" text-anchor="middle" class="sub">CRUD produk, RBAC staf, biaya operasional</text>
  <line x1="915" y1="612" x2="915" y2="628" class="line" marker-end="url(#arr)"/>

  <rect x="765" y="630" width="300" height="46" class="box-accent"/>
  <text x="915" y="650" text-anchor="middle" class="lbl">3. SPK TOPSIS &amp; Cetak Resi</text>
  <text x="915" y="666" text-anchor="middle" class="sub">/owner/orders/spk-priority &amp; printReceipt</text>

  <!-- Converge to Selesai -->
  <line x1="185" y1="676" x2="185" y2="720" class="line"/>
  <line x1="550" y1="676" x2="550" y2="740" class="line" marker-end="url(#arr)"/>
  <line x1="915" y1="676" x2="915" y2="720" class="line"/>
  <line x1="185" y1="720" x2="915" y2="720" class="line"/>

  <rect x="470" y="742" width="160" height="38" class="term"/>
  <text x="550" y="766" text-anchor="middle" class="lbl-w">SELESAI</text>
</svg>"""
    render_svg_to_png(svg, os.path.join(OUT_DIR, 'flowchart_sistem.png'), w, h)


def build_usecase_diagram():
    w, h = 1100, 740

    def stickman(x, y, label):
        return f"""
        <circle cx="{x}" cy="{y}" r="16" fill="#FFFFFF" stroke="#123B4A" stroke-width="2.4"/>
        <line x1="{x}" y1="{y+16}" x2="{x}" y2="{y+52}" stroke="#123B4A" stroke-width="2.4"/>
        <line x1="{x-22}" y1="{y+30}" x2="{x+22}" y2="{y+30}" stroke="#123B4A" stroke-width="2.4"/>
        <line x1="{x}" y1="{y+52}" x2="{x-18}" y2="{y+78}" stroke="#123B4A" stroke-width="2.4"/>
        <line x1="{x}" y1="{y+52}" x2="{x+18}" y2="{y+78}" stroke="#123B4A" stroke-width="2.4"/>
        <text x="{x}" y="{y+98}" text-anchor="middle" class="actor">{label}</text>
        """

    buyer_ucs = [
        (390, 120, 'Registrasi & Login (/register, /login)'),
        (390, 178, 'Kelola Profil Akun (/profile)'),
        (390, 236, 'Jelajah Katalog & Cari Produk (/catalog)'),
        (390, 294, 'Filter Kategori & Lihat Detail Produk'),
        (390, 352, 'Kelola Keranjang Sesi (/cart)'),
        (390, 410, 'Checkout & Buat Pesanan'),
        (390, 468, 'Pantau Pesanan & Upload Bukti Bayar'),
    ]
    staff_ucs = [
        (710, 145, 'Verifikasi & Update Status Pesanan'),
        (710, 208, 'Catat Penjualan Tunai Luring (Quick Sale)'),
        (710, 271, 'Lihat Daftar Produk & Ringkasan Pegawai'),
        (710, 345, 'Dashboard & KPI Business Intelligence'),
        (710, 408, 'CRUD Produk & Upload Gambar Toko'),
        (710, 471, 'Kelola Akun & Izin Pegawai (RBAC)'),
        (710, 534, 'Catat Buku Kas Operasional (FR-10)'),
        (710, 597, 'Verifikasi Pembayaran & Cetak Resi'),
        (710, 660, 'Hitung Prioritas Kirim SPK TOPSIS'),
    ]

    ovals = []
    lines = []
    # Buyer lines
    for ux, uy, txt in buyer_ucs:
        lines.append(f'<line x1="125" y1="315" x2="{ux-135}" y2="{uy}" stroke="#168C83" stroke-width="1.5"/>')
        ovals.append(f'<ellipse cx="{ux}" cy="{uy}" rx="135" ry="22" class="uc-b"/><text x="{ux}" y="{uy+4}" text-anchor="middle" class="uc-t">{txt}</text>')

    # Employee lines (first 3 UCs)
    for ux, uy, txt in staff_ucs[:3]:
        lines.append(f'<line x1="975" y1="210" x2="{ux+142}" y2="{uy}" stroke="#0284C7" stroke-width="1.5"/>')
    # Owner lines (last 6 UCs + also login/verify status)
    for ux, uy, txt in staff_ucs[3:]:
        lines.append(f'<line x1="975" y1="510" x2="{ux+142}" y2="{uy}" stroke="#123B4A" stroke-width="1.5"/>')
    lines.append(f'<line x1="975" y1="510" x2="{staff_ucs[0][0]+142}" y2="{staff_ucs[0][1]}" stroke="#94A3B8" stroke-dasharray="4,3" stroke-width="1.3"/>')

    for i, (ux, uy, txt) in enumerate(staff_ucs):
        cls = 'uc-e' if i < 3 else 'uc-o'
        ovals.append(f'<ellipse cx="{ux}" cy="{uy}" rx="142" ry="23" class="{cls}"/><text x="{ux}" y="{uy+4}" text-anchor="middle" class="uc-t">{txt}</text>')

    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">
  <defs>
    <style>
      .title {{ font: bold 18px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .sys-title {{ font: bold 14px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .actor {{ font: bold 13px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .uc-t {{ font: 600 11px 'Segoe UI', Arial, sans-serif; fill: #0F172A; }}
      .uc-b {{ fill: #EAF6F5; stroke: #168C83; stroke-width: 1.6; }}
      .uc-e {{ fill: #E0F2FE; stroke: #0284C7; stroke-width: 1.6; }}
      .uc-o {{ fill: #F1F5F9; stroke: #123B4A; stroke-width: 1.6; }}
    </style>
  </defs>
  <rect x="10" y="10" width="{w-20}" height="{h-20}" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
  <text x="{w//2}" y="38" text-anchor="middle" class="title">DIAGRAM USE CASE SISTEM APLIKASI WEB SEASUPPLY</text>

  <!-- System Boundary -->
  <rect x="225" y="58" width="655" height="650" rx="10" fill="#FAFCFC" stroke="#123B4A" stroke-width="2"/>
  <text x="552" y="82" text-anchor="middle" class="sys-title">&lt;&lt;system&gt;&gt; Aplikasi Web SeaSupply (Laravel 12)</text>

  {''.join(lines)}
  {''.join(ovals)}

  {stickman(95, 265, 'Pembeli (Buyer)')}
  {stickman(1005, 160, 'Pegawai (Employee)')}
  {stickman(1005, 460, 'Pemilik (Owner)')}
</svg>"""
    render_svg_to_png(svg, os.path.join(OUT_DIR, 'usecase_diagram.png'), w, h)


def build_flowchart_topsis():
    w, h = 1040, 560
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">
  <defs>
    <marker id="arr" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#123B4A"/>
    </marker>
    <style>
      .title {{ font: bold 17px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .lbl {{ font: bold 12.5px 'Segoe UI', Arial, sans-serif; fill: #0F172A; }}
      .lbl-w {{ font: bold 12.5px 'Segoe UI', Arial, sans-serif; fill: #FFFFFF; }}
      .sub {{ font: 11px 'Segoe UI', Arial, sans-serif; fill: #334155; }}
      .box {{ fill: #F8FAFC; stroke: #123B4A; stroke-width: 1.8; rx: 8; }}
      .box-a {{ fill: #EAF6F5; stroke: #168C83; stroke-width: 1.8; rx: 8; }}
      .term {{ fill: #123B4A; rx: 18; }}
      .line {{ stroke: #123B4A; stroke-width: 1.8; fill: none; }}
    </style>
  </defs>
  <rect x="10" y="10" width="{w-20}" height="{h-20}" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
  <text x="{w//2}" y="38" text-anchor="middle" class="title">FLOWCHART ALGORITMA SPK METODE TOPSIS (TopsisService.php)</text>

  <!-- Row 1: Start -> Step 1 -> Step 2 -->
  <rect x="45" y="75" width="150" height="44" class="term"/>
  <text x="120" y="95" text-anchor="middle" class="lbl-w">MULAI</text>
  <text x="120" y="110" text-anchor="middle" style="font:10px sans-serif;fill:#CBD5E1;">Data Pesanan Aktif</text>
  <line x1="195" y1="97" x2="232" y2="97" class="line" marker-end="url(#arr)"/>

  <rect x="234" y="64" width="350" height="72" class="box"/>
  <text x="409" y="84" text-anchor="middle" class="lbl">1. Bentuk Matriks Keputusan (X)</text>
  <text x="409" y="102" text-anchor="middle" class="sub">C1: Ongkir (Cost, 0,20)  |  C2: Jarak km (Cost, 0,25)</text>
  <text x="409" y="119" text-anchor="middle" class="sub">C3: Bobot kg (Benefit, 0,25)  |  C4: Urgensi (Benefit, 0,30)</text>
  <line x1="584" y1="100" x2="624" y2="100" class="line" marker-end="url(#arr)"/>

  <rect x="626" y="64" width="365" height="72" class="box-a"/>
  <text x="808" y="86" text-anchor="middle" class="lbl">2. Normalisasi Matriks Keputusan (R)</text>
  <text x="808" y="104" text-anchor="middle" class="sub">r_ij = x_ij / sqrt( sum(x_kj^2) )</text>
  <text x="808" y="121" text-anchor="middle" class="sub">Menghilangkan perbedaan satuan (Rp, km, kg, skala)</text>

  <!-- Connector Row 1 -> Row 2 -->
  <line x1="808" y1="136" x2="808" y2="178" class="line" marker-end="url(#arr)"/>

  <!-- Row 2 (right to left): Step 3 -> Step 4 -> Step 5 -->
  <rect x="660" y="180" width="330" height="70" class="box"/>
  <text x="825" y="202" text-anchor="middle" class="lbl">3. Matriks Normalisasi Terbobot (Y)</text>
  <text x="825" y="220" text-anchor="middle" class="sub">y_ij = w_j * r_ij</text>
  <text x="825" y="236" text-anchor="middle" class="sub">Bobot w = [0,20; 0,25; 0,25; 0,30]</text>
  <line x1="660" y1="215" x2="622" y2="215" class="line" marker-end="url(#arr)"/>

  <rect x="310" y="180" width="310" height="70" class="box-a"/>
  <text x="465" y="200" text-anchor="middle" class="lbl">4. Solusi Ideal Positif (A+) &amp; Negatif (A-)</text>
  <text x="465" y="218" text-anchor="middle" class="sub">Benefit: A+ = max(y_ij), A- = min(y_ij)</text>
  <text x="465" y="235" text-anchor="middle" class="sub">Cost: A+ = min(y_ij), A- = max(y_ij)</text>
  <line x1="310" y1="215" x2="272" y2="215" class="line" marker-end="url(#arr)"/>

  <rect x="45" y="180" width="225" height="70" class="box"/>
  <text x="157" y="200" text-anchor="middle" class="lbl">5. Jarak Euclidean (D+, D-)</text>
  <text x="157" y="218" text-anchor="middle" class="sub">D_i+ = sqrt(sum((y_ij - A_j+)^2))</text>
  <text x="157" y="235" text-anchor="middle" class="sub">D_i- = sqrt(sum((y_ij - A_j-)^2))</text>

  <!-- Connector Row 2 -> Row 3 -->
  <line x1="157" y1="250" x2="157" y2="294" class="line" marker-end="url(#arr)"/>

  <!-- Row 3: Step 6 -> Klasifikasi -> Output -->
  <rect x="45" y="296" width="290" height="70" class="box-a"/>
  <text x="190" y="317" text-anchor="middle" class="lbl">6. Hitung Preferensi (V_i) &amp; Ranking</text>
  <text x="190" y="335" text-anchor="middle" class="sub">V_i = D_i- / (D_i+ + D_i-)</text>
  <text x="190" y="352" text-anchor="middle" class="sub">Urutkan V_i dari terbesar ke terkecil</text>
  <line x1="335" y1="331" x2="375" y2="331" class="line" marker-end="url(#arr)"/>

  <rect x="377" y="296" width="335" height="70" class="box"/>
  <text x="544" y="317" text-anchor="middle" class="lbl">Klasifikasi Label Prioritas Pengiriman</text>
  <text x="544" y="335" text-anchor="middle" class="sub">V_i &gt;= 0,65 : Tinggi  |  0,40–0,64 : Sedang</text>
  <text x="544" y="352" text-anchor="middle" class="sub">V_i &lt; 0,40 : Normal</text>
  <line x1="712" y1="331" x2="752" y2="331" class="line" marker-end="url(#arr)"/>

  <rect x="754" y="296" width="236" height="70" class="box-a"/>
  <text x="872" y="319" text-anchor="middle" class="lbl">Tampilkan Antarmuka SPK</text>
  <text x="872" y="337" text-anchor="middle" class="sub">Rute: /owner/orders/spk-priority</text>
  <text x="872" y="353" text-anchor="middle" class="sub">Cetak Surat Jalan / Resi</text>

  <line x1="872" y1="366" x2="872" y2="414" class="line" marker-end="url(#arr)"/>
  <rect x="797" y="416" width="150" height="38" class="term"/>
  <text x="872" y="440" text-anchor="middle" class="lbl-w">SELESAI</text>

  <!-- Ground truth summary strip -->
  <rect x="45" y="476" width="945" height="46" rx="8" fill="#F1F5F9" stroke="#CBD5E1"/>
  <text x="517" y="497" text-anchor="middle" class="lbl">Validasi Matematis (getIndahSimulationData): DO-001 Rank #1 (V_i = 0,9682 - Tinggi) | DO-003 #2 (0,6275 - Sedang)</text>
  <text x="517" y="513" text-anchor="middle" class="sub">DO-005 Rank #3 (0,5848 - Sedang) | DO-002 #4 (0,3916 - Normal) | DO-004 #5 (0,0523 - Normal)</text>
</svg>"""
    render_svg_to_png(svg, os.path.join(OUT_DIR, 'flowchart_topsis.png'), w, h)


def build_erd_diagram():
    w, h = 1160, 770

    def entity(x, y, ew, title, cols):
        row_h = 20
        eh = 34 + len(cols) * row_h + 8
        out = [
            f'<rect x="{x}" y="{y}" width="{ew}" height="{eh}" rx="7" fill="#FFFFFF" stroke="#123B4A" stroke-width="1.8"/>',
            f'<rect x="{x}" y="{y}" width="{ew}" height="30" rx="7" fill="#123B4A"/>',
            f'<rect x="{x}" y="{y+20}" width="{ew}" height="10" fill="#123B4A"/>',
            f'<text x="{x+ew//2}" y="{y+20}" text-anchor="middle" class="ent-h">{title}</text>',
        ]
        for idx, (k, name, typ) in enumerate(cols):
            cy = y + 48 + idx * row_h
            k_col = '#B45309' if k == 'PK' else ('#0369A1' if k == 'FK' else '#64748B')
            if k:
                out.append(f'<text x="{x+10}" y="{cy}" class="key" fill="{k_col}">{k}</text>')
            out.append(f'<text x="{x+36}" y="{cy}" class="col">{name}</text>')
            out.append(f'<text x="{x+ew-10}" y="{cy}" text-anchor="end" class="typ">{typ}</text>')
        return '\n'.join(out), (x, y, ew, eh)

    e_users, _ = entity(40, 70, 235, 'users', [
        ('PK', 'id', 'bigint'),
        ('', 'name', 'varchar'),
        ('', 'email', 'varchar (UQ)'),
        ('', 'phone', 'varchar(30)'),
        ('', 'password', 'varchar'),
    ])
    e_mem, _ = entity(355, 70, 265, 'store_memberships', [
        ('PK', 'id', 'bigint'),
        ('FK', 'store_id', 'bigint'),
        ('FK', 'user_id', 'bigint'),
        ('', 'role', 'owner|employee'),
        ('', 'status', 'active|invited'),
        ('', 'permissions', 'json'),
    ])
    e_stores, _ = entity(705, 70, 245, 'stores', [
        ('PK', 'id', 'bigint'),
        ('', 'name', 'varchar'),
        ('', 'description', 'text'),
        ('', 'location_label', 'varchar'),
        ('', 'is_active', 'boolean'),
    ])
    e_cats, _ = entity(860, 295, 235, 'categories', [
        ('PK', 'id', 'bigint'),
        ('', 'name', 'varchar'),
        ('', 'slug', 'varchar (UQ)'),
        ('', 'icon', 'varchar'),
        ('', 'is_active', 'boolean'),
    ])
    e_prods, _ = entity(520, 295, 275, 'products', [
        ('PK', 'id', 'bigint'),
        ('FK', 'store_id', 'bigint'),
        ('FK', 'category_id', 'bigint (NOT NULL)'),
        ('', 'name', 'varchar'),
        ('', 'price / unit', 'bigint / varchar'),
        ('', 'stock_quantity', 'int unsigned'),
        ('', 'image_url / is_active', 'varchar / bool'),
    ])
    e_orders, _ = entity(40, 325, 285, 'orders', [
        ('PK', 'id', 'bigint'),
        ('', 'order_code', 'varchar (UQ)'),
        ('FK', 'store_id', 'bigint'),
        ('FK', 'buyer_user_id', 'bigint (null)'),
        ('', 'status', 'varchar'),
        ('', 'subtotal', 'bigint'),
        ('', 'payment_proof', 'varchar (null)'),
        ('', 'transaction_type', 'online|offline_cash'),
    ])
    e_items, _ = entity(410, 540, 295, 'order_items', [
        ('PK', 'id', 'bigint'),
        ('FK', 'order_id', 'bigint'),
        ('FK', 'product_id', 'bigint (null)'),
        ('', 'product_name_snapshot', 'varchar'),
        ('', 'unit_price_snapshot', 'bigint'),
        ('', 'quantity / line_total', 'int / bigint'),
    ])
    e_exp, _ = entity(785, 515, 310, 'expenses', [
        ('PK', 'id', 'bigint'),
        ('FK', 'store_id', 'bigint'),
        ('', 'title / category', 'varchar / varchar'),
        ('', 'amount / date', 'bigint / date'),
        ('FK', 'created_by', 'bigint (users)'),
    ])

    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">
  <defs>
    <style>
      .title {{ font: bold 18px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
      .ent-h {{ font: bold 13px 'Segoe UI', Arial, sans-serif; fill: #FFFFFF; }}
      .key {{ font: bold 10.5px 'Segoe UI', Arial, sans-serif; }}
      .col {{ font: 600 11px 'Segoe UI', Arial, sans-serif; fill: #1E293B; }}
      .typ {{ font: 10.5px 'Consolas', monospace; fill: #64748B; }}
      .rel {{ stroke: #168C83; stroke-width: 1.8; fill: none; }}
      .card {{ font: bold 11px 'Segoe UI', Arial, sans-serif; fill: #123B4A; }}
    </style>
  </defs>
  <rect x="10" y="10" width="{w-20}" height="{h-20}" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/>
  <text x="{w//2}" y="38" text-anchor="middle" class="title">ENTITY-RELATIONSHIP DIAGRAM (ERD) BASIS DATA SEASUPPLY</text>

  <!-- Relations -->
  <!-- users 1 - N store_memberships -->
  <line x1="275" y1="135" x2="355" y2="135" class="rel"/>
  <text x="284" y="127" class="card">1</text><text x="336" y="127" class="card">N</text>

  <!-- store_memberships N - 1 stores -->
  <line x1="620" y1="135" x2="705" y2="135" class="rel"/>
  <text x="628" y="127" class="card">N</text><text x="687" y="127" class="card">1</text>

  <!-- stores 1 - N products -->
  <path d="M 760 212 L 760 260 L 650 260 L 650 295" class="rel"/>
  <text x="768" y="232" class="card">1</text><text x="658" y="286" class="card">N</text>

  <!-- products N - 1 categories -->
  <line x1="795" y1="365" x2="860" y2="365" class="rel"/>
  <text x="803" y="357" class="card">N</text><text x="845" y="357" class="card">1</text>

  <!-- users 1 - N orders -->
  <line x1="155" y1="212" x2="155" y2="325" class="rel"/>
  <text x="163" y="234" class="card">1</text><text x="163" y="315" class="card">N</text>

  <!-- stores 1 - N orders -->
  <path d="M 730 212 L 730 245 L 220 245 L 220 325" class="rel"/>
  <text x="713" y="234" class="card">1</text><text x="228" y="315" class="card">N</text>

  <!-- orders 1 - N order_items -->
  <path d="M 185 527 L 185 605 L 410 605" class="rel"/>
  <text x="193" y="548" class="card">1</text><text x="392" y="597" class="card">N</text>

  <!-- products 0..1 - N order_items -->
  <line x1="590" y1="477" x2="590" y2="540" class="rel"/>
  <text x="598" y="495" class="card">0..1</text><text x="598" y="532" class="card">N</text>

  <!-- stores 1 - N expenses -->
  <path d="M 950 140 L 1090 140 L 1090 515" class="rel"/>
  <text x="965" y="132" class="card">1</text><text x="1072" y="505" class="card">N</text>

  <!-- users 1 - N expenses (routed cleanly outside orders & below order_items) -->
  <path d="M 55 212 L 55 268 L 22 268 L 22 728 L 940 728 L 940 657" class="rel"/>
  <text x="64" y="234" class="card">1</text><text x="948" y="676" class="card">N</text>

  {e_users}
  {e_mem}
  {e_stores}
  {e_cats}
  {e_prods}
  {e_orders}
  {e_items}
  {e_exp}
</svg>"""
    render_svg_to_png(svg, os.path.join(OUT_DIR, 'erd_database.png'), w, h)


if __name__ == '__main__':
    build_flowchart_sistem()
    build_usecase_diagram()
    build_flowchart_topsis()
    build_erd_diagram()
    print('All 4 diagrams rendered cleanly to:', OUT_DIR)
