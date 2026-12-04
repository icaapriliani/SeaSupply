import zipfile
import os
import shutil
import xml.etree.ElementTree as ET

W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
ET.register_namespace('w', W)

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
             space_before=0, space_after=100, line=276, indent_left=0,
             first_line=0, hanging=0, bullet=False, color=None, keep_next=False):
    p = ET.Element(f'{{{W}}}p')
    pPr = ET.SubElement(p, f'{{{W}}}pPr')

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
        r.append(make_rPr(size_half_pt=int(size_pt * 2), bold=bold, italic=italic, color=color))
        t = ET.SubElement(r, f'{{{W}}}t')
        t.attrib['{http://www.w3.org/XML/1998/namespace}space'] = 'preserve'
        t.text = ('•  ' + text) if bullet else text

    return p

def create_mixed_p(runs, align='both', space_before=0, space_after=100, line=276,
                   indent_left=0, first_line=0, hanging=0, keep_next=False):
    """runs: list of dicts {text, bold?, italic?, size_pt?, color?}"""
    p = ET.Element(f'{{{W}}}p')
    pPr = ET.SubElement(p, f'{{{W}}}pPr')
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
    for r_spec in runs:
        r = ET.SubElement(p, f'{{{W}}}r')
        r.append(make_rPr(
            size_half_pt=int(r_spec.get('size_pt', 11) * 2),
            bold=r_spec.get('bold', False),
            italic=r_spec.get('italic', False),
            color=r_spec.get('color', None)
        ))
        t = ET.SubElement(r, f'{{{W}}}t')
        t.attrib['{http://www.w3.org/XML/1998/namespace}space'] = 'preserve'
        t.text = r_spec['text']
    return p

def create_heading(text, level=1):
    if level == 1:
        return create_p(text, bold=True, size_pt=12, align='left',
                        space_before=240, space_after=100, color='123B4A', keep_next=True)
    else:
        return create_p(text, bold=True, size_pt=11, align='left',
                        space_before=160, space_after=80, color='123B4A', keep_next=True)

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

def build_article():
    template_path = r'D:\tgs smstr 5\teknopeunerhip\uts.docx'
    output_temp = r'D:\ProjectLaravel\SeaSupply\temp_article.docx'

    with zipfile.ZipFile(template_path, 'r') as zin:
        tree = ET.fromstring(zin.read('word/document.xml'))
        body = tree.find(f'{{{W}}}body')
        children = list(body)
        sectPr = children[-1]
        for c in children:
            body.remove(c)

        # Page setup margins: 2.5cm (~1417 twips)
        pgMar = sectPr.find(f'{{{W}}}pgMar')
        if pgMar is not None:
            pgMar.attrib[f'{{{W}}}top'] = '1417'
            pgMar.attrib[f'{{{W}}}bottom'] = '1417'
            pgMar.attrib[f'{{{W}}}left'] = '1417'
            pgMar.attrib[f'{{{W}}}right'] = '1417'

        # ==================== HEADER / JUDUL ARTIKEL ====================
        body.append(create_p(
            'SEASUPPLY: PLATFORM E-BUSINESS RANTAI PASOK OLAHAN LAUT TERINTEGRASI DASHBOARD BUSINESS INTELLIGENCE, TIME SERIES FORECASTING, DAN METODE TOPSIS',
            bold=True, size_pt=14, align='center', space_before=0, space_after=160, line=276, color='123B4A'
        ))

        body.append(create_p(
            'Ica Apriliani Krisna Dewi¹, Sherly Putriyati², Iftahul Lailyana W³, Nur Indah Qomariyah⁴, Fatimatus Zahroh⁵, Siti Kholifah Noviyanti⁶, Aang Kisnu Darmawan⁷',
            bold=True, size_pt=10.5, align='center', space_before=0, space_after=60, line=240
        ))
        body.append(create_p(
            'Program Studi Teknik Informatika, Fakultas Teknik, Universitas Islam Madura, Pamekasan, Indonesia',
            italic=True, size_pt=10, align='center', space_before=0, space_after=40, line=240
        ))
        body.append(create_p(
            '¹⁻⁶Mahasiswa Teknik Informatika (Kelas TI C); ⁷Dosen Pembimbing Mata Kuliah Technopreneurship',
            size_pt=9.5, align='center', space_before=0, space_after=180, line=240, color='475569'
        ))

        # ==================== ABSTRAK INDONESIA ====================
        body.append(create_p('ABSTRAK', bold=True, size_pt=11, align='center', space_before=80, space_after=80, color='123B4A'))
        body.append(create_p(
            'Usaha Mikro, Kecil, dan Menengah (UMKM) sektor pengolahan hasil laut di wilayah pesisir Pademawu, Kabupaten Pamekasan, Madura menghadapi permasalahan operasional berupa ketergantungan pada pencatatan buku kas manual, pemesanan konvensional yang tidak terstruktur, keterbatasan visibilitas persediaan, serta tingginya risiko penurunan mutu akibat ketiadaan penentuan prioritas distribusi pengiriman. Penelitian dan pengembangan proyek ini bertujuan merancang dan mengimplementasikan SeaSupply, yakni platform e-Business rantai pasok olahan laut berbasis web yang terintegrasi dengan dashboard Business Intelligence (BI), rancangan peramalan permintaan Time Series Forecasting (Business Analytics/BA), dan Sistem Pendukung Keputusan (SPK) penentuan prioritas pengiriman menggunakan metode Technique for Order of Preference by Similarity to Ideal Solution (TOPSIS). Sistem dikembangkan menggunakan pendekatan bertahap Software Development Life Cycle (SDLC) di atas arsitektur Laravel 12 (PHP 8.3), basis data relasional MySQL dengan 12 tabel terelasi, antarmuka Blade–Tailwind CSS, serta pengamanan kontrol akses berbasis peran (Role-Based Access Control/RBAC) untuk tiga pengguna utama: Pembeli, Pemilik Usaha (Owner), dan Pegawai. Hasil implementasi mencakup modul katalog olahan laut, keranjang belanja multi-item, unggah bukti pembayaran, kasir transaksi luring (offline cash sale), buku kas pengeluaran operasional UMKM, visualisasi KPI dashboard BI konsolidasi tiga UMKM (total omzet Rp25.579.750 dan volume 101,07 kg), serta layanan komputasi SPK TOPSIS berbasis empat kriteria (biaya pengiriman, jarak, kuantitas pesanan, dan tingkat urgensi kesegaran produk). Validasi matematis TOPSIS pada lima sampel pesanan dari Pademawu menuju Pamekasan (8 km) dan Sumenep (55 km) menghasilkan peringkat prioritas pertama pada pesanan rajungan segar DO-001 dengan nilai preferensi tertinggi Vi = 0,9682, selaras dengan kebutuhan menjaga ketahanan mutu produk basah. Pengujian fungsional terotomatisasi (automated feature testing) menunjukkan delapan skenario utama modul analitik, dashboard BI, seeder simulasi, dan SPK TOPSIS lulus 100% (74 asersi).',
            size_pt=10, align='both', space_after=80, line=240
        ))
        body.append(create_mixed_p([
            {'text': 'Kata Kunci: ', 'bold': True, 'size_pt': 10},
            {'text': 'e-Business; UMKM Olahan Laut; Business Intelligence; Time Series Forecasting; TOPSIS; SeaSupply.', 'italic': True, 'size_pt': 10}
        ], space_after=160, line=240))

        # ==================== ABSTRACT ENGLISH ====================
        body.append(create_p('ABSTRACT', bold=True, size_pt=11, align='center', space_before=40, space_after=80, color='123B4A'))
        body.append(create_p(
            'Micro, Small, and Medium Enterprises (MSMEs) in the seafood processing sector in the coastal area of Pademawu, Pamekasan Regency, Madura face operational challenges including reliance on manual cashbook recording, unstructured conventional ordering, limited inventory visibility, and high spoilage risks due to the absence of delivery prioritization. This study designs and implements SeaSupply, a web-based seafood supply chain e-Business platform integrated with a Business Intelligence (BI) dashboard, a Time Series Forecasting framework (Business Analytics/BA), and a Decision Support System (DSS) for delivery dispatching prioritization using the Technique for Order of Preference by Similarity to Ideal Solution (TOPSIS). Developed through a phased Software Development Life Cycle (SDLC) utilizing Laravel 12 (PHP 8.3), a 12-table relational MySQL database, Blade–Tailwind CSS, and Role-Based Access Control (RBAC) across three user roles (Buyer, Owner, and Employee), the platform delivers dynamic seafood catalogs, multi-item shopping carts, payment proof verification, offline cash-sale recording, an operational expense ledger, consolidated BI KPI visualizations across three local MSMEs (total revenue of IDR 25,579,750 and 101.07 kg volume), and automated TOPSIS dispatching computation across four criteria (shipping cost, distance, order weight, and product perishability urgency). Mathematical validation across five delivery samples from Pademawu to Pamekasan (8 km) and Sumenep (55 km) places fresh crab order DO-001 at first priority with a preference score of Vi = 0.9682, aligning with freshness preservation requirements. Automated feature testing across eight core scenarios covering BI aggregation, simulation seeding, dashboard rendering, and TOPSIS ranking achieved a 100% pass rate (74 assertions).',
            italic=True, size_pt=10, align='both', space_after=80, line=240
        ))
        body.append(create_mixed_p([
            {'text': 'Keywords: ', 'bold': True, 'italic': True, 'size_pt': 10},
            {'text': 'e-Business; Seafood MSMEs; Business Intelligence; Time Series Forecasting; TOPSIS; SeaSupply.', 'italic': True, 'size_pt': 10}
        ], space_after=200, line=240))

        # ==================== 1. PENDAHULUAN ====================
        body.append(create_heading('1. PENDAHULUAN', level=1))
        body.append(create_p(
            'Sektor kelautan dan perikanan memiliki peran strategis dalam perekonomian nasional Indonesia, baik dalam penyediaan pangan bergizi, penyerapan tenaga kerja pesisir, maupun peningkatan nilai tambah melalui hilirisasi produk olahan laut. Namun demikian, kontribusi ekonomi sektor perikanan terhadap kesejahteraan pelaku usaha kerap terhambat oleh rantai distribusi yang panjang, keterbatasan akses pasar digital, asimetri informasi antaraktor rantai pasok, dan pengelolaan usaha yang masih konvensional (Muninggar et al., 2021; Silaban et al., 2024; Yapanto, 2025). Pada tingkat Usaha Mikro, Kecil, dan Menengah (UMKM) pengolah hasil laut, ketergantungan pada pencatatan manual dan intuisi dalam pengambilan keputusan operasional menyebabkan pelaku usaha rentan mengalami ketidakseimbangan antara permintaan pasar dan ketersediaan stok serta kesulitan memperluas jangkauan pemasaran (Aisyah et al., 2025; Oktaviani et al., 2026; Syamsari et al., 2022).',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Kondisi empiris tersebut ditemukan secara nyata berdasarkan observasi lapangan dan studi dokumentasi terhadap tiga pelaku UMKM pengolah hasil laut di wilayah pesisir Pademawu, Kabupaten Pamekasan, Madura—yaitu usaha pengolahan rajungan (Hj. Abdul Aziz), usaha ikan kering (Bapak Ismak), dan usaha kerupuk ikan (Bapak Munir). Ketiga UMKM tersebut memiliki karakteristik operasional yang berbeda namun menghadapi persoalan yang serupa: pencatatan transaksi masih menggunakan buku kas tulis tangan dan nota manual, pemesanan pelanggan melalui pesan singkat sering tercecer tanpa informasi ketersediaan stok secara langsung (real-time), serta penentuan jadwal pengiriman surat jalan belum mempertimbangkan urgensi daya simpan komoditas secara terukur. Padahal, produk hasil laut memiliki sifat mudah rusak (perishable) sehingga keterlambatan distribusi, kapasitas angkut yang tidak proporsional, dan ketidaktepatan manajemen rantai dingin menjadi pemicu utama susut pascapanen (post-harvest losses) dan kerugian finansial (Ardani et al., 2026; Ibrahim et al., 2023; Miguéis et al., 2022).',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Berbagai penelitian terdahulu telah menunjukkan efektivitas transformasi digital untuk sektor perikanan dan UMKM. Pemanfaatan marketplace berbasis web terbukti mampu memperpendek rantai distribusi, meningkatkan nilai tambah produk olahan ikan, dan memperluas akses pasar pelaku usaha hasil laut (Aisyah et al., 2025; Hasan et al., 2025; Vadreas et al., 2025), sementara integrasi sistem pembayaran dan pelacakan pesanan meningkatkan kepercayaan konsumen (Ardani et al., 2026; Gonçalves et al., 2024). Di sisi manajerial, penerapan dashboard Business Intelligence (BI) membantu pemilik UMKM memantau tren omzet, margin laba bersih, segmentasi transaksi, serta produk terlaris secara visual untuk menggantikan keputusan berbasis intuisi menjadi keputusan berbasis data (Achmad & Reza, 2026; Darajuanti et al., 2025; Herdiana et al., 2022; Oktavian & Rumaisa, 2022; Setianto et al., 2025). Selanjutnya, pemodelan deret waktu (Time Series Forecasting) pada aspek Business Analytics (BA) berperan penting untuk memproyeksikan permintaan musiman guna menjaga ketahanan finansial dan menekan pemborosan stok (Miguéis et al., 2022; Nafiah et al., 2026; Santoso et al., 2025). Adapun pada pengambilan keputusan multikriteria dalam manajemen distribusi, pemilihan distributor/pemasok, serta evaluasi ketahanan komoditas UMKM perikanan, metode Technique for Order of Preference by Similarity to Ideal Solution (TOPSIS) yang diperkenalkan oleh Hwang dan Yoon (1981) telah terbukti efektif dalam menyusun pemeringkatan prioritas secara objektif berdasarkan berbagai parameter biaya, waktu pengiriman, maupun risiko kerusakan (Gunawan, 2024; Ibrahim et al., 2023; Jailani et al., 2025; Syamsari et al., 2022; Wahyudi & Isnain, 2023; Yuneta et al., 2024).',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Meskipun telah banyak sistem yang membahas e-commerce perikanan, dashboard BI, ataupun SPK TOPSIS secara terpisah, penelitian yang mengintegrasikan transaksi marketplace multi-peran (Pembeli, Pemilik Usaha, Pegawai), pencatatan buku kas pengeluaran operasional riil UMKM pesisir, visualisasi BI, rancangan peramalan permintaan, serta otomatisasi algoritma TOPSIS untuk penentuan prioritas pengiriman pesanan dalam satu aplikasi terpadu masih jarang dijumpai. Oleh karena itu, artikel ini merancang, mengimplementasikan, dan mengevaluasi SeaSupply—suatu platform e-Business rantai pasok olahan laut berbasis web yang diselaraskan dengan spesifikasi dokumen Hak Kekayaan Intelektual (HKI) program komputer. Penelitian ini berfokus menjawab lima rumusan masalah: (1) bagaimana merancang marketplace yang menghubungkan UMKM olahan laut dengan konsumen; (2) bagaimana mengintegrasikan pengelolaan produk, stok, transaksi daring maupun tunai luring, serta buku kas operasional; (3) bagaimana menyajikan indikator kinerja bisnis melalui dashboard BI; (4) bagaimana merancang kerangka Time Series Forecasting untuk estimasi permintaan; dan (5) bagaimana mengimplementasikan serta memvalidasi SPK metode TOPSIS dalam menentukan prioritas pengiriman pesanan komoditas laut.',
            size_pt=11, first_line=420
        ))

        # ==================== 2. METODE PENELITIAN ====================
        body.append(create_heading('2. METODE PENELITIAN', level=1))
        body.append(create_heading('2.1 Pengumpulan Data dan Validasi Kebutuhan UMKM', level=2))
        body.append(create_p(
            'Penelitian menggunakan pendekatan terapan berorientasi perancangan dan pengembangan perangkat lunak (Software Development Life Cycle / SDLC) yang diawali dengan studi lapangan, pemetaan rantai pasok, dan analisis kebutuhan sistem (Galingga et al., 2023; Silaban et al., 2024; Vadreas et al., 2025). Pengumpulan data dilakukan melalui tiga teknik: (a) observasi langsung aktivitas pengolahan, pengemasan, dan pengiriman pada sentra UMKM olahan laut di Kecamatan Pademawu, Pamekasan; (b) studi dokumentasi terhadap catatan Harga Pokok Produksi (HPP), buku kas harian, surat jalan pengiriman rajungan, serta penyusunan dataset simulasi terstruktur untuk tiga UMKM mitra (data new.xlsx); dan (c) studi literatur terhadap kajian ilmiah terkait marketplace perikanan, Business Intelligence, peramalan permintaan, dan metode TOPSIS.',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Berdasarkan analisis kebutuhan fungsional (FR-01 hingga FR-11) dan nonfungsional (NFR-01 hingga NFR-04), sistem memodelkan interaksi antara tiga kelompok aktor utama dengan pembatasan hak akses (Role-Based Access Control / RBAC) sebagaimana dirangkum pada Tabel 1. Model bisnis e-Business diformulasikan menggunakan kerangka Business Model Canvas (BMC) yang mengidentifikasi segmen pelanggan lokal Pamekasan maupun luar kabupaten seperti Sumenep (Galingga et al., 2023; Jailani et al., 2025).',
            size_pt=11, first_line=420
        ))

        # Tabel 1: Peran & Modul
        body.append(create_p('Tabel 1. Klasifikasi Pengguna, Hak Akses RBAC, dan Cakupan Modul SeaSupply', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Peran Pengguna', 'Rute Utama & Kontrol Akses', 'Cakupan Fitur & Kewenangan Sistem'],
            [
                ['Pembeli (Buyer)', 'Wajib autentikasi (/login); akses /catalog, /cart, /catalog/orders, /profile', 'Menjelajahi katalog per kategori, melihat detail grade & stok, belanja multi-item via keranjang, checkout transaksional, mengunggah foto bukti transfer bank, memantau status pesanan, dan memperbarui profil serta alamat pengiriman.'],
                ['Pemilik Usaha (Owner)', 'Middleware auth + store.role:owner (/owner/dashboard, /owner/products, /owner/finance, /owner/employees, /owner/orders/spk-priority)', 'Mengelola toko, katalog & foto produk, stok, manajemen akun dan izin pegawai (RBAC), mencatat buku kas pengeluaran operasional (FR-10), memantau grafik KPI Business Intelligence, mencetak resi pengiriman, dan mengeksekusi prioritas pengiriman SPK TOPSIS.'],
                ['Pegawai Usaha (Employee)', 'Middleware auth + store.role:employee (/employee/orders, /employee/summary, /employee/products)', 'Memverifikasi pembayaran, memperbarui status pengiriman pesanan, mencatat transaksi penjualan tunai langsung di lokasi (offline cash sale), mencetak nota resi, serta memulihkan stok otomatis saat pesanan dibatalkan (cancelled).']
            ],
            col_widths=[1800, 2700, 4500]
        ))
        body.append(create_p('', space_after=80))

        body.append(create_heading('2.2 Arsitektur Teknologi dan Skema Basis Data', level=2))
        body.append(create_p(
            'SeaSupply dibangun menggunakan arsitektur Model-View-Controller (MVC) yang diperluas dengan lapisan layanan (Service Layer) pada framework Laravel 12 dan bahasa pemrograman PHP 8.3 di lingkungan Laragon. Antarmuka pengguna dirancang responsif menggunakan Laravel Blade, Tailwind CSS, Vite Asset Bundler, dan Chart.js dengan sistem desain terstandar. Untuk menjamin keamanan data usaha, rute root sistem (/) mewajibkan autentikasi login terlebih dahulu sehingga pengguna diarahkan langsung ke halaman kerja sesuai perannya masing-masing.',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Penyimpanan data dikelola oleh Relational Database Management System (RDBMS) MySQL (Port 3306) melalui 12 tabel migrasi terelasi, yaitu users, stores, store_memberships, categories, products, orders, order_items, expenses, sessions, cache, jobs, dan migrations. Proses checkout multi-item dijalankan di dalam blok DB::transaction untuk menjaga konsistensi atomik antara pengurangan stok produk dan pencatatan pesanan. Selain itu, modul pencatatan kas operasional (expenses) menyimpan rincian biaya spesifik UMKM pesisir seperti pembelian es batu pengawet, garam pengering, bahan kemasan, solar transportasi, serta beban gaji karyawan.',
            size_pt=11, first_line=420
        ))

        body.append(create_heading('2.3 Perancangan Modul Business Intelligence (BI) dan Business Analytics (BA)', level=2))
        body.append(create_p(
            'Modul BI dirancang untuk mengagregasi data transaksional (Online Transaction Processing/OLTP) menjadi indikator kinerja utama (Key Performance Indicators/KPI) yang mudah dipahami oleh pemilik usaha (Darajuanti et al., 2025; Herdiana et al., 2022; Oktavian & Rumaisa, 2022; Setianto et al., 2025; Ven et al., 2023). Indikator KPI yang disajikan meliputi total omzet kotor konsolidasi, total volume produk terjual (kg), kontribusi proporsi omzet tiap UMKM, beban pengeluaran kas dan gaji karyawan, estimasi laba bersih, serta peringatan stok minimum produk (<= 20 kg).',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Pada aspek Business Analytics (BA), SeaSupply merumuskan kerangka Time Series Forecasting untuk memproyeksikan permintaan produk berdasarkan atribut tanggal transaksi dan kuantitas terjual historis serta pola frekuensi pembelian ulang pelanggan (Karanita et al., 2026; Miguéis et al., 2022). Evaluasi model peramalan pada tahap implementasi data historis penuh dirancang menggunakan metrik kesalahan standar deret waktu, yakni Mean Absolute Error (MAE), Root Mean Squared Error (RMSE), dan Mean Absolute Percentage Error (MAPE) (Nafiah et al., 2026).',
            size_pt=11, first_line=420
        ))

        body.append(create_heading('2.4 Formulasi Matematis SPK Metode TOPSIS', level=2))
        body.append(create_p(
            'Metode TOPSIS digunakan untuk menyelesaikan masalah pengambilan keputusan multikriteria dalam penentuan urutan prioritas pengiriman pesanan (delivery order dispatching) dari sentra pengolahan di Pademawu, Pamekasan menuju wilayah pelanggan di Pamekasan (~8 km) maupun Sumenep (~55 km). Pemilihan metode ini didasarkan pada prinsip bahwa alternatif terbaik memiliki jarak terdekat dari solusi ideal positif (A+) dan jarak terjauh dari solusi ideal negatif (A-), sehingga mampu mengintegrasikan kriteria biaya, jarak, waktu/urgensi, serta bobot pengiriman secara objektif (Hwang & Yoon, 1981; Ibrahim et al., 2023; Jailani et al., 2025; Wahyudi & Isnain, 2023).',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Berdasarkan validasi bersama Project Owner dan analis data, ditetapkan empat kriteria penilaian yang dirangkum pada Tabel 2. Kriteria Biaya Pengiriman (C1) dan Jarak Pengiriman (C2) bersifat Cost (semakin kecil semakin diprioritaskan untuk efisiensi rute cepat), sedangkan Kuantitas Pesanan (C3) dan Tingkat Keawetan/Urgensi Produk (C4) bersifat Benefit (semakin besar volume dan tingkat kerentanan pembusukan produk, semakin mendesak untuk dikirim).',
            size_pt=11, first_line=420
        ))

        # Tabel 2: Kriteria TOPSIS
        body.append(create_p('Tabel 2. Definisi Kriteria, Sifat, Bobot, dan Skala Urgensi SPK Metode TOPSIS', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Kode', 'Nama Kriteria', 'Sifat', 'Bobot (wj)', 'Keterangan / Skala Pengukuran'],
            [
                ['C1', 'Biaya Pengiriman / Ongkos Kirim', 'Cost', '0,20 (20%)', 'Nominal biaya kirim dalam Rupiah (Rp).'],
                ['C2', 'Jarak Pengiriman ke Pembeli', 'Cost', '0,25 (25%)', 'Jarak tempuh dari Pademawu, Pamekasan (mis. Pamekasan = 8 km; Sumenep = 55 km).'],
                ['C3', 'Kuantitas / Bobot Pesanan', 'Benefit', '0,25 (25%)', 'Total berat produk olahan laut yang dipesan dalam kilogram (kg).'],
                ['C4', 'Tingkat Keawetan / Urgensi Produk', 'Benefit', '0,30 (30%)', 'Skala 1–5: Rajungan segar/rebus = 5 (Sangat mendesak); Ikan teri olahan basah = 4 (Mendesak); Ikan kering/asin = 2 (Urgensi lebih rendah); Kerupuk ikan matang/kering = 1 (Tahan lama).']
            ],
            col_widths=[800, 2300, 900, 1300, 3700],
            alignments=['center', 'left', 'center', 'center', 'left']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Algoritma perhitungan TOPSIS yang ditanamkan pada kelas layanan app/Services/TopsisService.php mengeksekusi enam tahapan matematis berikut:',
            size_pt=11, first_line=420
        ))
        body.append(create_p('1) Pembentukan Matriks Keputusan (X) berisi nilai setiap alternatif pesanan Ai terhadap kriteria Cj.', size_pt=10.5, indent_left=360, space_after=40))
        body.append(create_p('2) Normalisasi Matriks Keputusan (R): rij = xij / sqrt(sum(xkj^2)), untuk meniadakan perbedaan satuan (Rupiah, kilometer, kilogram, dan skala urgensi).', size_pt=10.5, indent_left=360, space_after=40))
        body.append(create_p('3) Matriks Normalisasi Terbobot (Y): yij = wj * rij, dengan mengalikan nilai ternormalisasi terhadap bobot masing-masing kriteria.', size_pt=10.5, indent_left=360, space_after=40))
        body.append(create_p('4) Penentuan Solusi Ideal Positif (A+) dan Solusi Ideal Negatif (A-): untuk kriteria Benefit, A+ mengambil nilai maksimum dan A- mengambil nilai minimum; sebaliknya untuk kriteria Cost, A+ mengambil nilai minimum dan A- mengambil nilai maksimum.', size_pt=10.5, indent_left=360, space_after=40))
        body.append(create_p('5) Perhitungan Jarak Separasi Euclidean tiap alternatif terhadap solusi ideal positif (Di+ = sqrt(sum((yij - Aj+)^2))) dan solusi ideal negatif (Di- = sqrt(sum((yij - Aj-)^2))).', size_pt=10.5, indent_left=360, space_after=40))
        body.append(create_p('6) Perhitungan Nilai Preferensi Akhir (Vi = Di- / (Di+ + Di-)) dan pemeringkatan dari nilai Vi terbesar hingga terkecil. Nilai Vi >= 0,65 dikategorikan Prioritas Tinggi, rentang 0,40–0,64 Prioritas Sedang, dan < 0,40 Prioritas Normal.', size_pt=10.5, indent_left=360, space_after=100))

        body.append(create_heading('2.5 Metode Pengujian Sistem', level=2))
        body.append(create_p(
            'Evaluasi sistem dilakukan melalui dua mekanisme terukur: (a) pengujian fungsional terotomatisasi (automated feature testing) berbasis kerangka PHPUnit untuk memverifikasi perilaku antarmuka, otorisasi peran RBAC, validasi seeder database, agregasi finansial BI, serta endpoint SPK TOPSIS sesuai prinsip pengujian kotak hitam (Wulandari et al., 2022); dan (b) validasi akurasi matematis dengan mencocokkan nilai preferensi Vi hasil komputasi layanan backend terhadap perhitungan manual pada lembar kerja simulasi (ground truth).',
            size_pt=11, first_line=420
        ))

        # ==================== 3. HASIL DAN PEMBAHASAN ====================
        body.append(create_heading('3. HASIL DAN PEMBAHASAN', level=1))
        body.append(create_heading('3.1 Profil Dataset Simulasi dan Implementasi Modul e-Business', level=2))
        body.append(create_p(
            'Data observasi lapangan dari tiga UMKM sentra olahan laut di Pademawu, Kabupaten Pamekasan dihimpun dan distandardisasi ke dalam basis data melalui kelas SimulationSeeder.php. Seluruh transaksi mencerminkan variasi produk olahan laut berdaya simpan berbeda serta sebaran pembeli lokal Pamekasan dan antar-kabupaten Sumenep sebagaimana ditampilkan pada Tabel 3.',
            size_pt=11, first_line=420
        ))

        # Tabel 3: Data 3 UMKM
        body.append(create_p('Tabel 3. Rekapitulasi Data Simulasi Tiga UMKM Mitra Olahan Laut di Pademawu, Pamekasan', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Nama UMKM & Pemilik', 'Varian Produk (Total 13 Produk)', 'Volume Terjual', 'Sisa Stok', 'Omzet (Rp)', 'Gaji Karyawan'],
            [
                ['Olahan Rajungan (Hj. Abdul Aziz)', '7 Grade: COL, JB, JUS, BF, FW, SP, LM', '44,67 kg', '25,33 kg', 'Rp23.325.750 (91,2%)', 'Rp625.000'],
                ['Ikan Kering (Bapak Ismak)', '5 Jenis: Teri Besar, Teri Nasi, Jenggelek, Konol, Lajur Kecil', '31,40 kg', '13,60 kg', 'Rp1.254.000 (4,9%)', 'Rp700.000'],
                ['Kerupuk Ikan (Bapak Munir)', '1 Jenis: Kerupuk Ikan Original (Rp40.000/kg)', '25,00 kg', '10,00 kg', 'Rp1.000.000 (3,9%)', 'Rp650.000'],
                ['TOTAL KONSOLIDASI', '13 Produk Olahan Laut (3 Toko)', '101,07 kg', '48,93 kg', 'Rp25.579.750 (100%)', 'Rp1.975.000']
            ],
            col_widths=[2000, 2200, 1000, 900, 1700, 1200],
            alignments=['left', 'left', 'right', 'right', 'right', 'right']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Implementasi modul e-Business menghasilkan sistem transaksi terintegrasi dari hulu ke hilir. Pada sisi Pembeli, pengguna wajib melakukan login pada antarmuka otentikasi aman sebelum mengakses katalog interaktif (/catalog), halaman detail grade produk, keranjang belanja multi-item (/cart) melalui CartController, serta formulir pemesanan transaksional. Di halaman pelacakan pesanan (/catalog/orders), pembeli dapat mengunggah foto bukti transfer pembayaran bank untuk diverifikasi oleh pengelola toko.',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Pada sisi Pemilik Usaha dan Pegawai, aplikasi menyediakan pengelolaan katalog dan unggah foto produk, manajemen hak akses pegawai, fitur penjualan tunai langsung di lokasi usaha (offline cash sale) tanpa pengiriman kurir, pemulihan kuantitas stok secara otomatis apabila pesanan dibatalkan, template cetak resi/surat jalan ramah cetak (receipt.blade.php), serta modul Buku Kas Pengeluaran Operasional (FR-10) berbasis model Expense untuk merekam belanja harian es batu, garam pengering, kemasan, dan solar transportasi. Penerapan fitur digitalisasi transaksi, transparansi rantai pasok, dan kontrol inventori secara real-time ini sejalan dengan temuan Hasan et al. (2025), Muninggar et al. (2021), serta Vadreas et al. (2025) dalam menekan kesalahan pembukuan manual UMKM perikanan.',
            size_pt=11, first_line=420
        ))

        body.append(create_heading('3.2 Implementasi Dashboard Business Intelligence (BI) dan Rancangan BA', level=2))
        body.append(create_p(
            'Modul dashboard BI pada halaman Owner (/owner/dashboard dan /owner/finance) menyajikan visualisasi data melalui komponen grafik tren omzet penjualan bulanan maupun mingguan, diagram donat komposisi penjualan tiga UMKM (Rajungan 91%, Ikan Kering 5%, Kerupuk Ikan 4%), serta kartu metrik KPI finansial melalui endpoint /owner/finance/summary. Berdasarkan agregasi data simulasi pada Tabel 3, dari total omzet konsolidasi Rp25.579.750, dikurangi estimasi beban gaji pegawai sebesar Rp1.975.000 dan beban kas operasional tercatat (sebesar Rp400.000 pada skenario pengujian teragregasi), sistem menyajikan estimasi laba bersih secara transparan sebesar Rp23.204.750.',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Temuan dominasi kontribusi omzet komoditas rajungan sebesar 91,2% menjadi wawasan strategis bagi pemilik usaha untuk memprioritaskan ketersediaan rantai dingin (box es) dan kecepatan distribusi produk tersebut dibandingkan komoditas kering. Sejalan dengan penelitian Achmad & Reza (2026) serta Setianto et al. (2025), visualisasi dashboard BI mempermudah pelaku UMKM membaca segmen produk unggulan dan perputaran persediaan tanpa kerumitan teknis. Sementara itu, pencatatan tanggal transaksi dan frekuensi pembelian berulang (2–3 kali/bulan per pelanggan di Pamekasan dan Sumenep) membentuk fondasi dataset deret waktu bagi modul BA Time Series Forecasting untuk meminimalkan risiko kehabisan maupun penumpukan stok di periode berikutnya (Miguéis et al., 2022; Nafiah et al., 2026).',
            size_pt=11, first_line=420
        ))

        body.append(create_heading('3.3 Hasil Komputasi dan Validasi SPK Metode TOPSIS', level=2))
        body.append(create_p(
            'Untuk menguji efektivitas metode TOPSIS dalam menentukan prioritas pengiriman pesanan dari Pademawu, Pamekasan, dilakukan simulasi terhadap lima sampel pesanan aktual (DO-001 hingga DO-005) dengan variasi komoditas, bobot pesanan, ongkos kirim, dan kota tujuan (Pamekasan 8 km dan Sumenep 55 km). Matriks Keputusan (X) yang menjadi masukan perhitungan tercantum pada Tabel 4.',
            size_pt=11, first_line=420
        ))

        # Tabel 4: Matriks X
        body.append(create_p('Tabel 4. Matriks Keputusan (X) Lima Sampel Pengiriman Pesanan SeaSupply', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Alt.', 'ID Pesanan', 'Jenis Produk Olahan Laut', 'Tujuan', 'C1 Ongkir (Rp)', 'C2 Jarak (km)', 'C3 Bobot (kg)', 'C4 Urgensi'],
            [
                ['A1', 'DO-001', 'Rajungan segar/rebus', 'Pamekasan', '15.000', '8', '15,0', '5'],
                ['A2', 'DO-002', 'Ikan teri olahan basah', 'Sumenep', '45.000', '55', '8,0', '4'],
                ['A3', 'DO-003', 'Ikan kering/asin', 'Pamekasan', '12.000', '8', '10,0', '2'],
                ['A4', 'DO-004', 'Kerupuk ikan matang/kering', 'Sumenep', '40.000', '55', '2,0', '1'],
                ['A5', 'DO-005', 'Rajungan segar/rebus', 'Pamekasan', '18.000', '8', '2,5', '5']
            ],
            col_widths=[600, 1000, 2200, 1100, 1100, 1000, 1000, 1000],
            alignments=['center', 'center', 'left', 'center', 'right', 'right', 'right', 'center']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Berdasarkan matriks X pada Tabel 4, dihitung nilai penyebut normalisasi (sqrt(sum(x^2))) untuk masing-masing kriteria, yaitu C1 = 65.711,49; C2 = 79,01; C3 = 19,98; dan C4 = 8,43. Hasil matriks normalisasi (R) selanjutnya dikalikan dengan vektor bobot [0,20; 0,25; 0,25; 0,30] sehingga diperoleh Matriks Ternormalisasi Terbobot (Y) beserta Solusi Ideal Positif (A+) dan Solusi Ideal Negatif (A-) sebagaimana disajikan pada Tabel 5.',
            size_pt=11, first_line=420
        ))

        # Tabel 5: Matriks R & Y + Ideal
        body.append(create_p('Tabel 5. Matriks Ternormalisasi Terbobot (Y) dan Solusi Ideal Positif/Negatif (A+, A-)', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Alternatif / Solusi Ideal', 'C1 (Cost, 0,20)', 'C2 (Cost, 0,25)', 'C3 (Benefit, 0,25)', 'C4 (Benefit, 0,30)'],
            [
                ['A1 (DO-001)', '0,0457', '0,0253', '0,1877', '0,1780'],
                ['A2 (DO-002)', '0,1370', '0,1740', '0,1001', '0,1424'],
                ['A3 (DO-003)', '0,0365', '0,0253', '0,1251', '0,0712'],
                ['A4 (DO-004)', '0,1217', '0,1740', '0,0250', '0,0356'],
                ['A5 (DO-005)', '0,0548', '0,0253', '0,0313', '0,1780'],
                ['Ideal Positif (A+)', '0,0365', '0,0253', '0,1877', '0,1780'],
                ['Ideal Negatif (A-)', '0,1370', '0,1740', '0,0250', '0,0356']
            ],
            col_widths=[2600, 1600, 1600, 1600, 1600],
            alignments=['left', 'center', 'center', 'center', 'center']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Tahap akhir algoritma menghitung jarak Euclidean ke solusi ideal positif (D+), jarak ke solusi ideal negatif (D-), serta skor preferensi akhir (Vi). Hasil perangkingan yang ditampilkan baik pada lembar validasi maupun pada antarmuka /owner/orders/spk-priority di aplikasi SeaSupply tercantum pada Tabel 6.',
            size_pt=11, first_line=420
        ))

        # Tabel 6: Hasil Ranking TOPSIS
        body.append(create_p('Tabel 6. Hasil Jarak Separasi, Nilai Preferensi (Vi), dan Peringkat Prioritas TOPSIS', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Ranking', 'Alternatif', 'ID Pesanan', 'Produk & Tujuan', 'D+', 'D-', 'Nilai Vi', 'Kategori Prioritas'],
            [
                ['1', 'A1', 'DO-001', 'Rajungan segar (Pamekasan)', '0,0091', '0,2778', '0,9682', 'Prioritas Tinggi'],
                ['2', 'A3', 'DO-003', 'Ikan kering/asin (Pamekasan)', '0,1238', '0,2085', '0,6275', 'Prioritas Sedang'],
                ['3', 'A5', 'DO-005', 'Rajungan segar (Pamekasan)', '0,1575', '0,2218', '0,5848', 'Prioritas Sedang'],
                ['4', 'A2', 'DO-002', 'Ikan teri basah (Sumenep)', '0,2028', '0,1306', '0,3916', 'Prioritas Normal'],
                ['5', 'A4', 'DO-004', 'Kerupuk ikan (Sumenep)', '0,2759', '0,0152', '0,0523', 'Prioritas Normal']
            ],
            col_widths=[800, 800, 1000, 2300, 850, 850, 900, 1500],
            alignments=['center', 'center', 'center', 'left', 'center', 'center', 'center', 'center']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Hasil pada Tabel 6 menunjukkan konsistensi yang sangat baik antara logika matematis TOPSIS dengan kebutuhan operasional rantai pasok UMKM hasil laut. Pesanan DO-001 menempati peringkat pertama (Vi = 0,9682) karena merupakan komoditas rajungan segar dengan tingkat kerentanan pembusukan tertinggi (C4 = 5), bobot pesanan besar (15 kg), serta lokasi pengantaran dekat di Pamekasan (8 km) sehingga waktu tempuh dingin tetap terjaga. Sebaliknya, DO-004 berada pada peringkat kelima (Vi = 0,0523) karena produk berupa kerupuk ikan kering yang memiliki daya simpan lama (C4 = 1), volume kecil (2 kg), dan jarak pengiriman jauh ke Sumenep (55 km), sehingga pengirimannya dapat digabungkan atau dijadwalkan belakangan tanpa risiko penurunan mutu. Pola pemeringkatan kuantitatif berbasis kompromi antara jarak biaya/waktu dengan urgensi kerusakan komoditas tersebut memperkuat kajian Ibrahim et al. (2023) dan Yuneta et al. (2024) mengenai urgensi mitigasi keterlambatan distribusi serta manajemen es pendingin dalam rantai pasok hasil perikanan.',
            size_pt=11, first_line=420
        ))

        body.append(create_heading('3.4 Hasil Pengujian Fungsional Terotomatisasi (Automated Feature Testing)', level=2))
        body.append(create_p(
            'Pengujian perangkat lunak dilakukan menggunakan PHPUnit Feature Testing untuk memverifikasi keandalan alur e-Business, pemisahan hak akses RBAC, konsistensi basis data MySQL, visualisasi BI, dan layanan komputasi TOPSIS. Rekapitulasi pengujian modul analitik dan e-Business lanjutan dirangkum pada Tabel 7.',
            size_pt=11, first_line=420
        ))

        # Tabel 7: Hasil Pengujian
        body.append(create_p('Tabel 7. Rekapitulasi Pengujian Terotomatisasi Fitur Utama SeaSupply', bold=True, size_pt=10, align='center', space_before=100, space_after=60, keep_next=True))
        body.append(create_table(
            ['Suite Pengujian', 'Skenario Uji yang Diverifikasi', 'Hasil / Status'],
            [
                ['LelyWeek3FeaturesTest (4 skenario)', 'Populasi SimulationSeeder 3 UMKM (13 produk, omzet Rp25.579.750); perhitungan matriks lengkap TopsisService; endpoint JSON SPK TOPSIS; serta endpoint agregasi omzet, gaji (Rp1.975.000), biaya operasional, dan laba bersih.', 'LULUS (4/4 Passed)'],
                ['SherlyWeek3FeaturesTest (4 skenario)', 'Perenderan KPI dan grafik BI di /owner/dashboard dan /owner/finance; tampilan tabel ranking TOPSIS (/owner/orders/spk-priority); serta template cetak nota/resi pengiriman.', 'LULUS (4/4 Passed)'],
                ['Validasi Komputasi TOPSIS (Ground Truth)', 'Pencocokan nilai preferensi Vi pada lima sampel pesanan (DO-001 s/d DO-005) antara TopsisService dan simulasi perhitungan manual (Vi = 0,9682 s/d 0,0523).', 'LULUS (Sesuai 100%)'],
                ['Validasi Keamanan Rute & Login', 'Penguncian rute root (/) menuju /login dan pengarahan otomatis (redirect) berdasarkan peran aktif Owner menuju /owner/dashboard, Employee menuju /employee/orders, dan Buyer menuju /catalog.', 'LULUS (Tervalidasi)']
            ],
            col_widths=[2300, 4800, 1900],
            alignments=['left', 'left', 'center']
        ))
        body.append(create_p('', space_after=80))

        body.append(create_p(
            'Secara keseluruhan, integrasi fitur pada aplikasi SeaSupply telah selaras dengan dokumentasi pendaftaran Hak Kekayaan Intelektual (HKI) Ciptaan Program Komputer, di mana kebaruan sistem (novelty) terletak pada penggabungan marketplace multi-peran, buku kas biaya operasional pesisir, kasir luring, dashboard BI, dan otomatisasi SPK TOPSIS penjadwalan distribusi. Evaluasi lanjutan pada penelitian tahap berikutnya dapat memperluas pengujian penerimaan pengguna secara langsung menggunakan kuesioner System Usability Scale (SUS) dan User Acceptance Test (UAT) bersama para pelaku UMKM mitra (Ardani et al., 2026) serta melatih model prediksi Time Series (seperti LSTM atau Exponential Smoothing) begitu data historis transaksi harian terkumpul secara periodik (Nafiah et al., 2026).',
            size_pt=11, first_line=420
        ))

        # ==================== 4. KESIMPULAN DAN SARAN ====================
        body.append(create_heading('4. KESIMPULAN DAN SARAN', level=1))
        body.append(create_p(
            'Platform SeaSupply berhasil dirancang dan diimplementasikan sebagai sistem e-Business rantai pasok olahan laut berbasis web yang selaras dengan dokumen ciptaan HKI program komputer. Melalui arsitektur Laravel 12, basis data MySQL 12 tabel, dan kontrol akses RBAC tiga peran (Pembeli, Pemilik Usaha, dan Pegawai), sistem mampu mendigitalisasi proses katalog produk, keranjang belanja multi-item, verifikasi bukti transfer, kasir transaksi luring, serta pencatatan buku kas pengeluaran operasional UMKM di sentra Pademawu, Kabupaten Pamekasan.',
            size_pt=11, first_line=420
        ))
        body.append(create_p(
            'Integrasi modul Business Intelligence (BI) berhasil menyajikan ringkasan KPI konsolidasi tiga UMKM mitra dengan total omzet Rp25.579.750 dan volume penjualan 101,07 kg beserta kalkulasi laba bersih usaha, sedangkan kerangka Business Analytics (BA) menyiapkan struktur variabel deret waktu untuk peramalan permintaan. Selain itu, layanan SPK metode TOPSIS yang tertanam pada sistem terbukti akurat mengurutkan prioritas pengiriman lima sampel pesanan antarwilayah Pamekasan dan Sumenep, menempatkan pesanan rajungan segar DO-001 pada peringkat pertama (Vi = 0,9682) untuk menjaga kualitas kesegaran produk. Pengujian terotomatisasi (automated feature testing) menunjukkan delapan skenario analitik BI dan SPK TOPSIS lulus 100% (74 asersi). Sebagai saran pengembangan lanjutan, disarankan pelaksanaan uji kebergunaan langsung (SUS dan UAT) kepada pelaku UMKM pesisir, integrasi payment gateway daring, serta pelatihan model peramalan permintaan deret waktu menggunakan rekaman transaksi jangka panjang.',
            size_pt=11, first_line=420
        ))

        # ==================== DAFTAR PUSTAKA ====================
        body.append(create_heading('DAFTAR PUSTAKA', level=1))
        references = [
            'Achmad, R. R., & Reza, A. M. (2026). Peran dan potensi fitur Business Intelligence Canva dalam peningkatan pengambilan keputusan strategis pada UMKM: Kajian pustaka. Jurnal Informatika dan Bisnis, 15(2), 124–133. https://doi.org/10.46806/jib.v15i2.1663',
            'Aisyah, S., Putra, A. L. T., Sari, S. F., Desmiati, I., & Rustam, D. (2025). Transformasi digital UMKM perikanan: Studi kasus Poklahsar Bali Padang. Jurdimas (Jurnal Pengabdian Kepada Masyarakat) Royal, 8(4), 625–632. https://doi.org/10.33330/jurdimas.v8i4.4121',
            'Ardani, M. F., Efendi, M., & Maulani, S. F. (2026). Fishery Hub: E-commerce produk perikanan berbasis website untuk mendukung ekonomi biru berkelanjutan. Lambda: Jurnal Pendidikan MIPA dan Aplikasinya, 6(2), 478–487. https://doi.org/10.58218/lambda.v6i2.4148',
            'Darajuanti, R., Sari, R. P., & Budiarto, D. S. (2025). The ease of data sales visualization using the interactive Tableau dashboard to support decision making in MSMEs. Applied Science and Technology Research Journal, 4(1), 14–20. https://doi.org/10.31316/astro.v4i1.7760',
            'Galingga, H., Shenta, W., & Fontana, A. (2023). Evaluasi model bisnis UMKM dalam pemanfaatan e-commerce berbasis Business Model Canvas. Journal of Entrepreneurship & Business, 4(3), 204–217. https://doi.org/10.24123/jeb.v4i3.5712',
            'Gonçalves, M. P. V., Ferreira, F. A. F., & Dabić, M. (2024). “Navigating through the digital swamp”: Assessing SME digital marketplace adoption. Review of Managerial Science, 18(9), 1765–1788. https://doi.org/10.1007/s11846-023-00704-2',
            'Gunawan, R. D. (2024). Penerapan sistem pendukung keputusan dalam pemilihan supplier dengan metode TOPSIS. Journal of Information Technology, Software Engineering and Computer Science (ITSECS), 2(3), 150–159. https://doi.org/10.58602/itsecs.v2i3.157',
            'Hasan, H., Fahdal, M. A., Haliah, Oemar, I., Idayanti, Haryanto, S., & Pratama, M. A. I. (2025). Digitalisasi UMKM perikanan berbasis website di Desa Puntondo Kabupaten Takalar. Jurnal Tepat (Teknologi Terapan Untuk Pengabdian Masyarakat), 8(2), 279–289.',
            'Herdiana, O., Maesaroh, S. S., & Nazya, A. F. (2022). Perencanaan Business Intelligence untuk strategi pengembangan produk unggulan UMKM. Jurnal Teknologi Informatika dan Komputer MH. Thamrin, 8(2), 101–109. https://doi.org/10.37012/jtik.v8i2.1142',
            'Hwang, C.-L., & Yoon, K. (1981). Multiple attribute decision making: Methods and applications: A state-of-the-art survey (Lecture Notes in Economics and Mathematical Systems, Vol. 186). Springer-Verlag Berlin Heidelberg. https://doi.org/10.1007/978-3-642-48318-9',
            'Ibrahim, M. F., Kurrahman, T., & Meilanitasari, P. (2023). Fuzzy TOPSIS for post-harvest losses drivers evaluation in fish supply chain: A case study. Jurnal Teknik Industri, 24(2), 127–140. https://doi.org/10.22219/JTIUMM.Vol24.No2.127-140',
            'Jailani, M. F., Hozairi, & Walid, M. (2025). Strategi pemasaran digital untuk UMKM olahan laut Madura berbasis Business Model Canvas dengan AHP-TOPSIS. Seminar Nasional Humaniora dan Aplikasi Teknologi Informasi (SEHATI), 11(1), 522–530.',
            'Karanita, Alam, A. R. N., & Arwinda. (2026). Model Business Intelligence berbasis Explainable AI dan analisis ketidakpastian untuk rekomendasi strategi penjualan UMKM. Jurnal Ilmiah Sistem Informasi dan Teknik Informatika (JISTI), 9(2), 196–206. https://doi.org/10.57093/jisti.v9i2.429',
            'Miguéis, V. L., Pereira, A., Pereira, J., & Figueira, G. (2022). Reducing fresh fish waste while ensuring availability: Demand forecast using censored data and machine learning. Journal of Cleaner Production, 359, 131852. https://doi.org/10.1016/j.jclepro.2022.131852',
            'Muninggar, R., Irfan, M., Solihin, I., Bangun, T. N. C., Yuwandana, D. P., & Komarudin, D. (2021). Persepsi supplier dan nilai tambah rantai pasok ikan layur di PT PIB, PPN Muara Angke. ALBACORE (Jurnal Penelitian Perikanan Laut), 5(1), 103–115. https://doi.org/10.29244/core.5.1.103-115',
            'Nafiah, R. Z., Herlambang, B. A., & Nada, N. Q. (2026). Analisis temporal Long Short-Term Memory untuk prediksi pendapatan penjualan dalam mendukung ketahanan finansial UMKM. Buletin Sistem Informasi dan Teknologi Islam (BUSITI), 7(3), 277–288. https://doi.org/10.33096/busiti.v7i3.3468',
            'Oktavian, A. R., & Rumaisa, F. (2022). Penerapan Business Intelligence terhadap data penjualan UMKM (Foodendez) menggunakan metode algoritma Apriori dalam menentukan segmentasi pasar. Jurnal Media Informatika Budidarma (MIB), 6(3), 1740–1745. https://doi.org/10.30865/mib.v6i3.4338',
            'Oktaviani, A., Widayani, H., Fahrudin, A., & Cornellia, R. (2026). Optimalisasi analisis penjualan pada UMKM dengan Business Intelligence di Kelurahan Kebon Pala. Batasa: Bangun Cipta, Rasa, & Karsa, 5(3), 28–34.',
            'Santoso, Suwaryo, N., Nurali, Gunarso, S., Tugiman, Paryadi, A., & Hidayah, S. (2025). Optimalisasi analisis penjualan dan prediksi permintaan pada UMKM dengan Business Intelligence di Kelurahan Pematang Sulur. I-Com: Indonesian Community Journal, 5(2), 939–952. https://doi.org/10.70609/i-com.v5i2.7317',
            'Setianto, W., Sugianti, D., Wibowo, A. P., Risqiati, & Darmawan, A. S. (2025). Business Intelligence untuk perencanaan strategi pemasaran pada UMKM sarung dengan manajemen dashboard. METHOMIKA: Jurnal Manajemen Informatika & Komputerisasi Akuntansi, 9(2), 220–225. https://doi.org/10.46880/jmika.Vol9No2.pp220-225',
            'Silaban, Y. F. B., Hendrik, & Yolandika, C. (2024). Analysis of supply chain pattern and added value of processed catfish (Clarias sp) agroindustry in Hangtuah Village, Perhentian Raja Sub District, Kampar Regency, Riau Province. Jurnal Perikanan dan Kelautan, 29(2), 204–210. https://doi.org/10.31258/jpk.29.2.204-210',
            'Syamsari, Maarif, M. S., Anggraeni, E., & Amanah, S. (2022). Daya tahan Usaha Mikro Kecil dan Menengah (UMKM) sektor perikanan Kabupaten Takalar pada era ketidakpastian. Buletin Ilmiah “MARINA” Sosial Ekonomi Kelautan dan Perikanan, 8(1), 33–48. https://doi.org/10.15578/marina.v8i1.10636',
            'Vadreas, A. K., Fryonanda, H., Arsyah, U. I., Afriyani, S., & Nirad, D. W. S. (2025). Rancang bangun pengelolaan e-commerce seafood pada Usaha Dagang (UD) Tiga Saudara. Jurnal Andalas: Rekayasa dan Penerapan Teknologi, 5(2), 109–118. https://doi.org/10.25077/jarpet.v5i2.132',
            'Ven, M. Van De, Machado, P. L., Athanasopoulou, A., Aysolmaz, B., & Turetken, O. (2023). A systematic review and catalog of KPIs for business process management. Information Systems and e-Business Management, 21(3). https://doi.org/10.1007/s10257-023-00650-2',
            'Wahyudi, A. D., & Isnain, A. R. (2023). Penerapan metode TOPSIS untuk pemilihan distributor terbaik. Journal of Artificial Intelligence and Technology Information (JAITI), 1(2), 59–70. https://doi.org/10.58602/jaiti.v1i2.41',
            'Wulandari, A. S., Saepudin, A., Kinanti, M. P., & Sudesi, Z. (2022). Pengujian aplikasi sistem informasi akademik berbasis web menggunakan metode Black Box Testing Equivalence Partitioning. Jurnal Teknologi Sistem Informasi, 5(2), 102–109. https://doi.org/10.32493/jtsi.v5i2.17561',
            'Yapanto, L. M. (2025). Sistem pemasaran produk perikanan di era digital. Abdurrauf Science and Society, 1(3), 483–486. https://doi.org/10.70742/asoc.v1i3.254',
            'Yuneta, T. O., Aprian, F. N., & Sinaga, S. (2024). Analisis prioritas pemilihan supplier pembelian bahan baku menggunakan metode TOPSIS pada UD. XYZ. Jurnal TRINISTIK: Jurnal Teknik Industri, Bisnis Digital, dan Teknik Logistik, 3(1), 32–38. https://doi.org/10.20895/trinistik.v3i1.1409'
        ]

        for ref in references:
            body.append(create_p(ref, size_pt=10, align='both', indent_left=420, hanging=420, space_after=60, line=240))

        body.append(sectPr)
        modified_xml = ET.tostring(tree, encoding='utf-8', xml_declaration=True)

    with zipfile.ZipFile(template_path, 'r') as zin:
        with zipfile.ZipFile(output_temp, 'w', compression=zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                if item.filename == 'word/document.xml':
                    zout.writestr(item.filename, modified_xml)
                else:
                    zout.writestr(item.filename, zin.read(item.filename))

    target_1 = r'D:\tgs smstr 5\teknopeunerhip\Artikel_Ilmiah_SeaSupply_Final.docx'
    target_1_fallback = r'D:\tgs smstr 5\teknopeunerhip\Artikel_Ilmiah_SeaSupply_Final_v2.docx'
    target_2 = r'D:\ProjectLaravel\SeaSupply\Artikel_Ilmiah_SeaSupply_Final.docx'
    shutil.copyfile(output_temp, target_2)
    try:
        shutil.copyfile(output_temp, target_1)
        written_target_1 = target_1
    except PermissionError:
        shutil.copyfile(output_temp, target_1_fallback)
        written_target_1 = target_1_fallback
        print('WARNING: target_1 is locked (likely open in Word); wrote fallback:', target_1_fallback)
    os.remove(output_temp)
    print('Successfully generated Article DOCX:')
    print('1.', written_target_1)
    print('2.', target_2)

if __name__ == '__main__':
    build_article()
