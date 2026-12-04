<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimulationSeeder extends Seeder
{
    /**
     * Seeder data simulasi riil 3 UMKM Olahan Laut di Pademawu, Pamekasan, Madura.
     * - Toko 1: Olahan Rajungan Hj. Abdul Aziz (omset Rp 23.325.750, gaji Rp 625.000)
     * - Toko 2: Ikan Kering Bapak Ismak (omset Rp 1.254.000, gaji Rp 700.000)
     * - Toko 3: Kerupuk Ikan Bapak Munir (omset Rp 1.000.000, gaji Rp 650.000)
     */
    public function run(): void
    {
        // 1. Akun Owner, Pegawai, dan Pembeli Madura (Pamekasan & Sumenep)
        $owner = User::firstOrCreate(
            ['email' => 'hasan@seasupply.local'],
            [
                'name'     => 'Pak Hasan',
                'phone'    => '0813-9876-5432',
                'password' => Hash::make('password123'),
            ]
        );

        $employee = User::firstOrCreate(
            ['email' => 'rian@seasupply.local'],
            [
                'name'     => 'Rian Hidayat',
                'phone'    => '0815-1234-5678',
                'password' => Hash::make('password123'),
            ]
        );

        $buyerSumenep = User::firstOrCreate(
            ['email' => 'siti.sumenep@seasupply.local'],
            [
                'name'     => 'Hj. Siti Aminah',
                'phone'    => '0819-3344-5566',
                'password' => Hash::make('password123'),
            ]
        );

        $buyerPamekasan = User::firstOrCreate(
            ['email' => 'ahmad.pamekasan@seasupply.local'],
            [
                'name'     => 'Ahmad Fauzi',
                'phone'    => '0852-7788-9900',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Kategori Produk
        $catRajungan = Category::firstOrCreate(['slug' => 'rajungan'], ['name' => 'Rajungan', 'icon' => '🦀', 'is_active' => true]);
        $catIkan     = Category::firstOrCreate(['slug' => 'ikan'], ['name' => 'Ikan Kering', 'icon' => '🐟', 'is_active' => true]);
        $catKerupuk  = Category::firstOrCreate(['slug' => 'kerupuk'], ['name' => 'Kerupuk Ikan', 'icon' => '🌾', 'is_active' => true]);

        // 3. Tiga Toko UMKM di Pademawu, Pamekasan, Madura
        $storeRajungan = Store::firstOrCreate(
            ['name' => 'Olahan Rajungan Hj. Abdul Aziz'],
            [
                'description'    => 'UMKM pengolah daging rajungan kupas pasteurisasi (7 grade ekspor & lokal) khas pesisir Pademawu.',
                'location_label' => 'Pademawu, Pamekasan, Madura',
                'is_active'      => true,
            ]
        );

        $storeIkan = Store::firstOrCreate(
            ['name' => 'Ikan Kering Bapak Ismak'],
            [
                'description'    => 'UMKM pengeringan ikan laut tradisional higienis khas Pademawu, Pamekasan.',
                'location_label' => 'Pademawu, Pamekasan, Madura',
                'is_active'      => true,
            ]
        );

        $storeKerupuk = Store::firstOrCreate(
            ['name' => 'Kerupuk Ikan Bapak Munir'],
            [
                'description'    => 'UMKM kerupuk ikan laut renyah tanpa pengawet dari Pademawu, Pamekasan.',
                'location_label' => 'Pademawu, Pamekasan, Madura',
                'is_active'      => true,
            ]
        );

        foreach ([$storeRajungan, $storeIkan, $storeKerupuk] as $umkm) {
            StoreMembership::firstOrCreate(
                ['store_id' => $umkm->id, 'user_id' => $owner->id],
                [
                    'role'        => 'owner',
                    'status'      => 'active',
                    'permissions' => ['*'],
                ]
            );

            StoreMembership::firstOrCreate(
                ['store_id' => $umkm->id, 'user_id' => $employee->id],
                [
                    'role'        => 'employee',
                    'status'      => 'active',
                    'permissions' => ['orders.read', 'orders.update_status', 'products.read'],
                ]
            );
        }

        // Hapus data toko/produk lama luar daerah (mis. Usaha Pak Hasan / Cirebon, Jawa Barat) & kategori tidak terpakai
        $legacyStores = Store::where('name', 'Usaha Pak Hasan')
            ->orWhere('location_label', 'like', '%Cirebon%')
            ->orWhere('location_label', 'like', '%Jawa Barat%')
            ->get();

        foreach ($legacyStores as $legacy) {
            Order::where('store_id', $legacy->id)->delete();
            Expense::where('store_id', $legacy->id)->delete();
            Product::withTrashed()->where('store_id', $legacy->id)->forceDelete();
            StoreMembership::where('store_id', $legacy->id)->delete();
            $legacy->delete();
        }

        Category::whereNotIn('slug', ['rajungan', 'ikan', 'kerupuk'])->delete();

        // 4. Produk Toko 1: 7 Grade Rajungan (COL, JB, JUS, BF, FW, SP, LM) — Harga sesuai data new.xlsx
        $rajunganGrades = [
            ['code' => 'COL', 'name' => 'Rajungan Grade COL (Colossal)',    'price' => 800000, 'stock' => 15],
            ['code' => 'JB',  'name' => 'Rajungan Grade JB (Jumbo)',        'price' => 750000, 'stock' => 20],
            ['code' => 'JUS', 'name' => 'Rajungan Grade JUS (Jumbo Super)', 'price' => 550000, 'stock' => 18],
            ['code' => 'BF',  'name' => 'Rajungan Grade BF (Backfin)',      'price' => 500000, 'stock' => 25],
            ['code' => 'FW',  'name' => 'Rajungan Grade FW (Flower)',       'price' => 600000, 'stock' => 30],
            ['code' => 'SP',  'name' => 'Rajungan Grade SP (Special)',      'price' => 500000, 'stock' => 35],
            ['code' => 'LM',  'name' => 'Rajungan Grade LM (Lump)',         'price' => 450000, 'stock' => 22],
        ];

        $rajunganProducts = [];
        foreach ($rajunganGrades as $g) {
            $rajunganProducts[$g['code']] = Product::updateOrCreate(
                ['store_id' => $storeRajungan->id, 'name' => $g['name']],
                [
                    'category_id'    => $catRajungan->id,
                    'description'    => 'Daging rajungan kupas grade ' . $g['code'] . ' segar dari Pademawu, Pamekasan.',
                    'price'          => $g['price'],
                    'unit'           => 'kg',
                    'stock_quantity' => $g['stock'],
                    'emoji'          => '🦀',
                    'gradient'       => 'linear-gradient(135deg,#FDE8D8,#F4C4A1)',
                    'is_active'      => true,
                ]
            );
        }

        // 5. Produk Toko 2: 5 Jenis Ikan Kering — Harga & nama sesuai data new.xlsx
        Product::withTrashed()
            ->where('store_id', $storeIkan->id)
            ->whereIn('name', ['Ikan Jenggelek Kering', 'Ikan Konol Kering'])
            ->forceDelete();

        $ikanTypes = [
            ['key' => 'teri_besar',  'name' => 'Ikan Teri Besar Kering',  'price' => 45000,  'stock' => 40],
            ['key' => 'teri_nasi',   'name' => 'Ikan Teri Nasi Kering',   'price' => 100000, 'stock' => 32],
            ['key' => 'jenggelek',   'name' => 'Ikan Kering Jenggelek',   'price' => 35000,  'stock' => 45],
            ['key' => 'konol',       'name' => 'Ikan Kering Konol',       'price' => 25000,  'stock' => 50],
            ['key' => 'lajur_kecil', 'name' => 'Ikan Lajur Kecil Kering', 'price' => 20000,  'stock' => 60],
        ];

        $ikanProducts = [];
        foreach ($ikanTypes as $i) {
            $ikanProducts[$i['key']] = Product::updateOrCreate(
                ['store_id' => $storeIkan->id, 'name' => $i['name']],
                [
                    'category_id'    => $catIkan->id,
                    'description'    => $i['name'] . ' olahan Bapak Ismak, Pademawu, Pamekasan.',
                    'price'          => $i['price'],
                    'unit'           => 'kg',
                    'stock_quantity' => $i['stock'],
                    'emoji'          => '🐟',
                    'gradient'       => 'linear-gradient(135deg,#D4E8F0,#A8D1E0)',
                    'is_active'      => true,
                ]
            );
        }

        // 6. Produk Toko 3: Kerupuk Ikan Original (Rp 40.000/kg sesuai data new.xlsx)
        $kerupukProduct = Product::updateOrCreate(
            ['store_id' => $storeKerupuk->id, 'name' => 'Kerupuk Ikan Original'],
            [
                'category_id'    => $catKerupuk->id,
                'description'    => 'Kerupuk ikan original renyah buatan Bapak Munir, Pademawu, Pamekasan.',
                'price'          => 40000,
                'unit'           => 'kg',
                'stock_quantity' => 120,
                'emoji'          => '🌾',
                'gradient'       => 'linear-gradient(135deg,#F4E9CD,#E8D5A3)',
                'is_active'      => true,
            ]
        );

        // 7. Pengeluaran Operasional & Gaji Pegawai 3 UMKM
        $expenses = [
            [
                'store_id' => $storeRajungan->id,
                'title'    => 'Gaji Pegawai Pengupas Rajungan',
                'category' => 'other',
                'amount'   => 625000,
                'date'     => now()->subDays(5)->toDateString(),
                'notes'    => 'Gaji mingguan staf Olahan Rajungan Hj. Abdul Aziz',
            ],
            [
                'store_id' => $storeRajungan->id,
                'title'    => 'Es Batu & Cold Box Pengawet Rajungan',
                'category' => 'es_batu',
                'amount'   => 185000,
                'date'     => now()->subDays(3)->toDateString(),
                'notes'    => 'Kebutuhan pendingin rajungan kupas',
            ],
            [
                'store_id' => $storeIkan->id,
                'title'    => 'Gaji Pegawai Penjemuran Ikan Kering',
                'category' => 'other',
                'amount'   => 700000,
                'date'     => now()->subDays(5)->toDateString(),
                'notes'    => 'Gaji staf Ikan Kering Bapak Ismak',
            ],
            [
                'store_id' => $storeIkan->id,
                'title'    => 'Garam Pengering Ikan Laut',
                'category' => 'garam',
                'amount'   => 95000,
                'date'     => now()->subDays(4)->toDateString(),
                'notes'    => 'Stok garam pengeringan Pademawu',
            ],
            [
                'store_id' => $storeKerupuk->id,
                'title'    => 'Gaji Pegawai Produksi Kerupuk Ikan',
                'category' => 'other',
                'amount'   => 650000,
                'date'     => now()->subDays(5)->toDateString(),
                'notes'    => 'Gaji staf Kerupuk Ikan Bapak Munir',
            ],
            [
                'store_id' => $storeKerupuk->id,
                'title'    => 'Plastik Kemasan & Label Kerupuk',
                'category' => 'packing',
                'amount'   => 120000,
                'date'     => now()->subDays(2)->toDateString(),
                'notes'    => 'Kemasan 1 kg & 500 gr',
            ],
        ];

        foreach ($expenses as $exp) {
            Expense::firstOrCreate(
                ['store_id' => $exp['store_id'], 'title' => $exp['title']],
                array_merge($exp, ['created_by' => $owner->id])
            );
        }

        // 8. Transaksi Sampel Simulasi (TR-RJ-001, TR-IK-001, TR-KI-001) & Data Omset Konsolidasi
        $sampleOrders = [
            // Toko 1: Rajungan (Total Omset: Rp 23.325.750)
            [
                'order_code'       => 'TR-RJ-001',
                'store'            => $storeRajungan,
                'buyer'            => $buyerSumenep,
                'status'           => 'processing',
                'recipient_name'   => 'Hj. Siti Aminah (Resto Pesisir)',
                'recipient_phone'  => '0819-3344-5566',
                'delivery_address' => 'Jl. Trunojoyo No. 45, Kota Sumenep, Madura',
                'buyer_note'       => 'Prioritas kirim pakai box es, rajungan segar',
                'subtotal'         => 11400000,
                'items'            => [
                    ['product' => $rajunganProducts['COL'], 'qty' => 20, 'line_total' => 7600000],
                    ['product' => $rajunganProducts['JB'],  'qty' => 11, 'line_total' => 3800000],
                ],
            ],
            [
                'order_code'       => 'TR-RJ-002',
                'store'            => $storeRajungan,
                'buyer'            => $buyerPamekasan,
                'status'           => 'processing',
                'recipient_name'   => 'Ahmad Fauzi (Depot Laut)',
                'recipient_phone'  => '0852-7788-9900',
                'delivery_address' => 'Jl. Kabupaten No. 12, Pamekasan, Madura',
                'buyer_note'       => 'Pengiriman lokal Pamekasan pagi hari',
                'subtotal'         => 11925750,
                'items'            => [
                    ['product' => $rajunganProducts['BF'], 'qty' => 25, 'line_total' => 6500000],
                    ['product' => $rajunganProducts['LM'], 'qty' => 19, 'line_total' => 5425750],
                ],
            ],
            // Toko 2: Ikan Kering (Total Omset: Rp 1.254.000)
            [
                'order_code'       => 'TR-IK-001',
                'store'            => $storeIkan,
                'buyer'            => $buyerPamekasan,
                'status'           => 'processing',
                'recipient_name'   => 'Toko Sembako Barokah',
                'recipient_phone'  => '0812-4500-1122',
                'delivery_address' => 'Pasar Kolpajung Blok B, Pamekasan, Madura',
                'buyer_note'       => 'Kemas karung rapi',
                'subtotal'         => 1254000,
                'items'            => [
                    ['product' => $ikanProducts['teri_nasi'],   'qty' => 8,  'line_total' => 680000],
                    ['product' => $ikanProducts['teri_besar'],  'qty' => 6,  'line_total' => 390000],
                    ['product' => $ikanProducts['lajur_kecil'], 'qty' => 5,  'line_total' => 184000],
                ],
            ],
            // Toko 3: Kerupuk Ikan (Total Omset: Rp 1.000.000)
            [
                'order_code'       => 'TR-KI-001',
                'store'            => $storeKerupuk,
                'buyer'            => $buyerSumenep,
                'status'           => 'processing',
                'recipient_name'   => 'Oleh-Oleh Khas Madura Jaya',
                'recipient_phone'  => '0878-5500-2233',
                'delivery_address' => 'Jl. Diponegoro No. 88, Sumenep, Madura',
                'buyer_note'       => 'Jangan tertindih barang berat',
                'subtotal'         => 1000000,
                'items'            => [
                    ['product' => $kerupukProduct, 'qty' => 25, 'line_total' => 1000000],
                ],
            ],
        ];

        foreach ($sampleOrders as $ord) {
            $order = Order::firstOrCreate(
                ['order_code' => $ord['order_code']],
                [
                    'store_id'         => $ord['store']->id,
                    'buyer_user_id'    => $ord['buyer']->id,
                    'status'           => $ord['status'],
                    'subtotal'         => $ord['subtotal'],
                    'recipient_name'   => $ord['recipient_name'],
                    'recipient_phone'  => $ord['recipient_phone'],
                    'delivery_address' => $ord['delivery_address'],
                    'buyer_note'       => $ord['buyer_note'],
                ]
            );

            if ($order->items()->count() === 0) {
                foreach ($ord['items'] as $item) {
                    $p = $item['product'];
                    OrderItem::create([
                        'order_id'              => $order->id,
                        'product_id'            => $p->id,
                        'product_name_snapshot' => $p->name,
                        'unit_price_snapshot'   => $p->price,
                        'unit_snapshot'         => $p->unit,
                        'quantity'              => $item['qty'],
                        'line_total'            => $item['line_total'],
                    ]);
                }
            }
        }
    }
}
