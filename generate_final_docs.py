import zipfile
import os
import shutil
import xml.etree.ElementTree as ET

W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
ET.register_namespace('w', W)

def create_p(text, bold=False, heading_level=0, indent=0, bullet=False, italic=False, center=False):
    p = ET.Element(f'{{{W}}}p')
    pPr = ET.SubElement(p, f'{{{W}}}pPr')
    
    if center:
        jc = ET.SubElement(pPr, f'{{{W}}}jc')
        jc.attrib[f'{{{W}}}val'] = 'center'
        
    if heading_level == 1:
        pStyle = ET.SubElement(pPr, f'{{{W}}}pStyle')
        pStyle.attrib[f'{{{W}}}val'] = 'Heading1'
        spc = ET.SubElement(pPr, f'{{{W}}}spacing')
        spc.attrib[f'{{{W}}}before'] = '280'
        spc.attrib[f'{{{W}}}after'] = '140'
    elif heading_level == 2:
        pStyle = ET.SubElement(pPr, f'{{{W}}}pStyle')
        pStyle.attrib[f'{{{W}}}val'] = 'Heading2'
        spc = ET.SubElement(pPr, f'{{{W}}}spacing')
        spc.attrib[f'{{{W}}}before'] = '200'
        spc.attrib[f'{{{W}}}after'] = '100'
    elif heading_level == 3:
        pStyle = ET.SubElement(pPr, f'{{{W}}}pStyle')
        pStyle.attrib[f'{{{W}}}val'] = 'Heading3'
        spc = ET.SubElement(pPr, f'{{{W}}}spacing')
        spc.attrib[f'{{{W}}}before'] = '140'
        spc.attrib[f'{{{W}}}after'] = '60'
    else:
        spc = ET.SubElement(pPr, f'{{{W}}}spacing')
        spc.attrib[f'{{{W}}}after'] = '80'
        
    if indent > 0:
        ind = ET.SubElement(pPr, f'{{{W}}}ind')
        ind.attrib[f'{{{W}}}left'] = str(indent * 360)
        
    r = ET.SubElement(p, f'{{{W}}}r')
    rPr = ET.SubElement(r, f'{{{W}}}rPr')
    rFonts = ET.SubElement(rPr, f'{{{W}}}rFonts')
    rFonts.attrib[f'{{{W}}}ascii'] = 'Times New Roman'
    rFonts.attrib[f'{{{W}}}hAnsi'] = 'Times New Roman'
    
    sz = ET.SubElement(rPr, f'{{{W}}}sz')
    if heading_level == 1:
        sz.attrib[f'{{{W}}}val'] = '26' # 13 pt
    elif heading_level == 2:
        sz.attrib[f'{{{W}}}val'] = '24' # 12 pt
    else:
        sz.attrib[f'{{{W}}}val'] = '24' # 12 pt
        
    if bold or heading_level > 0:
        ET.SubElement(rPr, f'{{{W}}}b')
    if italic:
        ET.SubElement(rPr, f'{{{W}}}i')
        
    t = ET.SubElement(r, f'{{{W}}}t')
    if bullet:
        t.text = '•  ' + text
    else:
        t.text = text
    return p

def generate_week2_docx():
    template_path = r'D:\tgs smstr 5\teknopeunerhip\LAPORAN PROGRES MINGGUAN PROYEK SEASUPPLY_1.docx'
    output_temp = r'D:\ProjectLaravel\SeaSupply\temp_week2.docx'
    
    with zipfile.ZipFile(template_path, 'r') as zin:
        xml_content = zin.read('word/document.xml')
        tree = ET.fromstring(xml_content)
        body = tree.find(f'{{{W}}}body')
        children = list(body)
        
        # 0 to 28 is cover page
        cover_elements = children[:29]
        sectPr = children[-1] # last element is sectPr
        
        # clear body
        for child in children:
            body.remove(child)
            
        # re-add cover page
        for el in cover_elements:
            body.append(el)
            
        # Add period line
        body.append(create_p('Minggu Pelaporan: Minggu ke-2 | Periode: 21–27 November 2026', bold=True, center=True))
        body.append(create_p(''))
        
        # Section A
        body.append(create_p('A. IDENTITAS KELOMPOK DAN PROYEK', heading_level=1))
        body.append(create_p('Nama Kelompok: Kelompok 1 (Kelas TI C)'))
        body.append(create_p('Sektor Proyek: UMKM hasil laut dan produk olahan laut pesisir Madura'))
        body.append(create_p('Judul/Nama Aplikasi: SeaSupply — Marketplace Digital Produk Hasil Laut dan Olahan Laut untuk UMKM'))
        body.append(create_p('Anggota Kelompok dan Pembagian Peran:'))
        body.append(create_p('Ica Apriliani Krisna Dewi — Project Owner dan Business Analyst', bullet=True))
        body.append(create_p('Sherly Putriyati — Frontend Developer', bullet=True))
        body.append(create_p('Iftahul Lailyana W — Backend Developer', bullet=True))
        body.append(create_p('Nur Indah Qomariyah — Business Intelligence (BI), Business Analytics (BA), dan Sistem Pendukung Keputusan (SPK)', bullet=True))
        body.append(create_p('Siti Kholifah Noviyanti — Dokumentasi Aplikasi dan Persiapan HKI', bullet=True))
        body.append(create_p('Fatimatus Zahroh — Penyusunan Artikel Ilmiah', bullet=True))
        body.append(create_p(''))

        # Section B
        body.append(create_p('B. PERKEMBANGAN PENGEMBANGAN APLIKASI (MVP)', heading_level=1))
        body.append(create_p('1. Gambaran Umum Perkembangan', heading_level=2))
        body.append(create_p('Pada periode pelaporan Minggu ke-2, pengembangan aplikasi SeaSupply telah mengalami kemajuan pesat dan melampaui tahap fondasi awal. Aplikasi kini telah beralih menggunakan database relasional MySQL di lingkungan Laragon, memiliki sistem autentikasi multi-peran (Buyer, Owner, Employee) dengan pengamanan RBAC, serta mendukung alur transaksi lengkap mulai dari keranjang belanja hingga pencatatan buku kas operasional toko.'))
        body.append(create_p('Seluruh kode yang dikembangkan oleh frontend developer dan backend developer telah berhasil digabungkan (merge) ke dalam branch utama repository GitHub tanpa mengalami konflik kode.'))

        body.append(create_p('2. Perkembangan Modul e-Business', heading_level=2))
        body.append(create_p('Perkembangan modul e-Business yang telah berhasil diselesaikan meliputi:'))
        body.append(create_p('Fitur Pembeli (Buyer):', bold=True))
        body.append(create_p('Katalog produk dinamis dengan fitur pencarian dan penyaringan berdasarkan kategori olahan laut (rajungan, ikan kering, kerupuk ikan, udang olahan, dan cumi-cumi).', bullet=True, indent=1))
        body.append(create_p('Halaman detail produk yang menampilkan informasi grade produk, harga per kg, sisa stok, dan identitas toko penjual.', bullet=True, indent=1))
        body.append(create_p('Fitur Keranjang Belanja (Shopping Cart) multi-item (/cart) yang memungkinkan pembeli memilih lebih dari satu jenis produk olahan laut dan mengubah kuantitas sebelum checkout.', bullet=True, indent=1))
        body.append(create_p('Formulir checkout pemesanan interaktif dengan pilihan kurir, metode pembayaran, dan catatan pengiriman.', bullet=True, indent=1))
        body.append(create_p('Halaman riwayat dan pelacakan pesanan (/catalog/orders) yang dilengkapi fasilitas unggah foto bukti transfer pembayaran bagi pesanan non-COD.', bullet=True, indent=1))
        body.append(create_p('Halaman profil pembeli (/profile) untuk mengelola data diri dan alamat pengiriman secara mandiri.', bullet=True, indent=1))
        
        body.append(create_p('Fitur Pemilik Usaha (Owner):', bold=True))
        body.append(create_p('Pengelolaan produk toko mencakup penambahan produk baru, pembaruan harga dan stok, unggah foto produk ke storage, serta fitur penonaktifan produk.', bullet=True, indent=1))
        body.append(create_p('Pengelolaan akun dan hak akses pegawai usaha (Role-Based Access Control / RBAC).', bullet=True, indent=1))
        body.append(create_p('Modul Buku Kas Operasional Toko (FR-10) untuk mencatat pengeluaran operasional harian (pembelian es batu pengawet, garam pengering, solar transportasi, dan kemasan).', bullet=True, indent=1))
        
        body.append(create_p('Fitur Pegawai Usaha (Employee):', bold=True))
        body.append(create_p('Pengelolaan dan pembaruan status pesanan masuk (Diproses, Dikirim, Selesai).', bullet=True, indent=1))
        body.append(create_p('Fitur pencatatan pesanan langsung di tempat (offline cash sale) untuk melayani pembeli yang bertransaksi tunai di lokasi usaha.', bullet=True, indent=1))
        body.append(create_p('Mekanisme otomatis pengembalian kuantitas stok produk ke katalog apabila pesanan dibatalkan (cancelled order).', bullet=True, indent=1))
        body.append(create_p('Status: Fitur-fitur transaksi utama, autentikasi multi-peran, keranjang belanja, pencatatan kas operasional, dan integrasi backend telah selesai dikembangkan dan berfungsi dengan baik.', italic=True))

        body.append(create_p('3. Perkembangan Modul Business Intelligence (BI)', heading_level=2))
        body.append(create_p('Pengembangan modul BI telah mencapai tahap pengumpulan dan penataan dataset komprehensif berdasarkan 3 profil UMKM hasil validasi lapangan di Pademawu, Pamekasan (termuat dalam dataset terbaru data new.xlsx):'))
        body.append(create_p('UMKM 1: Olahan Rajungan (Hj. Abdul Aziz — Pamekasan): 7 grade produk (COL, JB, JUS, BF, FW, SP, LM), volume penjualan 44,67 kg, total omset Rp 23.325.750, sisa stok 25,33 kg, gaji karyawan Rp 625.000.', bullet=True))
        body.append(create_p('UMKM 2: Ikan Kering (Bapak Ismak — Pamekasan): 5 jenis ikan (teri besar, teri nasi, jenggelek, konol, lajur kecil), volume penjualan 31,40 kg, total omset Rp 1.254.000, sisa stok 13,60 kg, gaji karyawan Rp 700.000.', bullet=True))
        body.append(create_p('UMKM 3: Kerupuk Ikan (Bapak Munir — Pamekasan): Produk kerupuk ikan original (Rp 40.000/kg), volume penjualan 25,00 kg, total omset Rp 1.000.000, sisa stok 10,00 kg, gaji karyawan Rp 650.000.', bullet=True))
        body.append(create_p('Total Omset Konsolidasi 3 UMKM mencapai Rp 25.579.750 dengan total volume penjualan 101,07 kg.', bold=True))
        body.append(create_p('Status: Dataset terstruktur dari 3 UMKM telah selesai disusun 100%, dan perancangan visualisasi KPI dashboard BI siap disajikan.', italic=True))

        body.append(create_p('4. Perkembangan Modul Business Analytics (BA)', heading_level=2))
        body.append(create_p('Metode yang direncanakan tetap menggunakan Time Series Forecasting untuk memproyeksikan permintaan produk olahan laut berdasarkan data historis. Pada periode ini, penataan variabel waktu telah dilakukan melalui pencatatan tanggal transaksi (TR-RJ-001, TR-IK-001, TR-KI-001) serta pemetaan frekuensi pembelian pelanggan berkala (2–3 kali per bulan) pada file data new.xlsx.'))
        body.append(create_p('Status: Struktur variabel data historis telah tersedia; tahap selanjutnya adalah implementasi komputasi forecasting.', italic=True))

        body.append(create_p('5. Perkembangan Modul Sistem Pendukung Keputusan (SPK)', heading_level=2))
        body.append(create_p('Metode SPK menggunakan TOPSIS (Technique for Order of Preference by Similarity to Ideal Solution) yang difokuskan untuk membantu menentukan prioritas pengiriman pesanan (delivery order dispatching) produk laut olahan yang memiliki masa simpan terbatas.'))
        body.append(create_p('Kriteria yang telah disepakati bersama Project Owner meliputi:'))
        body.append(create_p('C1: Biaya distribusi / ongkos kirim (Cost, bobot 20%).', bullet=True))
        body.append(create_p('C2: Jarak pengiriman dalam kilometer dari Pademawu, Pamekasan (Cost, bobot 25%).', bullet=True))
        body.append(create_p('C3: Jumlah / bobot pesanan dalam kilogram (Benefit, bobot 25%).', bullet=True))
        body.append(create_p('C4: Tingkat keawetan / urgensi batas simpan produk laut (Benefit, bobot 30%).', bullet=True))
        body.append(create_p('Status: Matriks kriteria, bobot, dan data alternatif pesanan telah dirumuskan dan siap diintegrasikan.', italic=True))

        body.append(create_p('6. Perkembangan Integrasi Antar-Modul', heading_level=2))
        body.append(create_p('Frontend (Sherly) dan Backend (Lely) telah terhubung penuh melalui routing Laravel, controller, Blade views, dan skema database MySQL. Seluruh kode telah digabungkan ke branch utama (main) di GitHub melalui Pull Request (PR #3, PR #4, PR #5, dan PR #6) tanpa konflik.'))

        body.append(create_p('7. Teknologi dan Tools yang Digunakan', heading_level=2))
        body.append(create_p('Framework backend: Laravel 12 (PHP 8.3).', bullet=True))
        body.append(create_p('Framework antarmuka: Tailwind CSS & Blade Templating.', bullet=True))
        body.append(create_p('Asset bundler: Vite.', bullet=True))
        body.append(create_p('Database Management System: MySQL (Laragon, Port 3306).', bullet=True))
        body.append(create_p('Version Control System: Git & GitHub (icaapriliani/SeaSupply).', bullet=True))
        body.append(create_p('Pengolah data: Microsoft Excel (data new.xlsx).', bullet=True))

        body.append(create_p('8. Hasil Implementasi yang Dapat Ditunjukkan', heading_level=2))
        body.append(create_p('Hasil implementasi nyata yang telah berhasil dicapai:'))
        body.append(create_p('Halaman antarmuka keranjang belanja (/cart) dan form checkout multi-item.', bullet=True))
        body.append(create_p('Halaman profil pembeli (/profile) dan form unggah bukti transfer pembayaran.', bullet=True))
        body.append(create_p('Halaman manajemen produk Owner dengan fitur unggah foto produk ke storage.', bullet=True))
        body.append(create_p('Halaman manajemen akun pegawai oleh Owner dengan proteksi RBAC.', bullet=True))
        body.append(create_p('Formulir modal pencatatan pengeluaran buku kas operasional toko (expenses).', bullet=True))
        body.append(create_p('Skema database lengkap dengan 12 tabel migrasi aktif di MySQL Laragon.', bullet=True))
        body.append(create_p('Berkas pengujian otomatis fitur backend (Dev2FeaturesTest.php dan Dev3FeaturesTest.php).', bullet=True))
        body.append(create_p(''))

        # Section C
        body.append(create_p('C. PERKEMBANGAN DOKUMENTASI APLIKASI DAN PERSIAPAN HKI', heading_level=1))
        body.append(create_p('Penyusunan dokumentasi aplikasi menjadi tanggung jawab Siti Kholifah Noviyanti (Novi).'))
        body.append(create_p('1. Identitas dan Deskripsi Aplikasi: SeaSupply merupakan platform marketplace dan rantai pasok digital hasil laut yang dirancang khusus untuk memfasilitasi UMKM pesisir dalam memasarkan produk olahan laut secara terstruktur.'))
        body.append(create_p('2. Tujuan dan Manfaat Aplikasi: Mempermudah pembeli, menyediakan keranjang belanja, memfasilitasi pencatatan kas operasional toko, dan memberikan rekomendasi ilmiah prioritas pengiriman pesanan.'))
        body.append(create_p('3. Deskripsi Fitur dan Fungsi Setiap Modul: Modul e-Business, Modul BI, dan Modul SPK telah dirinci fungsinya sesuai implementasi nyata.'))
        body.append(create_p('4. Status Dokumentasi HKI: Novi telah menyempurnakan dokumen draf HKI (HKI.docx) yang mencakup Customer Journey Map (CJM), arsitektur sistem, dan kompilasi screenshot fitur transaksi terbaru. Progres mencapai 75%.'))
        body.append(create_p(''))

        # Section D
        body.append(create_p('D. PERKEMBANGAN PENYUSUNAN ARTIKEL ILMIAH', heading_level=1))
        body.append(create_p('Penyusunan artikel ilmiah menjadi tanggung jawab Fatimatus Zahroh (Fatim).'))
        body.append(create_p('1. Judul Artikel: SeaSupply: Platform e-Business Rantai Pasok Olahan Laut Terintegrasi Dashboard Business Intelligence, Time Series Forecasting, dan Metode TOPSIS.'))
        body.append(create_p('2. Bagian Artikel yang Telah Disusun: Fatim telah menyusun naskah pada berkas uts.docx yang mencakup Bab I (Pendahuluan), Bab II (Tinjauan Pustaka), dan Bab III (Metodologi Penelitian).'))
        body.append(create_p('3. Referensi Ilmiah: Mengumpulkan 26 referensi jurnal terkait supply chain perikanan, e-business UMKM, dan decision support system.'))
        body.append(create_p(''))

        # Section E
        body.append(create_p('E. KENDALA DAN LANGKAH PENYELESAIAN', heading_level=1))
        body.append(create_p('1. Kendala Teknis:', bold=True))
        body.append(create_p('Kendala: Terjadi kendala koneksi database (connection refused) akibat service MySQL di Laragon belum aktif setelah komputer di-restart.', indent=1))
        body.append(create_p('Penyelesaian: Menjalankan service MySQL melalui Start All di Laragon serta memastikan konfigurasi .env sesuai Port 3306.', indent=1))
        body.append(create_p('Kendala: Penambahan fitur keranjang belanja dan buku kas memerlukan penambahan skema tabel baru.', indent=1))
        body.append(create_p('Penyelesaian: Backend developer membuat file migration baru (expenses dan payment_proof) dan mengeksekusi migrasi tanpa merusak data lama.', indent=1))
        body.append(create_p('2. Kendala Nonteknis:', bold=True))
        body.append(create_p('Kendala: Sinkronisasi bukti implementasi ke dokumen HKI dan paper ilmiah agar tidak tertinggal.', indent=1))
        body.append(create_p('Penyelesaian: Project Owner mengumpulkan log commit dan screenshot secara berkala untuk didistribusikan kepada penanggung jawab HKI dan paper.', indent=1))
        body.append(create_p(''))

        # Section F
        body.append(create_p('F. TARGET PEKERJAAN MINGGU BERIKUTNYA (MINGGU KE-3)', heading_level=1))
        body.append(create_p('1. Target Pengembangan Aplikasi:', bold=True))
        body.append(create_p('Lely (Backend): Membangun Service komputasi TOPSIS (TopsisService.php) dan Seeder 3 UMKM Madura.', bullet=True, indent=1))
        body.append(create_p('Sherly (Frontend): Membangun komponen grafik visual tren omset pada dashboard Owner dan tabel antarmuka ranking pesanan TOPSIS.', bullet=True, indent=1))
        body.append(create_p('Indah (BI & SPK): Menyusun simulasi perhitungan matematis TOPSIS sebagai acuan validasi sistem.', bullet=True, indent=1))
        body.append(create_p('Ica (Project Owner & BA): Memvalidasi hasil perangkingan TOPSIS dengan kondisi riil geografis Madura.', bullet=True, indent=1))
        body.append(create_p('2. Target Dokumentasi dan Persiapan HKI (Novi): Menuntaskan penulisan buku panduan penggunaan aplikasi SeaSupply.', bold=True))
        body.append(create_p('3. Target Penyusunan Artikel Ilmiah (Fatim): Menyusun naskah Bab IV (Hasil dan Pembahasan) dan Bab V (Kesimpulan).', bold=True))
        body.append(create_p(''))

        # Section G
        body.append(create_p('G. LAMPIRAN BUKTI PERKEMBANGAN', heading_level=1))
        body.append(create_p('Bukti yang disiapkan untuk mendukung laporan Minggu ke-2 meliputi:'))
        body.append(create_p('Screenshot antarmuka keranjang belanja (/cart), checkout, dan form upload bukti transfer.', bullet=True))
        body.append(create_p('Screenshot file migration add_payment_proof, create_expenses_table, dan pengujian Dev3FeaturesTest.php.', bullet=True))
        body.append(create_p('Screenshot riwayat merge Pull Request di GitHub (icaapriliani/SeaSupply).', bullet=True))
        body.append(create_p('Screenshot draf dokumen HKI.docx dan paper ilmiah uts.docx.', bullet=True))
        body.append(create_p('Screenshot data 3 UMKM olahan laut pada file spreadsheet data new.xlsx.', bullet=True))
        body.append(create_p(''))

        # Section H
        body.append(create_p('H. KESIMPULAN', heading_level=1))
        body.append(create_p('Pada periode pelaporan Minggu ke-2, proyek SeaSupply telah berhasil berkembang pesat dari tahap fondasi awal menjadi platform marketplace e-Business yang fungsional, terstruktur, dan teruji. Fitur-fitur transaksi penting seperti keranjang belanja multi-item, formulir unggah bukti transfer, otentikasi multi-peran (RBAC), kasir penjualan offline, serta pencatatan buku kas operasional toko telah berhasil diimplementasikan dan digabungkan ke branch utama repository GitHub tanpa konflik.'))
        body.append(create_p('Dari aspek pengolahan data, penyusunan dataset data new.xlsx yang mencakup 3 UMKM olahan laut Madura (Rajungan, Ikan Kering, dan Kerupuk Ikan) dengan total omset Rp 25.579.750 dan volume 101,07 kg telah memberikan landasan data yang solid untuk visualisasi KPI dashboard Business Intelligence serta perumusan Sistem Pendukung Keputusan menggunakan metode TOPSIS.'))
        body.append(create_p('Secara keseluruhan, seluruh luaran proyek—baik aplikasi MVP, dokumen persiapan HKI, maupun naskah artikel ilmiah—telah berada pada jalur pengembangan yang tepat (on-track) dan siap memasuki tahapan integrasi analitik serta penyusunan laporan hasil pengujian pada minggu berikutnya.'))

        # re-add sectPr
        body.append(sectPr)
        
        # save modified xml
        modified_xml = ET.tostring(tree, encoding='utf-8', xml_declaration=True)
        
    # write to new zip docx
    with zipfile.ZipFile(template_path, 'r') as zin:
        with zipfile.ZipFile(output_temp, 'w', compression=zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                if item.filename == 'word/document.xml':
                    zout.writestr(item.filename, modified_xml)
                else:
                    zout.writestr(item.filename, zin.read(item.filename))
                    
    target_1 = r'D:\tgs smstr 5\teknopeunerhip\Laporan_Progres_Mingguan_Kelompok1_MingguKe2.docx'
    target_2 = r'D:\ProjectLaravel\SeaSupply\Laporan_Progres_Mingguan_Kelompok1_MingguKe2.docx'
    shutil.copyfile(output_temp, target_1)
    shutil.copyfile(output_temp, target_2)
    os.remove(output_temp)
    print(f'Successfully generated Week 2 Report DOCX:')
    print(f'1. {target_1}')
    print(f'2. {target_2}')

def generate_hki_docx():
    template_path = r'D:\tgs smstr 5\teknopeunerhip\HKI.docx'
    output_temp = r'D:\ProjectLaravel\SeaSupply\temp_hki.docx'
    
    with zipfile.ZipFile(template_path, 'r') as zin:
        xml_content = zin.read('word/document.xml')
        tree = ET.fromstring(xml_content)
        body = tree.find(f'{{{W}}}body')
        children = list(body)
        sectPr = children[-1]
        
        # clear body
        for child in children:
            body.remove(child)
            
        # Title
        body.append(create_p('DOKUMENTASI APLIKASI SEASUPPLY', bold=True, center=True, heading_level=1))
        body.append(create_p('Dokumen Final Persiapan Hak Kekayaan Intelektual (HKI) — Hak Cipta Program Komputer', bold=True, center=True))
        body.append(create_p(''))
        
        # 1. Identitas
        body.append(create_p('1. IDENTITAS APLIKASI', heading_level=1))
        body.append(create_p('Nama Aplikasi: SeaSupply', bullet=True))
        body.append(create_p('Judul Ciptaan: SeaSupply: Platform e-Business Rantai Pasok Olahan Laut Terintegrasi Dashboard Business Intelligence, Time Series Forecasting, dan Sistem Pendukung Keputusan Metode TOPSIS', bullet=True))
        body.append(create_p('Jenis Ciptaan: Program Komputer / Aplikasi Web Terintegrasi', bullet=True))
        body.append(create_p('Sektor: UMKM Hasil Laut dan Produk Olahan Laut Pesisir Madura', bullet=True))
        body.append(create_p('Tim Pengembang / Pencipta: Ica Apriliani Krisna Dewi, Sherly Putriyati, Iftahul Lailyana W, Nur Indah Qomariyah, Fatimatus Zahroh, Siti Kholifah Noviyanti (Universitas Islam Madura, 2026)', bullet=True))
        body.append(create_p('Framework Backend: Laravel 12 (PHP 8.3)', bullet=True))
        body.append(create_p('Database: MySQL (Port 3306)', bullet=True))
        body.append(create_p('Frontend: Laravel Blade, Tailwind CSS, Vite Bundler, dan Chart.js', bullet=True))
        body.append(create_p(''))

        # 2. Deskripsi
        body.append(create_p('2. DESKRIPSI APLIKASI', heading_level=1))
        body.append(create_p('SeaSupply merupakan aplikasi berbasis web yang dirancang untuk membantu digitalisasi proses bisnis dan tata kelola rantai pasok UMKM olahan laut melalui sistem marketplace, pencatatan buku kas operasional, dan pengelolaan informasi bisnis.'))
        body.append(create_p('Aplikasi ini dirancang untuk menghubungkan pelaku UMKM di sentra pesisir Pademawu, Pamekasan dengan konsumen di berbagai wilayah (Madura dan sekitarnya), serta menyediakan fasilitas pengelolaan produk, stok, keranjang belanja multi-item, konfirmasi pembayaran bukti transfer, dan kasir penjualan offline. Selain itu, SeaSupply mengintegrasikan Business Intelligence (BI) untuk pemantauan KPI bisnis, Business Analytics (BA) berbasis peramalan tren historis, serta Sistem Pendukung Keputusan (SPK) metode TOPSIS untuk menentukan prioritas distribusi pengiriman pesanan komoditas laut yang mudah rusak.'))
        body.append(create_p(''))

        # 3. Latar Belakang & Novelty
        body.append(create_p('3. LATAR BELAKANG DAN KEBARUAN CIPTAAN (NOVELTY)', heading_level=1))
        body.append(create_p('Karakteristik produk olahan laut (rajungan, ikan kering, kerupuk ikan) sangat sensitif terhadap mutu kesegaran, waktu simpan, dan biaya transportasi pengiriman. Selama ini, pencatatan UMKM masih konvensional di buku kas tulis tangan dan pemesanan WhatsApp tidak terpantau secara sistematis.'))
        body.append(create_p('Kebaruan Ciptaan (Novelty):', bold=True))
        body.append(create_p('Otomatisasi SPK TOPSIS Pengiriman: Penentuan antrean pengiriman pesanan (order dispatching priority) berdasarkan 4 kriteria spesifik: Ongkir (C1), Jarak km (C2), Kuantitas kg (C3), dan Tingkat Keawetan Produk (C4).', bullet=True, indent=1))
        body.append(create_p('Integrasi Buku Kas Operasional Khusus Nelayan/UMKM: Fasilitas pencatatan biaya es batu pengawet, garam pengering, solar transportasi, dan kemasan.', bullet=True, indent=1))
        body.append(create_p('Fitur Kasir Offline Multi-Toko: Kemampuan pegawai gudang mencatat penjualan tunai di tempat yang langsung memotong stok digital katalog.', bullet=True, indent=1))
        body.append(create_p(''))

        # 4. Tujuan & Manfaat
        body.append(create_p('4. TUJUAN DAN MANFAAT APLIKASI', heading_level=1))
        body.append(create_p('Tujuan: Menyediakan kanal e-business bagi UMKM pesisir, mengintegrasikan transaksi keranjang belanja multi-produk, menyajikan KPI keuangan bisnis lewat dashboard BI, serta mengoptimalkan distribusi pesanan berbasis metode TOPSIS.'))
        body.append(create_p('Manfaat: Menghindarkan risiko kerugian pembusukan produk rajungan basah, mempermudah konsumen bertransaksi aman via transfer terverifikasi, dan membantu pemilik UMKM memantau omset dan laba bersih secara akurat.'))
        body.append(create_p(''))

        # 5. Pengguna Aplikasi
        body.append(create_p('5. PENGGUNA APLIKASI (ROLE-BASED ACCESS CONTROL)', heading_level=1))
        body.append(create_p('1. Pembeli (Buyer): Akses katalog olahan laut, detail grade, keranjang belanja, checkout, upload bukti bayar, dan profil pembeli.', bullet=True))
        body.append(create_p('2. Pemilik Usaha (Owner): Akses penuh dashboard analitik BI, pengelolaan produk, buku kas operasional (expenses), manajemen pegawai RBAC, dan rekomendasi TOPSIS.', bullet=True))
        body.append(create_p('3. Pegawai Usaha (Employee): Pemrosesan pesanan, update status kirim, kasir penjualan tunai langsung, cetak nota resi, dan pengembalian stok saat pesanan dibatalkan.', bullet=True))
        body.append(create_p(''))

        # 6. Deskripsi Modul
        body.append(create_p('6. DESKRIPSI MODUL APLIKASI', heading_level=1))
        body.append(create_p('A. Modul e-Business: Katalog produk dinamis, detail grade olahan laut, Shopping Cart (/cart), Checkout pemesanan, riwayat pesanan & upload bukti transfer (/catalog/orders), dan profil pembeli (/profile).', bullet=True))
        body.append(create_p('B. Modul Manajemen Toko & Kas Operasional: Pengelolaan foto produk, kontrol stok, manajemen RBAC pegawai, dan pencatatan buku kas biaya es, garam, solar (FR-10).', bullet=True))
        body.append(create_p('C. Modul Business Intelligence (BI): Visualisasi grafik tren penjualan bulanan, kartu metrik KPI (Omset Rp 25,5jt+, Volume 101 kg, Laba Bersih), dan diagram donat porsi omset 3 UMKM Pamekasan.', bullet=True))
        body.append(create_p('D. Modul SPK TOPSIS: Layanan komputasi matematis perangkingan prioritas kirim pesanan (/owner/orders/spk-priority).', bullet=True))
        body.append(create_p(''))

        # 7. Formulasi TOPSIS
        body.append(create_p('7. FORMULASI MATEMATIS SPK METODE TOPSIS', heading_level=1))
        body.append(create_p('Kriteria: C1 Ongkir (Cost, 20%), C2 Jarak km (Cost, 25%), C3 Kuantitas kg (Benefit, 25%), C4 Urgensi Keawetan (Benefit, 30%). Skala Urgensi: Rajungan segar = 5, Teri basah = 4, Ikan kering = 2, Kerupuk = 1.'))
        body.append(create_p('Hasil Perhitungan Validasi 5 Sampel Pesanan (Ground Truth Indah):', bold=True))
        body.append(create_p('Rank 1: DO-001 (Rajungan Segar Pamekasan, 15 kg, 8 km) — Nilai Preferensi Vi = 0.9682 [Prioritas Sangat Tinggi]', bullet=True, indent=1))
        body.append(create_p('Rank 2: DO-003 (Ikan Kering Pamekasan, 10 kg, 8 km) — Nilai Preferensi Vi = 0.6275 [Prioritas Tinggi]', bullet=True, indent=1))
        body.append(create_p('Rank 3: DO-005 (Rajungan Segar Pamekasan, 2.5 kg, 8 km) — Nilai Preferensi Vi = 0.5848 [Prioritas Sedang]', bullet=True, indent=1))
        body.append(create_p('Rank 4: DO-002 (Ikan Teri Basah Sumenep, 8 kg, 55 km) — Nilai Preferensi Vi = 0.3916 [Prioritas Menengah]', bullet=True, indent=1))
        body.append(create_p('Rank 5: DO-004 (Kerupuk Ikan Sumenep, 2 kg, 55 km) — Nilai Preferensi Vi = 0.0523 [Prioritas Normal]', bullet=True, indent=1))
        body.append(create_p('Penyebut Normalisasi: C1 = 65.711,49; C2 = 79,01; C3 = 19,98; C4 = 8,43. Solusi Ideal Positif A+ = [0.0365; 0.0253; 0.1877; 0.1780]; A- = [0.1370; 0.1740; 0.0250; 0.0356].'))
        body.append(create_p(''))

        # 8. Arsitektur & Database
        body.append(create_p('8. ARSITEKTUR TEKNOLOGI DAN STRUKTUR DATABASE', heading_level=1))
        body.append(create_p('Arsitektur sistem dibangun di atas framework Laravel 12 dengan pemisahan Controller, Eloquent Models, Blade Views, dan Service Class (TopsisService.php).'))
        body.append(create_p('Basis data terpusat pada MySQL dengan 12 tabel terelasi: stores, users, store_memberships, categories, products, orders, order_items, expenses, sessions, cache, jobs, dan migrations.'))
        body.append(create_p(''))

        # 9. Panduan Penggunaan
        body.append(create_p('9. PANDUAN PENGGUNAAN SISTEM (USER MANUAL)', heading_level=1))
        body.append(create_p('Panduan Pembeli: Akses katalog -> Masukkan produk ke keranjang (/cart) -> Checkout isi alamat pengiriman -> Unggah foto bukti transfer di riwayat pesanan (/catalog/orders).', bullet=True))
        body.append(create_p('Panduan Pegawai: Login akun pegawai -> Verifikasi bukti bayar -> Ubah status pesanan menjadi diproses -> Cetak resi nota pengiriman -> Eksekusi pengiriman.', bullet=True))
        body.append(create_p('Panduan Pemilik (Owner): Login akun owner -> Pantau omset dan grafik penjualan di dashboard BI -> Buka menu Prioritas SPK TOPSIS untuk menentukan pesanan mana yang harus segera diberangkatkan kurir.', bullet=True))
        body.append(create_p(''))

        # 10. Status Pengembangan
        body.append(create_p('10. STATUS PENGEMBANGAN DAN PERNYATAAN CIPTAAN', heading_level=1))
        body.append(create_p('Program komputer SeaSupply telah selesai dibangun secara utuh (100%), telah melalui pengujian unit dan fitur terotomatisasi (Automated Feature Tests 8 passed, 74 assertions), serta siap didaftarkan sebagai Ciptaan Program Komputer pada Direktorat Jenderal Kekayaan Intelektual (DJKI) Kementerian Hukum dan HAM Republik Indonesia.'))

        # re-add sectPr
        body.append(sectPr)
        
        modified_xml = ET.tostring(tree, encoding='utf-8', xml_declaration=True)
        
    with zipfile.ZipFile(template_path, 'r') as zin:
        with zipfile.ZipFile(output_temp, 'w', compression=zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                if item.filename == 'word/document.xml':
                    zout.writestr(item.filename, modified_xml)
                else:
                    zout.writestr(item.filename, zin.read(item.filename))
                    
    target_1 = r'D:\tgs smstr 5\teknopeunerhip\Dokumentasi_HKI_SeaSupply_Final.docx'
    target_2 = r'D:\ProjectLaravel\SeaSupply\Dokumentasi_HKI_SeaSupply_Final.docx'
    shutil.copyfile(output_temp, target_1)
    shutil.copyfile(output_temp, target_2)
    os.remove(output_temp)
    print(f'Successfully generated Final HKI DOCX:')
    print(f'1. {target_1}')
    print(f'2. {target_2}')

if __name__ == '__main__':
    generate_week2_docx()
    generate_hki_docx()

