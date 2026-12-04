import os
import shutil
import zipfile
import xml.etree.ElementTree as ET

W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
WP = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing'
A = 'http://schemas.openxmlformats.org/drawingml/2006/main'
PIC = 'http://schemas.openxmlformats.org/drawingml/2006/picture'
R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships'

ET.register_namespace('w', W)
ET.register_namespace('wp', WP)
ET.register_namespace('a', A)
ET.register_namespace('pic', PIC)
ET.register_namespace('r', R)


def create_image_p(rel_id, width_px, height_px, docpr_id, name, width_emu=5600000):
    cy = int(width_emu * height_px / width_px)
    max_cy = 7200000
    if cy > max_cy:
        width_emu = int(max_cy * width_px / height_px)
        cy = max_cy
    xml_str = f'''
    <w:p xmlns:w="{W}" xmlns:wp="{WP}" xmlns:a="{A}" xmlns:pic="{PIC}" xmlns:r="{R}">
      <w:pPr>
        <w:jc w:val="center"/>
        <w:spacing w:before="80" w:after="60"/>
        <w:keepNext/>
      </w:pPr>
      <w:r>
        <w:rPr><w:noProof/></w:rPr>
        <w:drawing>
          <wp:inline distT="0" distB="0" distL="0" distR="0">
            <wp:extent cx="{width_emu}" cy="{cy}"/>
            <wp:effectExtent l="0" t="0" r="0" b="0"/>
            <wp:docPr id="{docpr_id}" name="{name}"/>
            <wp:cNvGraphicFramePr>
              <a:graphicFrameLocks noChangeAspect="1"/>
            </wp:cNvGraphicFramePr>
            <a:graphic>
              <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
                <pic:pic>
                  <pic:nvPicPr>
                    <pic:cNvPr id="{docpr_id}" name="{name}"/>
                    <pic:cNvPicPr/>
                  </pic:nvPicPr>
                  <pic:blipFill>
                    <a:blip r:embed="{rel_id}"/>
                    <a:stretch><a:fillRect/></a:stretch>
                  </pic:blipFill>
                  <pic:spPr>
                    <a:xfrm><a:off x="0" y="0"/><a:ext cx="{width_emu}" cy="{cy}"/></a:xfrm>
                    <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
                  </pic:spPr>
                </pic:pic>
              </a:graphicData>
            </a:graphic>
          </wp:inline>
        </w:drawing>
      </w:r>
    </w:p>
    '''
    return ET.fromstring(xml_str)


def make_rPr(font='Times New Roman', size_half_pt=22, bold=False, italic=False, color=None):
    rPr = ET.Element(f'{{{W}}}rPr')
    rFonts = ET.SubElement(rPr, f'{{{W}}}rFonts')
    rFonts.attrib[f'{{{W}}}ascii'] = font
    rFonts.attrib[f'{{{W}}}hAnsi'] = font
    rFonts.attrib[f'{{{W}}}cs'] = font
    sz = ET.SubElement(rPr, f'{{{W}}}sz')
    sz.attrib[f'{{{W}}}val'] = str(size_half_pt)
    szCs = ET.SubElement(rPr, f'{{{W}}}szCs')
    szCs.attrib[f'{{{W}}}val'] = str(size_half_pt)
    if bold:
        ET.SubElement(rPr, f'{{{W}}}b')
    if italic:
        ET.SubElement(rPr, f'{{{W}}}i')
    if color:
        c = ET.SubElement(rPr, f'{{{W}}}color')
        c.attrib[f'{{{W}}}val'] = color
    return rPr


def create_p(text='', bold=False, italic=False, size_pt=11, align='both',
             space_before=0, space_after=90, line=276, indent_left=0,
             first_line=0, hanging=0, bullet=False, color=None, keep_next=False,
             page_break_before=False, font='Times New Roman'):
    p = ET.Element(f'{{{W}}}p')
    pPr = ET.SubElement(p, f'{{{W}}}pPr')

    if page_break_before:
        ET.SubElement(pPr, f'{{{W}}}pageBreakBefore')
    if keep_next:
        ET.SubElement(pPr, f'{{{W}}}keepNext')

    jc = ET.SubElement(pPr, f'{{{W}}}jc')
    jc.attrib[f'{{{W}}}val'] = align

    spc = ET.SubElement(pPr, f'{{{W}}}spacing')
    spc.attrib[f'{{{W}}}before'] = str(space_before)
    spc.attrib[f'{{{W}}}after'] = str(space_after)
    spc.attrib[f'{{{W}}}line'] = str(line)
    spc.attrib[f'{{{W}}}lineRule'] = 'auto'

    if indent_left or first_line or hanging:
        ind = ET.SubElement(pPr, f'{{{W}}}ind')
        if indent_left:
            ind.attrib[f'{{{W}}}left'] = str(indent_left)
        if first_line:
            ind.attrib[f'{{{W}}}firstLine'] = str(first_line)
        if hanging:
            ind.attrib[f'{{{W}}}hanging'] = str(hanging)

    if text:
        r = ET.SubElement(p, f'{{{W}}}r')
        r.append(make_rPr(font=font, size_half_pt=int(size_pt * 2), bold=bold, italic=italic, color=color))
        t = ET.SubElement(r, f'{{{W}}}t')
        t.attrib['{http://www.w3.org/XML/1998/namespace}space'] = 'preserve'
        t.text = ('•  ' + text) if bullet else text

    return p


def create_heading(text, level=1, page_break_before=False):
    if level == 1:
        return create_p(
            text, bold=True, size_pt=12.5, align='left',
            space_before=240, space_after=110, color='123B4A',
            keep_next=True, page_break_before=page_break_before
        )
    return create_p(
        text, bold=True, size_pt=11, align='left',
        space_before=160, space_after=80, color='123B4A', keep_next=True
    )


def create_callout_box(title, lines, is_code=False, fill='F8FAFC', border_color='94A3B8'):
    tbl = ET.Element(f'{{{W}}}tbl')
    tblPr = ET.SubElement(tbl, f'{{{W}}}tblPr')
    tblW = ET.SubElement(tblPr, f'{{{W}}}tblW')
    tblW.attrib[f'{{{W}}}w'] = '9000'
    tblW.attrib[f'{{{W}}}type'] = 'dxa'

    tblBorders = ET.SubElement(tblPr, f'{{{W}}}tblBorders')
    for bname in ['top', 'bottom', 'left', 'right']:
        b = ET.SubElement(tblBorders, f'{{{W}}}{bname}')
        b.attrib[f'{{{W}}}val'] = 'single'
        b.attrib[f'{{{W}}}sz'] = '6'
        b.attrib[f'{{{W}}}space'] = '0'
        b.attrib[f'{{{W}}}color'] = border_color

    tr = ET.SubElement(tbl, f'{{{W}}}tr')
    tc = ET.SubElement(tr, f'{{{W}}}tc')
    tcPr = ET.SubElement(tc, f'{{{W}}}tcPr')
    tcW = ET.SubElement(tcPr, f'{{{W}}}tcW')
    tcW.attrib[f'{{{W}}}w'] = '9000'
    tcW.attrib[f'{{{W}}}type'] = 'dxa'
    shd = ET.SubElement(tcPr, f'{{{W}}}shd')
    shd.attrib[f'{{{W}}}val'] = 'clear'
    shd.attrib[f'{{{W}}}color'] = 'auto'
    shd.attrib[f'{{{W}}}fill'] = fill
    tcMar = ET.SubElement(tcPr, f'{{{W}}}tcMar')
    for m, mv in [('top', '100'), ('bottom', '100'), ('left', '140'), ('right', '140')]:
        me = ET.SubElement(tcMar, f'{{{W}}}{m}')
        me.attrib[f'{{{W}}}w'] = mv
        me.attrib[f'{{{W}}}type'] = 'dxa'

    tc.append(create_p(title, bold=True, size_pt=10, align='left', space_before=0, space_after=60, color='123B4A'))
    for ln in lines:
        tc.append(create_p(
            ln,
            font='Courier New' if is_code else 'Times New Roman',
            size_pt=8.5 if is_code else 9.5,
            align='left',
            space_before=0,
            space_after=35,
            line=225,
            color='1E293B'
        ))
    return tbl


def create_table(headers, rows, col_widths=None, alignments=None):
    tbl = ET.Element(f'{{{W}}}tbl')
    tblPr = ET.SubElement(tbl, f'{{{W}}}tblPr')

    tblW = ET.SubElement(tblPr, f'{{{W}}}tblW')
    tblW.attrib[f'{{{W}}}w'] = '9000'
    tblW.attrib[f'{{{W}}}type'] = 'dxa'

    tblBorders = ET.SubElement(tblPr, f'{{{W}}}tblBorders')
    for bname in ['top', 'bottom', 'insideH']:
        b = ET.SubElement(tblBorders, f'{{{W}}}{bname}')
        b.attrib[f'{{{W}}}val'] = 'single'
        b.attrib[f'{{{W}}}sz'] = '6'
        b.attrib[f'{{{W}}}space'] = '0'
        b.attrib[f'{{{W}}}color'] = 'B0BEC5'
    for bname in ['left', 'right', 'insideV']:
        b = ET.SubElement(tblBorders, f'{{{W}}}{bname}')
        b.attrib[f'{{{W}}}val'] = 'single'
        b.attrib[f'{{{W}}}sz'] = '4'
        b.attrib[f'{{{W}}}space'] = '0'
        b.attrib[f'{{{W}}}color'] = 'CFD8DC'

    def make_row(cells, is_header=False, shaded=False):
        tr = ET.Element(f'{{{W}}}tr')
        if is_header:
            trPr = ET.SubElement(tr, f'{{{W}}}trPr')
            ET.SubElement(trPr, f'{{{W}}}tblHeader')
        for idx, val in enumerate(cells):
            tc = ET.SubElement(tr, f'{{{W}}}tc')
            tcPr = ET.SubElement(tc, f'{{{W}}}tcPr')
            if col_widths and idx < len(col_widths):
                tcW = ET.SubElement(tcPr, f'{{{W}}}tcW')
                tcW.attrib[f'{{{W}}}w'] = str(col_widths[idx])
                tcW.attrib[f'{{{W}}}type'] = 'dxa'
            if is_header:
                shd = ET.SubElement(tcPr, f'{{{W}}}shd')
                shd.attrib[f'{{{W}}}val'] = 'clear'
                shd.attrib[f'{{{W}}}color'] = 'auto'
                shd.attrib[f'{{{W}}}fill'] = '123B4A'
            elif shaded:
                shd = ET.SubElement(tcPr, f'{{{W}}}shd')
                shd.attrib[f'{{{W}}}val'] = 'clear'
                shd.attrib[f'{{{W}}}color'] = 'auto'
                shd.attrib[f'{{{W}}}fill'] = 'F4F8F8'
            tcMar = ET.SubElement(tcPr, f'{{{W}}}tcMar')
            for m, mv in [('top', '80'), ('bottom', '80'), ('left', '100'), ('right', '100')]:
                me = ET.SubElement(tcMar, f'{{{W}}}{m}')
                me.attrib[f'{{{W}}}w'] = mv
                me.attrib[f'{{{W}}}type'] = 'dxa'
            vAlign = ET.SubElement(tcPr, f'{{{W}}}vAlign')
            vAlign.attrib[f'{{{W}}}val'] = 'center'

            al = 'left'
            if alignments and idx < len(alignments):
                al = alignments[idx]
            elif is_header:
                al = 'center'

            p = create_p(
                str(val),
                bold=is_header,
                size_pt=9.5,
                align=al,
                space_before=0,
                space_after=0,
                line=240,
                color='FFFFFF' if is_header else '1E293B'
            )
            tc.append(p)
        return tr

    tbl.append(make_row(headers, is_header=True))
    for r_idx, row in enumerate(rows):
        tbl.append(make_row(row, is_header=False, shaded=(r_idx % 2 == 1)))
    return tbl


def read_snippet(rel_path, start_line, end_line):
    full_path = os.path.join(r'd:\ProjectLaravel\SeaSupply', rel_path)
    with open(full_path, 'r', encoding='utf-8') as f:
        lines = f.read().splitlines()
    selected = lines[start_line - 1:end_line]
    return [f'{idx + start_line:3d} | {ln}' for idx, ln in enumerate(selected)]


def build_hki():
    template_path = r'D:\tgs smstr 5\teknopeunerhip\uts.docx'
    output_temp = r'D:\ProjectLaravel\SeaSupply\temp_hki_final.docx'

    with zipfile.ZipFile(template_path, 'r') as zin:
        tree = ET.fromstring(zin.read('word/document.xml'))
        body = tree.find(f'{{{W}}}body')
        children = list(body)
        sectPr = children[-1]
        for child in children:
            body.remove(child)

        # ==================== HALAMAN SAMPUL ====================
        body.append(create_p(
            'DOKUMENTASI HAK KEKAYAAN INTELEKTUAL (HKI)',
            bold=True, size_pt=16, align='center', space_before=360, space_after=80, color='123B4A'
        ))
        body.append(create_p(
            'KARYA CIPTA PROGRAM KOMPUTER',
            bold=True, size_pt=13, align='center', space_after=240, color='1E293B'
        ))
        body.append(create_p(
            'SeaSupply',
            bold=True, size_pt=22, align='center', space_before=120, space_after=60, color='168C83'
        ))
        body.append(create_p(
            'Jenis Ciptaan: Program Komputer (Aplikasi Web Marketplace & Manajemen Rantai Pasok UMKM Olahan Laut)',
            bold=True, size_pt=11, align='center', space_after=360, color='1E293B'
        ))
        body.append(create_callout_box(
            '[PENANDA TEMPAT LOGO APLIKASI SEASUPPLY]',
            [
                'Status Logo: Pada repositori aplikasi (direktori public/ dan resources/), belum tersedia berkas file gambar logo khusus (.png/.svg); aplikasi menggunakan ikon gelombang (🌊) dan tipografi "SeaSupply" berbasis HTML/CSS.',
                'Catatan: Tempelkan file logo resmi SeaSupply di kotak ini jika sudah dibuat oleh tim.'
            ],
            fill='F4F8F8'
        ))
        body.append(create_p('', space_after=280))
        body.append(create_p('Disusun oleh Tim Pencipta:', bold=True, size_pt=11, align='center', space_after=80))
        creators = [
            '1. Ica Apriliani Krisna Dewi',
            '2. Sherly Putriyati',
            '3. Iftahul Lailyana W',
            '4. Nur Indah Qomariyah',
            '5. Fatimatus Zahroh',
            '6. Siti Kholifah Noviyanti'
        ]
        for c_name in creators:
            body.append(create_p(c_name, size_pt=11, align='center', space_after=40))

        body.append(create_p('', space_after=360))
        body.append(create_p('PROGRAM STUDI TEKNIK INFORMATIKA', bold=True, size_pt=12, align='center', space_after=40, color='123B4A'))
        body.append(create_p('FAKULTAS TEKNIK — UNIVERSITAS ISLAM MADURA', bold=True, size_pt=12, align='center', space_after=40, color='123B4A'))
        body.append(create_p('TAHUN 2026', bold=True, size_pt=12, align='center', space_after=120, color='123B4A'))

        # ==================== BAB I. IDENTITAS CIPTAAN ====================
        body.append(create_heading('BAB I. IDENTITAS CIPTAAN', level=1, page_break_before=True))
        body.append(create_p(
            'Identitas resmi karya cipta program komputer SeaSupply disajikan pada Tabel 1.1 berikut sesuai kondisi aktual implementasi kode sumber aplikasi.',
            size_pt=11, first_line=420
        ))
        body.append(create_table(
            ['Komponen Identitas', 'Keterangan Aktual Ciptaan'],
            [
                ['Nama Ciptaan', 'SeaSupply'],
                ['Judul Ciptaan', 'SeaSupply: Aplikasi Web e-Business Marketplace UMKM Olahan Laut Terintegrasi Business Intelligence dan Sistem Pendukung Keputusan Metode TOPSIS'],
                ['Jenis Ciptaan', 'Program Komputer'],
                ['Subjenis Ciptaan', 'Aplikasi Web / Sistem Informasi Marketplace dan Manajemen Transaksi UMKM'],
                ['Bentuk Ciptaan', 'Kode Sumber (Source Code), Antarmuka Web, dan Skema Basis Data Relasional'],
                ['Tahun Pembuatan', '2026'],
                ['Bahasa Pemrograman', 'PHP (^8.2 / dijalankan pada PHP 8.3), JavaScript, HTML5, CSS3, SQL'],
                ['Framework', 'Laravel Framework (^12.0) dan Tailwind CSS (^4.0.0) dengan Vite (^6.0.11)'],
                ['Database', 'MySQL (Port 3306; juga mendukung SQLite untuk pengujian terisolasi)'],
                ['Identitas Pencipta', 'Ica Apriliani Krisna Dewi, Sherly Putriyati, Iftahul Lailyana W, Nur Indah Qomariyah, Fatimatus Zahroh, dan Siti Kholifah Noviyanti (Program Studi Teknik Informatika, Universitas Islam Madura).'],
                ['Pemegang Hak Cipta', 'Tim Pencipta SeaSupply / Universitas Islam Madura (menunggu penetapan administratif pendaftaran DJKI; rincian identitas lengkap tersedia pada Bab XII).']
            ],
            col_widths=[2700, 6300],
            alignments=['left', 'left']
        ))
        body.append(create_p('', space_after=80))

        # ==================== BAB II. LATAR BELAKANG ====================
        body.append(create_heading('BAB II. LATAR BELAKANG', level=1))
        body.append(create_heading('2.1 Permasalahan Pemasaran UMKM Olahan Laut', level=2))
        body.append(create_p(
            'Pelaku Usaha Mikro, Kecil, dan Menengah (UMKM) pengolah hasil laut di wilayah pesisir Kecamatan Pademawu, Kabupaten Pamekasan, Madura mengelola komoditas dengan karakteristik daya tahan yang beragam, mulai dari produk segar/rebus berumur simpan pendek seperti daging rajungan kupas (Olahan Rajungan Hj. Abdul Aziz) hingga produk berkadar air rendah seperti ikan kering (Bapak Ismak) dan kerupuk ikan (Bapak Munir). Keragaman produk dan mutu (grade) tersebut menuntut koordinasi pemasaran, ketersediaan stok, serta ketepatan distribusi ke konsumen lokal Pamekasan maupun luar kabupaten seperti Sumenep.',
            size_pt=11, first_line=420
        ))
        body.append(create_heading('2.2 Kendala Pemasaran Secara Konvensional', level=2))
        body.append(create_p(
            'Pada pola pemasaran konvensional, transaksi pesanan pelanggan masih dilakukan melalui komunikasi pesan singkat secara tidak terstruktur dan pencatatan pada buku kas maupun nota manual. Kondisi tersebut menimbulkan beberapa kendala operasional: (a) informasi harga, grade produk, dan sisa stok tidak dapat dipantau secara langsung oleh calon pembeli maupun pengelola; (b) riwayat pesanan dan bukti pembayaran sulit ditelusuri; (c) pengeluaran operasional harian seperti es batu, garam, bahan kemasan, dan transportasi tidak tercatat terintegrasi dengan pemasukan penjualan; serta (d) penentuan urutan pengiriman pesanan dilakukan secara subjektif tanpa mempertimbangkan bobot, jarak tempuh, ongkos kirim, dan urgensi kesegaran komoditas.',
            size_pt=11, first_line=420
        ))
        body.append(create_heading('2.3 Pentingnya Digitalisasi UMKM', level=2))
        body.append(create_p(
            'Digitalisasi proses pemasaran dan administrasi usaha memungkinkan UMKM hasil laut menampilkan katalog produk secara terpusat, mencatat setiap pesanan masuk beserta status pemrosesannya secara terstruktur, dan menghimpun data transaksi menjadi ringkasan keuangan yang mudah dipantau oleh pemilik usaha.',
            size_pt=11, first_line=420
        ))
        body.append(create_heading('2.4 Alasan Pengembangan dan Permasalahan yang Diselesaikan SeaSupply', level=2))
        body.append(create_p(
            'Aplikasi SeaSupply dikembangkan untuk memfasilitasi pemasaran digital produk olahan laut UMKM pesisir sekaligus menyelesaikan lima persoalan inti dalam satu sistem terpadu: (1) pemisahan akses pengguna berbasis peran (Pembeli, Pemilik Usaha, dan Pegawai) dengan gerbang login awal; (2) penyediaan katalog digital multi-toko dengan pencarian dan filter kategori; (3) pengelolaan keranjang belanja dan pemesanan atomik agar stok tidak selisih; (4) pencatatan penjualan langsung luring, verifikasi bukti transfer, serta buku kas pengeluaran operasional; dan (5) penyajian ringkasan kinerja usaha serta pemeringkatan prioritas pengiriman pesanan berbasis metode TOPSIS.',
            size_pt=11, first_line=420
        ))

        # ==================== BAB III. DESKRIPSI CIPTAAN ====================
        body.append(create_heading('BAB III. DESKRIPSI CIPTAAN', level=1))
        body.append(create_heading('3.1 Pengertian dan Gambaran Umum SeaSupply', level=2))
        body.append(create_p(
            'SeaSupply adalah aplikasi web marketplace dan manajemen operasional rantai pasok UMKM olahan laut berbasis framework Laravel 12. Aplikasi ini menghubungkan pelaku UMKM olahan laut dengan pembeli secara daring melalui katalog terstruktur, mekanisme keranjang belanja berbasis sesi, pemesanan dengan penguncian stok transaksional, serta panel manajemen internal bagi pemilik dan pegawai toko.',
            size_pt=11, first_line=420
        ))
        body.append(create_heading('3.2 Konsep, Fungsi, dan Sasaran Pengguna', level=2))
        body.append(create_p(
            'Konsep utama SeaSupply memisahkan antarmuka dan kewenangan berdasarkan peran pengguna melalui middleware kontrol akses toko (EnsureStoreRole). Sasaran pengguna dalam implementasi kode sumber terdiri atas tiga kelompok:',
            size_pt=11, first_line=420
        ))
        body.append(create_p('Pembeli (Buyer): Pengguna terautentikasi tanpa keanggotaan staf toko yang mengakses katalog produk, pencarian, keranjang belanja, checkout, unggah bukti pembayaran, riwayat pesanan, dan profil akun.', bullet=True, indent_left=300))
        body.append(create_p('Pemilik Usaha (Owner): Pengelola utama toko dengan peran "owner" pada tabel store_memberships yang mengelola katalog produk, pesanan, verifikasi pembayaran, pengeluaran operasional, akun pegawai beserta izin aksesnya, ringkasan Business Intelligence, cetak resi, dan prioritas pengiriman TOPSIS.', bullet=True, indent_left=300))
        body.append(create_p('Pegawai Usaha (Employee): Staf operasional dengan peran "employee" yang memantau antrean pesanan, memperbarui status pesanan, mencatat penjualan tunai langsung (quick sale), serta melihat daftar produk dan ringkasan kerja sesuai daftar izin (permissions).', bullet=True, indent_left=300))

        body.append(create_heading('3.3 Ruang Lingkup Sistem dan Dukungan bagi UMKM Olahan Laut', level=2))
        body.append(create_p(
            'Ruang lingkup SeaSupply mencakup autentikasi pengguna, pengelolaan toko dan keanggotaan staf, manajemen katalog produk olahan laut (rajungan, ikan kering, kerupuk ikan, dan kategori terkait), keranjang dan pemesanan, verifikasi pembayaran transfer bank maupun transaksi tunai luring, buku kas pengeluaran (es batu, garam, pengemasan, transportasi, lainnya), ringkasan finansial konsolidasi tiga UMKM Pademawu, dan perhitungan prioritas pengiriman pesanan dengan metode TOPSIS. Dalam membantu UMKM olahan laut, sistem menjaga agar stok berkurang otomatis saat checkout, pulih otomatis jika pesanan dibatalkan, serta membantu pemilik memutuskan urutan pengiriman komoditas basah berisiko rusak melalui peringkat TOPSIS.',
            size_pt=11, first_line=420
        ))

        # ==================== BAB IV. TUJUAN DAN MANFAAT ====================
        body.append(create_heading('BAB IV. TUJUAN DAN MANFAAT', level=1))
        body.append(create_heading('4.1 Tujuan Pengembangan Aplikasi', level=2))
        body.append(create_p('Menyediakan platform web terpadu untuk memasarkan produk olahan laut UMKM pesisir dan mengelola transaksi masuk secara terstruktur.', bullet=True, indent_left=300))
        body.append(create_p('Menjamin akurasi stok produk dan rekam transaksi daring maupun tunai luring dalam satu basis data relasional.', bullet=True, indent_left=300))
        body.append(create_p('Menyajikan ringkasan kinerja omzet, beban pengeluaran, dan pemeringkatan prioritas pengiriman pesanan berbasis kriteria objektif (TOPSIS).', bullet=True, indent_left=300))

        body.append(create_heading('4.2 Manfaat bagi Pelaku UMKM, Konsumen, dan Pengelola Sistem', level=2))
        body.append(create_p('Manfaat bagi Pelaku UMKM: Mengurangi kesalahan pencatatan manual, memisahkan pemasukan dan biaya operasional pesisir (es batu, garam, packing, transport), memantau omzet serta stok menipis, dan memperoleh rekomendasi urutan pengiriman produk mudah rusak.', bullet=True, indent_left=300))
        body.append(create_p('Manfaat bagi Konsumen: Memudahkan pencarian produk berdasarkan nama, deskripsi, kategori, atau nama toko; melihat ketersediaan stok sebelum memesan; melakukan checkout multi-item; dan mengunggah bukti pembayaran beserta memantau status pengiriman.', bullet=True, indent_left=300))
        body.append(create_p('Manfaat bagi Pengelola Sistem (Pemilik & Pegawai): Mengatur hak akses pegawai secara granular (orders.read, orders.update_status, products.read), mempercepat pencatatan transaksi di tempat (kasir luring), memverifikasi transfer, dan mencetak resi pengiriman langsung dari aplikasi.', bullet=True, indent_left=300))

        # ==================== BAB V. SPESIFIKASI TEKNIS APLIKASI ====================
        body.append(create_heading('BAB V. SPESIFIKASI TEKNIS APLIKASI', level=1))
        body.append(create_heading('5.1 Arsitektur Sistem dan Teknologi yang Digunakan', level=2))
        body.append(create_p(
            'SeaSupply dibangun menggunakan arsitektur Model-View-Controller (MVC) pada framework Laravel 12 yang dilengkapi Middleware otorisasi peran (EnsureStoreRole) dan Service Layer (TopsisService) untuk komputasi multikriteria. Berikut rincian teknis berdasarkan berkas composer.json, package.json, dan konfigurasi aktual repositori:',
            size_pt=11, first_line=420
        ))
        body.append(create_table(
            ['Aspek Teknis', 'Spesifikasi Aktual pada Kode Sumber'],
            [
                ['Arsitektur Sistem', 'MVC Laravel + Service Layer (TopsisService) + Middleware RBAC (EnsureStoreRole)'],
                ['Bahasa Pemrograman', 'PHP (^8.2 / dijalankan pada PHP 8.3), JavaScript (ES Module), HTML5, CSS3, SQL'],
                ['Framework & Pustaka UI', 'Laravel Framework (^12.0), Laravel Tinker (^2.10.1), Tailwind CSS (^4.0.0), Vite (^6.0.11), Axios (^1.7.4), Chart.js (CDN pada dashboard BI)'],
                ['Database', 'MySQL (Port 3306 sesuai phpunit.xml/.env); skema dikelola oleh 10 berkas migrasi Laravel'],
                ['Perangkat Lunak Pendukung', 'Laragon (Apache/Nginx, PHP, MySQL), Composer, Node.js & NPM, PHPUnit (^11.5.3), Laravel Pint (^1.13), Git']
            ],
            col_widths=[2700, 6300],
            alignments=['left', 'left']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('5.2 Struktur Direktori dan Komponen Backend / Frontend', level=2))
        body.append(create_p(
            'Struktur direktori aplikasi mengikuti konvensi Laravel 12 dengan pemetaan komponen utama pada Tabel 5.1.',
            size_pt=11, first_line=420
        ))
        body.append(create_table(
            ['Direktori / Berkas', 'Lapisan', 'Peran dan Isi Aktual dalam Sistem'],
            [
                ['app/Http/Controllers/', 'Backend', 'AuthController, CatalogController, CartController, OwnerController, EmployeeController, ProfileController.'],
                ['app/Http/Middleware/', 'Backend', 'EnsureStoreRole.php untuk membatasi rute berawalan /owner dan /employee berdasarkan peran aktif.'],
                ['app/Models/', 'Backend', '8 model Eloquent: User, Store, StoreMembership, Category, Product, Order, OrderItem, Expense.'],
                ['app/Services/', 'Backend', 'TopsisService.php berisi algoritma TOPSIS 6 tahap, estimasi jarak/ongkir/urgensi, serta data simulasi.'],
                ['database/migrations/ & seeders/', 'Backend', '10 berkas migrasi tabel + DatabaseSeeder dan SimulationSeeder (3 UMKM Pademawu).'],
                ['routes/web.php', 'Routing', 'Definisi rute publik (/ -> redirect /login), pembeli (/catalog, /cart, /profile), owner (/owner/*), dan employee (/employee/*).'],
                ['resources/views/', 'Frontend', 'Templat Blade terbagi atas layouts/ (buyer, owner, employee), auth/, catalog/, owner/, employee/, dan profile/.'],
                ['public/ & tests/Feature/', 'Aset & Uji', 'Hasil kompilasi Vite (public/build), serta 5 berkas feature test di tests/Feature/.']
            ],
            col_widths=[2500, 1400, 5100],
            alignments=['left', 'center', 'left']
        ))
        body.append(create_p('', space_after=80))

        # ==================== BAB VI. FITUR DAN FUNGSIONALITAS ====================
        body.append(create_heading('BAB VI. FITUR DAN FUNGSIONALITAS', level=1))
        body.append(create_p(
            'Seluruh fitur di bawah ini diuraikan semata-mata berdasarkan implementasi kode sumber aktual yang ditemukan pada controller, model, middleware, dan rute SeaSupply:',
            size_pt=11, first_line=420
        ))
        features = [
            ('1. Registrasi dan Login (AuthController):', 'Rute utama (/) memeriksa status autentikasi; pengguna yang belum masuk diarahkan ke halaman /login. Pengguna baru dapat mendaftar sebagai pembeli melalui /register (AuthController@register dengan validasi nama, email unik, password minimal 6 karakter + konfirmasi). Login diproteksi pembatasan percobaan throttle:5,1 dan mengarahkan pengguna otomatis berdasarkan StoreMembership aktif (owner -> /owner/dashboard, employee -> /employee/orders, selain itu -> /catalog). Tersedia pula rute 1-click demo login (/login/demo/{role}) untuk kebutuhan pengujian peran owner, employee, dan buyer.'),
            ('2. Manajemen Akun (ProfileController & OwnerController):', 'Pembeli terautentikasi dapat memperbarui nama lengkap, email unik, dan nomor telepon pada halaman /profile (ProfileController@edit dan @update). Untuk staf toko, Pemilik Usaha dapat menambah, mengubah peran/izin, dan menghapus keanggotaan pegawai pada /owner/employees. Catatan aktual: fitur ubah kata sandi mandiri, reset kata sandi (lupa password), dan verifikasi email belum diimplementasikan di dalam source code.'),
            ('3. Katalog Produk (CatalogController@index):', 'Menampilkan daftar produk aktif (is_active = true) pada rute /catalog beserta informasi nama produk, kategori, nama toko, lokasi toko, harga per satuan, jumlah stok, status ketersediaan, deskripsi, dan visual kartu produk.'),
            ('4. Kategori Produk (Category & Filter Katalog):', 'Tabel categories menyimpan daftar kategori beserta slug dan ikon. Pada /catalog, tersedia chip filter berdasarkan category_id/slug untuk menyaring tampilan produk sesuai kategori (termasuk opsi "Semua Produk").'),
            ('5. Detail Produk (CatalogController@show):', 'Rute /catalog/product/{id} menampilkan rincian lengkap satu produk aktif, toko penyedia, lokasi usaha, harga, satuan, sisa stok, dan tombol pemesanan atau penambahan ke keranjang.'),
            ('6. Pencarian Produk (CatalogController@index):', 'Parameter query search pada /catalog memfilter produk aktif dengan pencocokan LIKE terhadap kolom name dan description produk, nama kategori terkait, maupun nama toko UMKM.'),
            ('7. Keranjang Belanja (CartController):', 'Menyimpan keranjang belanja di dalam session pengguna pada rute /cart serta API sesi /cart/items (GET), /cart/add (POST), /cart/update/{productId} (PATCH), dan /cart/remove/{productId} (DELETE), lengkap dengan validasi stok tersedia.'),
            ('8. Pemesanan (CartController@checkout & CatalogController):', 'Pembeli terautentikasi dapat melakukan checkout multi-item (/cart/checkout) yang otomatis mengelompokkan item per store_id menjadi transaksi terpisah di dalam blok DB::transaction dengan lockForUpdate() untuk mencegah selisih stok, ataupun memesan langsung satu item via /catalog/order. Pembeli dapat melihat daftar pesanan pada /catalog/orders dan mengunggah bukti pembayaran gambar melalui /catalog/orders/{order}/upload-payment.'),
            ('9. Pengelolaan Produk (OwnerController & EmployeeController):', 'Pemilik Usaha memiliki akses penuh CRUD produk pada /owner/products termasuk unggah gambar ke disk public dan pembersihan input XSS menggunakan strip_tags serta penghapusan lunak (SoftDeletes). Pegawai Usaha hanya memiliki tampilan daftar produk baca-saja (read-only) pada /employee/products.'),
            ('10. Dashboard Admin / Pengelola Utama Sistem (Klarifikasi Peran Owner):', 'Klarifikasi aktual kode sumber: SeaSupply tidak mendefinisikan peran bernama "admin" secara terpisah. Peran pengelola tertinggi pada tingkat aplikasi adalah Pemilik Usaha (Owner) yang dilindungi middleware auth dan store.role:owner pada /owner/dashboard. Halaman ini memuat ringkasan statistik toko (produk aktif, pesanan masuk, total penjualan), tabel pesanan terbaru, serta panel Business Intelligence konsolidasi tiga UMKM (omzet Rp25.579.750 dan volume 101,07 kg pada dataset simulasi SimulationSeeder).'),
            ('11. Pengelolaan Transaksi (OwnerController, EmployeeController, TopsisService):', 'Pemilik dan Pegawai (sesuai izin permissions) dapat memperbarui status pesanan (pending, processing, shipped, completed, cancelled) dengan pemulihan stok otomatis saat pesanan berstatus cancelled. Tersedia pula verifikasi/penolakan bukti bayar (verifyPayment), kasir penjualan tunai langsung di tempat (/employee/orders/quick-sale dengan kode SS-POS-* dan transaction_type = offline_cash), cetak resi (/owner/orders/{orderCode}/receipt), buku kas pengeluaran operasional (/owner/expenses dengan kategori es_batu, garam, packing, transport, other), ringkasan finansial JSON (/owner/finance/summary), serta halaman prioritas pengiriman SPK TOPSIS (/owner/orders/spk-priority).')
        ]
        for title_f, desc_f in features:
            body.append(create_p(title_f, bold=True, size_pt=10.5, space_before=60, space_after=30))
            body.append(create_p(desc_f, size_pt=10.5, indent_left=240, space_after=60))

        # ==================== BAB VII. ALUR KERJA SISTEM ====================
        body.append(create_heading('BAB VII. ALUR KERJA SISTEM', level=1))
        body.append(create_p(
            'Alur kerja sistem pada SeaSupply berjalan mengikuti rute dan kontrol otorisasi aktual pada routes/web.php serta controller terkait:',
            size_pt=11, first_line=420
        ))
        flows = [
            ('7.1 Alur Registrasi dan Login:', 'Pengguna membuka rute root (/) -> sistem mengecek Auth::check() -> jika belum masuk diarahkan ke /login. Pengguna baru dapat membuka /register, mengisi nama, email, dan kata sandi, lalu masuk ke /catalog. Saat login melalui POST /login, sistem memverifikasi kredensial -> menghapus session intended URL -> memeriksa tabel store_memberships aktif -> Owner diarahkan ke /owner/dashboard, Employee ke /employee/orders, dan Buyer ke /catalog.'),
            ('7.2 Alur Pengguna Melihat Produk:', 'Pengguna pada /catalog dapat mengetik kata kunci di kolom pencarian (GET ?search=...) atau memilih chip kategori (GET ?category_id=...). Mengklik kartu produk membuka detail produk pada /catalog/product/{id}.'),
            ('7.3 Alur Penjual (Owner) Mengelola Produk:', 'Pemilik usaha membuka /owner/products -> menambah produk baru atau menyunting produk beserta foto/harga/stok -> sistem membersihkan tag HTML (XSS sanitization) -> menyimpan ke tabel products -> produk langsung aktif pada katalog pembeli.'),
            ('7.4 Alur Konsumen Melakukan Pemesanan:', 'Pembeli menambahkan produk ke keranjang (/cart/add) -> membuka /cart -> mengisi data penerima (nama, telepon, alamat kirim, catatan) dan mengirim checkout (POST /cart/checkout) -> sistem melakukan transaksi atomik DB::transaction + lockForUpdate(), mengurangi stock_quantity, membuat record pada orders & order_items, dan mengosongkan keranjang -> pembeli mengunggah bukti transfer pada /catalog/orders.'),
            ('7.5 Alur Pengelola (Owner & Pegawai) Mengelola Sistem:', 'Pegawai/Owner memeriksa pesanan masuk -> memverifikasi bukti pembayaran -> memproses pengiriman atau mencatat transaksi langsung via kasir luring (/employee/orders/quick-sale) -> Owner mencatat pengeluaran operasional di /owner/expenses, memantau dashboard BI pada /owner/dashboard & /owner/finance, mencetak resi (/owner/orders/{orderCode}/receipt), serta memeriksa urutan pengiriman prioritas pada /owner/orders/spk-priority.')
        ]
        for tf, df in flows:
            body.append(create_p(tf, bold=True, size_pt=10.5, space_before=60, space_after=30))
            body.append(create_p(df, size_pt=10.5, indent_left=240, space_after=60))

        body.append(create_heading('7.6 Flowchart Proses Utama Sistem SeaSupply', level=2))
        body.append(create_image_p('rId10', 1100, 820, 101, 'Flowchart_Sistem_SeaSupply'))
        body.append(create_p('Gambar 7.1 Flowchart Alur Kerja Utama Sistem Aplikasi Web SeaSupply (Autentikasi RBAC, Pembeli, Pegawai, dan Pemilik Usaha)', bold=True, italic=True, size_pt=9.5, align='center', space_after=100))

        # ==================== BAB VIII. DOKUMENTASI TAMPILAN APLIKASI ====================
        body.append(create_heading('BAB VIII. DOKUMENTASI TAMPILAN APLIKASI', level=1))
        body.append(create_p(
            'Sesuai ketentuan dokumentasi faktual, tangkapan layar pada bab ini harus berasal dari aplikasi yang berjalan secara nyata. Karena berkas screenshot antarmuka versi terbaru belum dilampirkan di folder proyek saat penyusunan naskah ini, disediakan penanda tempat gambar terstruktur beserta keterangan rute yang harus diambil:',
            size_pt=11, first_line=420
        ))
        screens = [
            ('8.1 Halaman Utama dan Registrasi/Login', '/ (redirect ke /login) serta /register', 'Menampilkan penguncian akses awal pada form login (email, kata sandi, 1-click demo login) dan form registrasi pembeli baru.'),
            ('8.2 Halaman Katalog Produk dan Pencarian', '/catalog', 'Menampilkan daftar produk UMKM, kotak pencarian produk (search), chip filter kategori, dan tautan navigasi pembeli.'),
            ('8.3 Halaman Detail Produk', '/catalog/product/{id}', 'Menampilkan informasi grade, nama UMKM, harga, satuan, sisa stok, deskripsi, dan tombol tambah ke keranjang.'),
            ('8.4 Halaman Keranjang Belanja', '/cart', 'Menampilkan item keranjang berbasis session, pengubah kuantitas, subtotal, dan formulir pengiriman checkout.'),
            ('8.5 Halaman Pemesanan dan Unggah Bukti Bayar', '/catalog/orders', 'Menampilkan riwayat pesanan pembeli beserta status (pending, processing, shipped, completed, cancelled) dan form unggah bukti transfer.'),
            ('8.6 Dashboard Penjual / Operasional Toko', '/owner/products dan /employee/orders', 'Menampilkan manajemen katalog produk oleh Owner serta daftar antrean pesanan dan kasir penjualan tunai langsung oleh Pegawai.'),
            ('8.7 Dashboard Administrator (Panel Pemilik Usaha / Owner)', '/owner/dashboard, /owner/finance, dan /owner/orders/spk-priority', 'Menampilkan kartu KPI BI (omzet konsolidasi, volume, laba bersih), grafik Chart.js, buku kas pengeluaran, serta tabel peringkat SPK TOPSIS.')
        ]
        for s_title, s_route, s_desc in screens:
            body.append(create_heading(s_title, level=2))
            body.append(create_callout_box(
                f'[PENANDA TEMPAT SCREENSHOT — Rute Aktual: {s_route}]',
                [
                    f'Keterangan Screenshot yang Harus Ditambahkan: {s_desc}',
                    'Sumber Pengambilan: Jalankan server Laravel (php artisan serve / Laragon), ambil screenshot asli layar browser tanpa rekayasa ilustrasi, lalu tempelkan di kotak ini.'
                ],
                fill='FFFBEB', border_color='D97706'
            ))
            body.append(create_p('', space_after=50))

        # ==================== BAB IX. KEUNGGULAN DAN KARAKTERISTIK CIPTAAN ====================
        body.append(create_heading('BAB IX. KEUNGGULAN DAN KARAKTERISTIK CIPTAAN', level=1))
        body.append(create_p('Fokus pada UMKM Olahan Laut: Dirancang menyesuaikan karakteristik produk pesisir (perbandingan komoditas rajungan basah berumur simpan pendek terhadap ikan kering dan kerupuk ikan tahan lama, beserta pencatatan biaya operasional khusus seperti es batu dan garam).', bullet=True, indent_left=300))
        body.append(create_p('Karakteristik Marketplace Multi-Toko & Multi-Peran: Satu instalasi sistem dapat menaungi banyak toko UMKM (sebagaimana diuji pada 3 UMKM Pademawu di SimulationSeeder) sekaligus mengelompokkan item checkout per toko secara otomatis.', bullet=True, indent_left=300))
        body.append(create_p('Keunggulan Fungsional yang Terbukti pada Kode Sumber: (a) penguncian stok dengan lockForUpdate() di dalam DB::transaction agar tidak terjadi kelebihan jual; (b) pemulihan stok otomatis saat pesanan dibatalkan; (c) integrasi transaksi online dan penjualan langsung tunai (offline_cash) dalam satu inventori; (d) pencatatan buku kas operasional (Expense); dan (e) layanan komputasi TOPSIS (TopsisService) 4 kriteria yang memprioritaskan pengiriman komoditas rajungan segar DO-001 (Vi = 0,9682) di atas kerupuk ikan DO-004 (Vi = 0,0523).', bullet=True, indent_left=300))
        body.append(create_p('Nilai Tambah Dibandingkan Proses Konvensional: Menggantikan buku kas tulis tangan dan pesanan WhatsApp yang terpencar dengan pencatatan digital terpusat, mempercepat penyusunan laporan omzet dan estimasi laba bersih, serta meminimalkan subjektivitas dalam penjadwalan pengiriman barang.', bullet=True, indent_left=300))

        # ==================== BAB X. STATUS PENGEMBANGAN DAN PENGUJIAN ====================
        body.append(create_heading('BAB X. STATUS PENGEMBANGAN DAN PENGUJIAN', level=1))
        body.append(create_heading('10.1 Tahapan Pengembangan dan Status Implementasi Fitur', level=2))
        body.append(create_p(
            'Pengembangan dilakukan secara bertahap meliputi: tahap fondasi & katalog pembeli, tahap perluasan penjual/keranjang/buku kas/kasir luring, serta tahap integrasi data simulasi 3 UMKM, dashboard Business Intelligence, cetak resi, SPK TOPSIS, dan penguncian gerbang login awal. Status implementasi aktual dirangkum pada Tabel 10.1.',
            size_pt=11, first_line=420
        ))
        body.append(create_table(
            ['Modul / Fitur Sistem', 'Status Implementasi Aktual di Source Code'],
            [
                ['Autentikasi Login/Register, Penguncian Rute /, & RBAC Owner/Employee', 'Sudah Diimplementasikan (routes/web.php, AuthController, EnsureStoreRole)'],
                ['Profil Pembeli (Nama, Email, Telepon)', 'Sudah Diimplementasikan (ProfileController); ubah/reset password belum tersedia'],
                ['Katalog, Kategori, Detail Produk, Pencarian, & Keranjang Sesi', 'Sudah Diimplementasikan (CatalogController, CartController)'],
                ['Checkout Transaksional, Upload & Verifikasi Bukti Bayar, Cetak Resi', 'Sudah Diimplementasikan (CartController, CatalogController, OwnerController)'],
                ['Kasir Penjualan Luring (Quick Sale) & Buku Kas Operasional (FR-10)', 'Sudah Diimplementasikan (EmployeeController@storeQuickSale, Expense)'],
                ['Dashboard Business Intelligence & SPK Pengiriman Metode TOPSIS', 'Sudah Diimplementasikan (OwnerController@dashboard/@financialSummary/@spkPriority, TopsisService)'],
                ['Peramalan Permintaan Time Series Forecasting Otomatis', 'Belum Diimplementasikan sebagai fungsi kode aktif (direncanakan untuk pengembangan lanjutan)']
            ],
            col_widths=[4500, 4500],
            alignments=['left', 'left']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('10.2 Metode, Hasil Pengujian Aktual, serta Kendala dan Perbaikan', level=2))
        body.append(create_p(
            'Metode pengujian yang telah tersedia di repositori berupa Pengujian Fitur Terotomatisasi (PHPUnit Feature Testing) menggunakan 5 berkas uji pada tests/Feature/ serta validasi numerik metode TOPSIS terhadap 5 sampel pesanan resmi (DO-001 s/d DO-005). Berdasarkan eksekusi langsung perintah pengujian PHPUnit terhadap basis data SQLite in-memory pada penyusunan dokumen ini, tercatat hasil aktual berikut:',
            size_pt=11, first_line=420
        ))
        body.append(create_p('LelyWeek3FeaturesTest (4 skenario) & SherlyWeek3FeaturesTest (4 skenario): LULUS seluruhnya — 8 skenario passed (74 asersi) mencakup verifikasi SimulationSeeder 3 UMKM (omzet Rp25.579.750; 101,07 kg), perhitungan matriks TopsisService (DO-001 Vi = 0,9682), endpoint /owner/orders/spk-priority, endpoint /owner/finance/summary, rendering BI dashboard/finance, dan template cetak resi.', bullet=True, indent_left=300))
        body.append(create_p('Dev2FeaturesTest (4 skenario) & Dev3FeaturesTest (19 skenario): GAGAL pada lingkungan SQLite in-memory karena kendala konfigurasi kode pengujian lama—yakni Dev2FeaturesTest belum memakai trait RefreshDatabase sehingga tabel tidak termigrasi pada basis data uji baru, sedangkan Dev3FeaturesTest menyisipkan category_id => null padahal skema migrasi tabel products menetapkan kolom category_id bersifat wajib (NOT NULL).', bullet=True, indent_left=300))
        body.append(create_p('Pengujian Pengguna Akhir (UAT / System Usability Scale): Belum dilaksanakan dan belum ada datanya pada repositori; perbaikan yang sudah diterapkan di sisi aplikasi meliputi penghapusan url.intended saat login serta penguncian rute / agar selalu meminta login terlebih dahulu.', bullet=True, indent_left=300))

        # ==================== BAB XI. PERNYATAAN KEASLIAN CIPTAAN ====================
        body.append(create_heading('BAB XI. PERNYATAAN KEASLIAN CIPTAAN', level=1, page_break_before=True))
        body.append(create_p('SURAT PERNYATAAN KEASLIAN KARYA CIPTA PROGRAM KOMPUTER', bold=True, size_pt=11.5, align='center', space_after=140, color='123B4A'))
        body.append(create_p(
            'Kami yang bertanda tangan di bawah ini, selaku Tim Pencipta Program Komputer berjudul "SeaSupply" dari Program Studi Teknik Informatika, Fakultas Teknik, Universitas Islam Madura, dengan ini menyatakan dengan sesungguhnya bahwa:',
            size_pt=11, first_line=420
        ))
        body.append(create_p('1. Karya cipta Program Komputer "SeaSupply" merupakan hasil pengembangan orisinal tim kami sesuai pembagian peran masing-masing dan bukan merupakan hasil penjiplakan atau pelanggaran hak cipta milik pihak lain.', indent_left=240, space_after=50))
        body.append(create_p('2. Seluruh komponen pihak ketiga berupa framework dan pustaka sumber terbuka (Laravel, Tailwind CSS, Vite, Axios, Chart.js) digunakan sesuai ketentuan lisensi masing-masing.', indent_left=240, space_after=50))
        body.append(create_p('3. Apabila di kemudian hari terbukti terdapat tuntutan hukum atas ketidaksesuaian keaslian ciptaan ini, kami bersedia bertanggung jawab sesuai kesepakatan kelompok dan ketentuan peraturan perundang-undangan yang berlaku.', indent_left=240, space_after=120))
        body.append(create_p('Pamekasan, ....... Desember 2026', align='right', space_after=120))
        body.append(create_table(
            ['No', 'Nama Pencipta', 'NIM / Identitas', 'Tanda Tangan'],
            [
                ['1', 'Ica Apriliani Krisna Dewi', '[Isi NIM]', '.....................'],
                ['2', 'Sherly Putriyati', '[Isi NIM]', '.....................'],
                ['3', 'Iftahul Lailyana W', '[Isi NIM]', '.....................'],
                ['4', 'Nur Indah Qomariyah', '[Isi NIM]', '.....................'],
                ['5', 'Fatimatus Zahroh', '[Isi NIM]', '.....................'],
                ['6', 'Siti Kholifah Noviyanti', '[Isi NIM]', '.....................']
            ],
            col_widths=[600, 3400, 2200, 2800],
            alignments=['center', 'left', 'center', 'center']
        ))
        body.append(create_p('', space_after=80))

        # ==================== BAB XII. LAMPIRAN ====================
        body.append(create_heading('BAB XII. LAMPIRAN', level=1, page_break_before=True))

        body.append(create_heading('Lampiran 1. Daftar Kelengkapan Screenshot Aplikasi', level=2))
        body.append(create_p(
            'Melengkapi penanda pada Bab VIII setelah aplikasi dijalankan di browser: (1) Halaman Login (/login), (2) Halaman Register (/register), (3) Halaman Katalog & Pencarian (/catalog), (4) Halaman Detail Produk (/catalog/product/{id}), (5) Halaman Keranjang (/cart), (6) Halaman Riwayat Pemesanan & Upload Bukti (/catalog/orders), (7) Halaman Pegawai & Kasir Luring (/employee/orders), serta (8) Dashboard BI Owner, Buku Kas, dan Tabel TOPSIS (/owner/dashboard, /owner/expenses, /owner/orders/spk-priority).',
            size_pt=10.5, space_after=80
        ))

        body.append(create_heading('Lampiran 2. Diagram Use Case Sistem SeaSupply', level=2))
        body.append(create_image_p('rId11', 1100, 740, 102, 'UseCase_SeaSupply'))
        body.append(create_p('Gambar L2. Diagram Use Case Aplikasi Web SeaSupply (Aktor Pembeli, Pegawai Usaha, dan Pemilik Usaha)', bold=True, italic=True, size_pt=9.5, align='center', space_after=100))

        body.append(create_heading('Lampiran 3. Flowchart Alur Algoritma SPK Metode TOPSIS (TopsisService.php)', level=2))
        body.append(create_image_p('rId12', 1040, 560, 103, 'Flowchart_TOPSIS_SeaSupply'))
        body.append(create_p('Gambar L3. Flowchart 6 Tahap Komputasi SPK Metode TOPSIS dan Klasifikasi Prioritas Pengiriman', bold=True, italic=True, size_pt=9.5, align='center', space_after=100))

        body.append(create_heading('Lampiran 4. Entity-Relationship Diagram (ERD) Basis Data', level=2))
        body.append(create_image_p('rId13', 1160, 770, 104, 'ERD_Database_SeaSupply'))
        body.append(create_p('Gambar L4. Entity-Relationship Diagram (ERD) Delapan Tabel Bisnis Utama SeaSupply', bold=True, italic=True, size_pt=9.5, align='center', space_after=100))

        body.append(create_heading('Lampiran 5. Struktur Basis Data Aktual (Dari 10 Berkas Migrasi)', level=2))
        body.append(create_table(
            ['Nama Tabel', 'Kolom Utama & Kunci Relasi Aktual'],
            [
                ['users', 'id (PK), name, email (UNIQUE), phone (nullable, 30), email_verified_at, password, remember_token, timestamps'],
                ['stores', 'id (PK), name, description, location_label, is_active, timestamps'],
                ['store_memberships', 'id (PK), store_id (FK->stores), user_id (FK->users), role (owner|employee), status, permissions (JSON), unique(store_id,user_id)'],
                ['categories', 'id (PK), name, slug (UNIQUE), icon, is_active, timestamps'],
                ['products', 'id (PK), store_id (FK), category_id (FK NOT NULL), name, description, price, unit, stock_quantity, image_url, emoji, gradient, is_active, softDeletes'],
                ['orders', 'id (PK), order_code (UNIQUE), store_id (FK), buyer_user_id (FK nullable), status, subtotal, recipient_name, recipient_phone, delivery_address, buyer_note, payment_proof, transaction_type (online|offline_cash)'],
                ['order_items', 'id (PK), order_id (FK->orders), product_id (FK->products nullable), product_name_snapshot, unit_price_snapshot, unit_snapshot, quantity, line_total'],
                ['expenses', 'id (PK), store_id (FK->stores), title, category, amount, date, notes, created_by (FK->users), timestamps'],
                ['Tabel Sistem Laravel', 'password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs (bawaan framework Laravel 12)']
            ],
            col_widths=[2300, 6700],
            alignments=['left', 'left']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('Lampiran 6. Dokumentasi Teknis Source Code Inti', level=2))
        body.append(create_callout_box(
            'Berkas: routes/web.php (Penguncian Rute Awal / ke Login & Pembatasan RBAC)',
            read_snippet(r'routes\web.php', 11, 37) + ['    ...'] + read_snippet(r'routes\web.php', 71, 106),
            is_code=True
        ))
        body.append(create_p('', space_after=60))
        body.append(create_callout_box(
            'Berkas: app/Services/TopsisService.php (Kriteria, Normalisasi, & Penetapan Nilai Preferensi Vi)',
            read_snippet(r'app\Services\TopsisService.php', 16, 47) + ['    ...'] + read_snippet(r'app\Services\TopsisService.php', 152, 173),
            is_code=True
        ))
        body.append(create_p('', space_after=60))
        body.append(create_callout_box(
            'Berkas: app/Http/Controllers/OwnerController.php (Agregasi Keuangan Konsolidasi & SPK TOPSIS)',
            read_snippet(r'app\Http\Controllers\OwnerController.php', 762, 830),
            is_code=True
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('Lampiran 7. Identitas Lengkap Tim Pencipta (Kelengkapan Berkas DJKI)', level=2))
        body.append(create_table(
            ['No', 'Nama Lengkap Pencipta', 'NIM / NIK KTP', 'Peran Pengembangan', 'Alamat Domisili & Email'],
            [
                ['1', 'Ica Apriliani Krisna Dewi', '[Diisi saat daftar]', 'Project Owner / Koordinator Proyek', '[Diisi alamat KTP & email]'],
                ['2', 'Sherly Putriyati', '[Diisi saat daftar]', 'Frontend Blade, Tailwind, Chart.js & Nota', '[Diisi alamat KTP & email]'],
                ['3', 'Iftahul Lailyana W', '[Diisi saat daftar]', 'Backend Laravel, RBAC, Seeder & TOPSIS Service', '[Diisi alamat KTP & email]'],
                ['4', 'Nur Indah Qomariyah', '[Diisi saat daftar]', 'Data 3 UMKM, Perhitungan TOPSIS & Analitik', '[Diisi alamat KTP & email]'],
                ['5', 'Fatimatus Zahroh', '[Diisi saat daftar]', 'Dokumentasi HKI & Kelengkapan Berkas DJKI', '[Diisi alamat KTP & email]'],
                ['6', 'Siti Kholifah Noviyanti', '[Diisi saat daftar]', 'Penyusunan Artikel Ilmiah & Publikasi', '[Diisi alamat KTP & email]']
            ],
            col_widths=[500, 2200, 1600, 2500, 2200],
            alignments=['center', 'left', 'left', 'left', 'left']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('Lampiran 8. Bukti Pendukung Pengembangan Aplikasi', level=2))
        body.append(create_p('1. Berkas Seeder Data Simulasi: database/seeders/DatabaseSeeder.php dan database/seeders/SimulationSeeder.php (mengisi 3 UMKM Pademawu, 13 produk olahan laut, total omzet simulasi Rp25.579.750, dan volume 101,07 kg).', indent_left=240, space_after=40))
        body.append(create_p('2. Data Validasi TOPSIS (TopsisService::getIndahSimulationData): 5 sampel pengiriman (DO-001 s/d DO-005) dengan hasil DO-001 (Vi = 0,9682, Tinggi), DO-003 (0,6275, Sedang), DO-005 (0,5848, Sedang), DO-002 (0,3916, Normal), DO-004 (0,0523, Normal).', indent_left=240, space_after=40))
        body.append(create_p('3. Berkas Pengujian PHPUnit: LelyWeek3FeaturesTest.php (4/4 Lulus), SherlyWeek3FeaturesTest.php (4/4 Lulus — total 8 passed, 74 assertions pada SQLite in-memory), beserta berkas uji Dev2FeaturesTest.php dan Dev3FeaturesTest.php.', indent_left=240, space_after=60))

        body.append(sectPr)
        modified_xml = ET.tostring(tree, encoding='utf-8', xml_declaration=True)

    diag_dir = r'd:\ProjectLaravel\SeaSupply\diagrams'
    media_map = [
        ('rId10', 'media/flowchart_sistem.png', os.path.join(diag_dir, 'flowchart_sistem.png')),
        ('rId11', 'media/usecase_diagram.png', os.path.join(diag_dir, 'usecase_diagram.png')),
        ('rId12', 'media/flowchart_topsis.png', os.path.join(diag_dir, 'flowchart_topsis.png')),
        ('rId13', 'media/erd_database.png', os.path.join(diag_dir, 'erd_database.png')),
    ]

    with zipfile.ZipFile(template_path, 'r') as zin:
        rels_root = ET.fromstring(zin.read('word/_rels/document.xml.rels'))
        img_type = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image'
        for rid, target_rel, _ in media_map:
            rel_el = ET.Element(f'{{{REL_NS}}}Relationship')
            rel_el.attrib['Id'] = rid
            rel_el.attrib['Type'] = img_type
            rel_el.attrib['Target'] = target_rel
            rels_root.append(rel_el)
        ET.register_namespace('', REL_NS)
        modified_rels = ET.tostring(rels_root, encoding='utf-8', xml_declaration=True)

        with zipfile.ZipFile(output_temp, 'w', compression=zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                if item.filename == 'word/document.xml':
                    zout.writestr(item.filename, modified_xml)
                elif item.filename == 'word/_rels/document.xml.rels':
                    zout.writestr(item.filename, modified_rels)
                else:
                    zout.writestr(item.filename, zin.read(item.filename))
            for _, target_rel, disk_path in media_map:
                zout.write(disk_path, f'word/{target_rel}')

    target_1 = r'D:\tgs smstr 5\teknopeunerhip\Dokumentasi_HKI_SeaSupply_Final.docx'
    target_1_fallback = r'D:\tgs smstr 5\teknopeunerhip\Dokumentasi_HKI_SeaSupply_Final_v2.docx'
    target_2 = r'D:\ProjectLaravel\SeaSupply\Dokumentasi_HKI_SeaSupply_Final.docx'

    shutil.copyfile(output_temp, target_2)
    try:
        shutil.copyfile(output_temp, target_1)
        written_t1 = target_1
    except PermissionError:
        shutil.copyfile(output_temp, target_1_fallback)
        written_t1 = target_1_fallback
        print('WARNING: target_1 locked (open in Word); wrote fallback:', target_1_fallback)

    os.remove(output_temp)
    print('Successfully generated HKI DOCX (12-Chapter Structure):')
    print('1.', written_t1)
    print('2.', target_2)


if __name__ == '__main__':
    build_hki()
