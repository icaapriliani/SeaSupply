<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Store;
use App\Models\Product;
use App\Models\Order;
use App\Models\Category;
use App\Models\StoreMembership;
use App\Models\User;
use App\Models\Expense;
use App\Services\TopsisService;
use Illuminate\Support\Facades\Auth;

class OwnerController extends Controller
{
    private function getOwnerStore(): Store
    {
        $userId = Auth::id();
        if ($userId) {
            $memberStoreId = StoreMembership::where('user_id', $userId)
                ->where('role', 'owner')
                ->where('status', 'active')
                ->value('store_id');

            if ($memberStoreId) {
                $ownedStore = Store::find($memberStoreId);
                if ($ownedStore) {
                    return $ownedStore;
                }
            }
        }

        return Store::firstOrCreate(
            ['name' => 'Usaha Pak Hasan'],
            [
                'location_label' => 'Pademawu, Pamekasan, Madura',
                'is_active'      => true,
            ]
        );
    }

    /**
     * GET /owner/dashboard (Wireframe C)
     */
    public function dashboard()
    {
        $store = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);

        $activeProductsCount = Product::whereIn('store_id', $storeIds)
            ->where('is_active', true)
            ->count();

        $incomingOrdersCount = Order::whereIn('store_id', $storeIds)
            ->whereIn('status', ['pending', 'processing'])
            ->count();

        $totalSales = Order::whereIn('store_id', $storeIds)
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $stats = [
            'active_products_count' => $activeProductsCount,
            'incoming_orders_count' => $incomingOrdersCount,
            'total_sales'           => (int) $totalSales,
        ];

        $orders = Order::with(['items', 'buyer', 'store'])
            ->whereIn('store_id', $storeIds)
            ->latest()
            ->take(8)
            ->get();

        $recentOrders = $orders->map(function ($o) {
            $firstItem = $o->items->first();
            return [
                'id'           => $o->id,
                'order_code'   => $o->order_code,
                'store_name'   => $o->store?->name ?? 'UMKM SeaSupply',
                'buyer_name'   => $o->recipient_name ?? ($o->buyer?->name ?? 'Pembeli'),
                'buyer_phone'  => $o->recipient_phone ?? '0812-3456-7890',
                'item_name'    => $firstItem?->product_name_snapshot ?? 'Produk Olahan Laut',
                'quantity'     => $firstItem?->quantity ?? 1,
                'unit'         => $firstItem?->unit_snapshot ?? 'kg',
                'total_amount' => $o->subtotal,
                'status'       => $o->status,
                'date'         => $o->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            ];
        });

        $bi = $this->buildBusinessIntelligenceData($store);

        return view('owner.dashboard', compact('stats', 'recentOrders', 'bi'));
    }

    /**
     * GET /owner/products (Daftar Produk Toko Lengkap)
     */
    public function products()
    {
        $store = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);

        $products = Product::with(['category', 'store'])
            ->whereIn('store_id', $storeIds)
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($p) {
                return [
                    'id'          => $p->id,
                    'name'        => $p->name,
                    'store_name'  => $p->store?->name ?? 'UMKM SeaSupply',
                    'category'    => $p->category?->name ?? 'Olahan Laut',
                    'price'       => $p->price,
                    'unit'        => $p->unit,
                    'stock'       => $p->stock_quantity,
                    'is_active'   => $p->is_active,
                    'image_url'   => $p->image_url,
                    'emoji'       => $p->emoji ?? '🐟',
                    'gradient'    => $p->gradient ?? 'linear-gradient(135deg,#D4E8F0,#A8D1E0)',
                    'description' => $p->description,
                ];
            });

        return view('owner.products', compact('products'));
    }

    /**
     * POST /owner/products (Tambah Produk Baru ke Database dengan Upload Foto & Sanitasi XSS)
     */
    public function storeProduct(Request $request)
    {
        $store = $this->getOwnerStore();

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'category'    => 'required|string',
            'unit'        => 'required|string|max:20',
            'price'       => 'required|integer|min:0',
            'stock'       => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Sanitasi input form produk untuk mencegah celah keamanan XSS
        $cleanName        = strip_tags(trim($validated['name']));
        $cleanUnit        = strip_tags(trim($validated['unit']));
        $cleanDescription = isset($validated['description']) ? strip_tags(trim($validated['description'])) : '';

        $category = Category::where('name', $validated['category'])->first()
            ?? Category::first();

        $emojiMap = [
            'Rajungan'     => '🦀',
            'Ikan Kering'  => '🐟',
            'Kerupuk Ikan' => '🌾',
            'Udang Olahan' => '🦐',
            'Cumi-cumi'    => '🦑',
            'Kepiting'     => '🦞',
        ];

        // Logic penyimpanan file foto produk ke storage/app/public/products
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'store_id'       => $store->id,
            'category_id'    => $category->id,
            'name'           => $cleanName,
            'description'    => $cleanDescription,
            'price'          => $validated['price'],
            'unit'           => $cleanUnit ?: 'kg',
            'stock_quantity' => $validated['stock'],
            'image_url'      => $imagePath,
            'emoji'          => $emojiMap[$validated['category']] ?? '🐟',
            'gradient'       => 'linear-gradient(135deg,#D4E8F0,#A8D1E0)',
            'is_active'      => true,
        ]);

        return response()->json([
            'data'    => $product,
            'message' => "Produk '{$product->name}' berhasil ditambahkan ke database.",
        ], 201);
    }

    /**
     * PATCH/POST /owner/products/{id} (Edit Produk dengan Upload Foto Baru & Sanitasi XSS)
     */
    public function updateProduct(Request $request, $id)
    {
        $store = $this->getOwnerStore();
        $product = Product::whereIn('store_id', $this->getOwnedStoreIds($store))->findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'price'       => 'required|integer|min:0',
            'stock'       => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Sanitasi input teks untuk mencegah celah keamanan XSS
        $cleanName        = strip_tags(trim($validated['name']));
        $cleanDescription = isset($validated['description']) ? strip_tags(trim($validated['description'])) : '';

        $updateData = [
            'name'           => $cleanName,
            'price'          => $validated['price'],
            'stock_quantity' => $validated['stock'],
            'description'    => $cleanDescription,
        ];

        // Jika ada unggahan gambar baru, simpan file baru dan hapus file lama
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');

            if ($product->image_url && Storage::disk('public')->exists($product->image_url)) {
                Storage::disk('public')->delete($product->image_url);
            }

            $updateData['image_url'] = $newImagePath;
        }

        $product->update($updateData);

        return response()->json([
            'data'    => $product,
            'message' => "Produk '{$product->name}' berhasil diperbarui.",
        ]);
    }

    /**
     * DELETE /owner/products/{id} (Hapus Produk Permanen dari Katalog & Database; Histori Order Tetap Aman)
     */
    public function destroyProduct($id)
    {
        $store = $this->getOwnerStore();
        $product = Product::withTrashed()->whereIn('store_id', $this->getOwnedStoreIds($store))->findOrFail($id);

        $name = $product->name;

        if ($product->image_url) {
            $relativePath = ltrim(str_replace('/storage/', '', parse_url($product->image_url, PHP_URL_PATH) ?? ''), '/');
            if ($relativePath && Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }

        // Hapus permanen baris produk dari tabel MySQL (order_items.product_id otomatis NULL via nullOnDelete)
        $product->forceDelete();

        return response()->json([
            'message' => "Produk '{$name}' berhasil dihapus dari katalog dan database.",
        ]);
    }

    /**
     * GET /owner/orders (Daftar Pesanan Toko Lengkap)
     */
    public function orders(Request $request)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);
        $status   = $request->input('status', 'all');

        $allOrders = Order::with(['items', 'buyer', 'store'])
            ->whereIn('store_id', $storeIds)
            ->latest()
            ->get()
            ->map(function ($o) {
                $firstItem = $o->items->first();
                return [
                    'id'               => $o->id,
                    'order_code'       => $o->order_code,
                    'store_name'       => $o->store?->name ?? 'UMKM SeaSupply',
                    'buyer_name'       => $o->recipient_name ?? ($o->buyer?->name ?? 'Pembeli'),
                    'buyer_phone'      => $o->recipient_phone ?? '0812-3456-7890',
                    'item_name'        => $firstItem?->product_name_snapshot ?? 'Produk Olahan Laut',
                    'quantity'         => $firstItem?->quantity ?? 1,
                    'unit'             => $firstItem?->unit_snapshot ?? 'kg',
                    'total_amount'     => $o->subtotal,
                    'status'           => $o->status,
                    'payment_proof'    => $o->payment_proof ? Storage::url($o->payment_proof) : null,
                    'transaction_type' => $o->transaction_type ?? 'online',
                    'date'             => $o->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                ];
            });

        $counts = [
            'pending'    => $allOrders->where('status', 'pending')->count(),
            'processing' => $allOrders->where('status', 'processing')->count(),
            'shipped'    => $allOrders->where('status', 'shipped')->count(),
            'completed'  => $allOrders->where('status', 'completed')->count(),
        ];

        if ($status && $status !== 'all') {
            $filteredOrders = $allOrders->filter(fn($o) => $o['status'] === $status)->values();
        } else {
            $filteredOrders = $allOrders;
        }

        return view('owner.orders', [
            'orders'    => $filteredOrders,
            'allOrders' => $allOrders,
            'counts'    => $counts,
        ]);
    }

    /**
     * PATCH /owner/orders/{orderCode}/status (Update Status Pesanan dengan Logika Pengembalian Stok)
     */
    public function updateOrderStatus(Request $request, $orderCode)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,processing,shipped,completed,cancelled',
        ]);

        $store = $this->getOwnerStore();
        $order = Order::with('items')
            ->whereIn('store_id', $this->getOwnedStoreIds($store))
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return DB::transaction(function () use ($order, $validated) {
            $oldStatus = $order->status;
            $newStatus = $validated['status'];

            if ($errMsg = $order->validateStatusTransition($newStatus)) {
                return response()->json([
                    'error' => [
                        'code'    => 'PAYMENT_REQUIRED',
                        'message' => $errMsg,
                    ],
                    'message' => $errMsg,
                ], 422);
            }

            // Logika Pengembalian Stok pada Pembatalan:
            // Jika status pesanan diubah menjadi cancelled (Dibatalkan), kembalikan kuantitas stok ke tabel products.
            if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);
                        if ($product) {
                            $product->stock_quantity += $item->quantity;
                            $product->save();
                        }
                    }
                }
            }
            // Jika pesanan yang tadinya cancelled diaktifkan kembali
            elseif ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                // Periksa apakah stok mencukupi
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);
                        if ($product && $product->stock_quantity < $item->quantity) {
                            return response()->json([
                                'error' => [
                                    'code'    => 'INSUFFICIENT_STOCK',
                                    'message' => "Stok produk '{$product->name}' tidak mencukupi untuk mengaktifkan kembali pesanan.",
                                ]
                            ], 400);
                        }
                    }
                }

                // Kurangi stok kembali
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);
                        if ($product) {
                            $product->stock_quantity = max(0, $product->stock_quantity - $item->quantity);
                            $product->save();
                        }
                    }
                }
            }

            $order->status = $newStatus;
            $order->save();

            $msg = "Status pesanan #{$order->order_code} berhasil diperbarui menjadi {$order->status}.";
            if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                $msg .= " Kuantitas stok produk telah dikembalikan otomatis ke katalog.";
            }

            return response()->json([
                'data'    => $order,
                'message' => $msg,
            ]);
        });
    }

    public function finance(Request $request)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);
        $period   = $request->input('period', 'all');

        $query = Order::with('items')->whereIn('store_id', $storeIds);

        $now = now();
        $periodLabel = 'Sepanjang Waktu';

        if ($period === 'today') {
            $query->whereDate('created_at', $now->toDateString());
            $periodLabel = 'Hari Ini (' . $now->format('d M Y') . ')';
        } elseif ($period === 'week') {
            $query->where('created_at', '>=', $now->copy()->subDays(7));
            $periodLabel = '7 Hari Terakhir';
        } elseif ($period === 'month') {
            $query->where('created_at', '>=', $now->copy()->startOfMonth());
            $periodLabel = 'Bulan Ini (' . $now->format('M Y') . ')';
        }

        $orders = $query->get();

        $allOrdersCount = $orders->count();
        $paidOrders = $orders->where('status', '!=', 'cancelled');
        $paidOrdersCount = $paidOrders->count();
        $totalSales = $paidOrders->sum('subtotal');
        $aov = $paidOrdersCount > 0 ? (int) ($totalSales / $paidOrdersCount) : 0;

        // Hitung total berat/kuantitas & breakdown per produk
        $productStats = [];
        $totalWeight = 0;

        foreach ($paidOrders as $order) {
            foreach ($order->items as $item) {
                $pName = $item->product_name_snapshot;
                $totalWeight += $item->quantity;

                if (!isset($productStats[$pName])) {
                    $productStats[$pName] = [
                        'name'          => $pName,
                        'price'         => $item->unit_price_snapshot,
                        'unit'          => $item->unit_snapshot,
                        'total_qty'     => 0,
                        'total_revenue' => 0,
                    ];
                }

                $productStats[$pName]['total_qty'] += $item->quantity;
                $productStats[$pName]['total_revenue'] += $item->line_total;
            }
        }

        // Urutkan produk terlaris berdasarkan revenue tertinggi
        usort($productStats, fn($a, $b) => $b['total_revenue'] <=> $a['total_revenue']);

        $metrics = [
            'total_sales'         => (int) $totalSales,
            'paid_orders_count'   => $paidOrdersCount,
            'all_orders_count'    => $allOrdersCount,
            'total_weight_kg'     => $totalWeight,
            'average_order_value' => $aov,
        ];

        $bi = $this->buildBusinessIntelligenceData($store);

        return view('owner.finance', [
            'metrics'     => $metrics,
            'topProducts' => array_values($productStats),
            'periodLabel' => $periodLabel,
            'period'      => $period,
            'bi'          => $bi,
        ]);
    }

    public function employees()
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);

        $memberships = StoreMembership::with('user')
            ->whereIn('store_id', $storeIds)
            ->where('role', 'employee')
            ->latest()
            ->get()
            ->unique('user_id')
            ->values();

        $employees = $memberships->map(function ($m) {
            return [
                'id'          => $m->id,
                'user_id'     => $m->user_id,
                'name'        => $m->user?->name ?? 'Pegawai',
                'email'       => $m->user?->email ?? '-',
                'role'        => 'Staf Operasional',
                'permissions' => $m->permissions ?? ['orders.read'],
                'status'      => $m->status,
                'created_at'  => $m->created_at?->format('d M Y') ?? '-',
            ];
        });

        return view('owner.employees', compact('employees'));
    }

    /**
     * POST /owner/employees (Owner Menambah Pegawai Baru)
     */
    public function storeEmployee(Request $request)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email',
            'password'      => 'required|string|min:5',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|in:orders.read,orders.update_status,products.read',
        ]);

        $cleanName  = strip_tags(trim($validated['name']));
        $cleanEmail = trim(strtolower($validated['email']));

        $user = User::create([
            'name'     => $cleanName,
            'email'    => $cleanEmail,
            'password' => Hash::make($validated['password']),
        ]);

        $permissions = $validated['permissions'] ?? ['orders.read'];
        if (empty($permissions)) {
            $permissions = ['orders.read'];
        }

        $primaryMembership = null;
        foreach ($storeIds as $sid) {
            $m = StoreMembership::create([
                'store_id'    => $sid,
                'user_id'     => $user->id,
                'role'        => 'employee',
                'status'      => 'active',
                'permissions' => array_values($permissions),
            ]);
            if (!$primaryMembership) {
                $primaryMembership = $m;
            }
        }

        return response()->json([
            'data' => [
                'id'          => $primaryMembership->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'role'        => 'Staf Operasional',
                'permissions' => $primaryMembership->permissions,
                'status'      => $primaryMembership->status,
            ],
            'message' => "Pegawai '{$user->name}' berhasil ditambahkan ke toko.",
        ], 201);
    }

    /**
     * PATCH /owner/employees/{id} (Update Hak Akses & Status Pegawai)
     */
    public function updateEmployee(Request $request, $id)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);
        $membership = StoreMembership::with('user')
            ->whereIn('store_id', $storeIds)
            ->where('role', 'employee')
            ->findOrFail($id);

        $validated = $request->validate([
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|in:orders.read,orders.update_status,products.read',
            'status'        => 'nullable|in:active,inactive',
        ]);

        $related = StoreMembership::whereIn('store_id', $storeIds)
            ->where('user_id', $membership->user_id)
            ->where('role', 'employee')
            ->get();

        foreach ($related as $rel) {
            if (isset($validated['permissions'])) {
                $rel->permissions = array_values($validated['permissions']);
            }
            if (isset($validated['status'])) {
                $rel->status = $validated['status'];
            }
            $rel->save();
        }
        $membership->refresh();

        return response()->json([
            'data'    => $membership,
            'message' => "Hak akses untuk pegawai '{$membership->user?->name}' berhasil diperbarui.",
        ]);
    }

    /**
     * DELETE /owner/employees/{id} (Hapus Pegawai dari Toko)
     */
    public function destroyEmployee($id)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);
        $membership = StoreMembership::with('user')
            ->whereIn('store_id', $storeIds)
            ->where('role', 'employee')
            ->findOrFail($id);

        $employeeName = $membership->user?->name ?? 'Pegawai';
        StoreMembership::whereIn('store_id', $storeIds)
            ->where('user_id', $membership->user_id)
            ->where('role', 'employee')
            ->delete();

        return response()->json([
            'message' => "Pegawai '{$employeeName}' berhasil dihapus dari daftar pegawai toko.",
        ]);
    }

    // =========================================================================
    // FR-10: Buku Kas Operasional
    // =========================================================================

    /**
     * GET /owner/expenses
     * Daftar pengeluaran + kalkulasi kas bersih
     */
    public function expenses(Request $request)
    {
        $store    = $this->getOwnerStore();
        $storeIds = $this->getOwnedStoreIds($store);

        $period = $request->get('period', 'this_month');
        [$start, $end] = $this->resolvePeriod($period, $request);

        $expenses = Expense::whereIn('store_id', $storeIds)
            ->forPeriod($start, $end)
            ->with('creator')
            ->orderBy('date', 'desc')
            ->get();

        // Total pemasukan dari pesanan (non-cancelled) dalam periode
        $totalIncome = Order::whereIn('store_id', $storeIds)
            ->whereNotIn('status', ['cancelled'])
            ->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->sum('subtotal');

        $totalExpenses = $expenses->sum('amount');
        $netCash       = $totalIncome - $totalExpenses;

        return response()->json([
            'data' => [
                'expenses'       => $expenses,
                'total_income'   => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_cash'       => $netCash,
                'period'         => ['start' => $start, 'end' => $end],
                'categories'     => Expense::CATEGORIES,
            ],
            'message' => 'OK',
        ]);
    }

    /**
     * POST /owner/expenses
     */
    public function storeExpense(Request $request)
    {
        $store = $this->getOwnerStore();

        $validated = $request->validate([
            'title'    => 'required|string|max:200',
            'category' => 'required|string|in:es_batu,garam,packing,transport,other',
            'amount'   => 'required|integer|min:500',
            'date'     => 'required|date',
            'notes'    => 'nullable|string|max:1000',
        ]);

        $expense = DB::transaction(function () use ($store, $validated) {
            return Expense::create([
                'store_id'   => $store->id,
                'title'      => strip_tags($validated['title']),
                'category'   => $validated['category'],
                'amount'     => $validated['amount'],
                'date'       => $validated['date'],
                'notes'      => isset($validated['notes']) ? strip_tags($validated['notes']) : null,
                'created_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'data'    => $expense,
            'message' => "Pengeluaran '{$expense->title}' berhasil dicatat.",
        ], 201);
    }

    /**
     * DELETE /owner/expenses/{id}
     */
    public function destroyExpense(int $id)
    {
        $store   = $this->getOwnerStore();
        $expense = Expense::whereIn('store_id', $this->getOwnedStoreIds($store))->findOrFail($id);
        $title   = $expense->title;
        $expense->delete();

        return response()->json([
            'message' => "Pengeluaran '{$title}' berhasil dihapus.",
        ]);
    }

    // =========================================================================
    // Verifikasi Bukti Pembayaran
    // =========================================================================

    /**
     * PATCH /owner/orders/{orderCode}/verify-payment
     */
    public function verifyPayment(Request $request, string $orderCode)
    {
        $store = $this->getOwnerStore();
        $order = Order::whereIn('store_id', $this->getOwnedStoreIds($store))
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $request->validate([
            'action' => 'required|in:approve,reject',
        ]);

        if ($request->action === 'approve') {
            if (!$order->hasCompletedPayment()) {
                return response()->json([
                    'error'   => ['code' => 'PAYMENT_REQUIRED', 'message' => 'Pembeli belum mengunggah bukti pembayaran.'],
                    'message' => 'Pembeli belum mengunggah bukti pembayaran.',
                ], 422);
            }
            $order->status = 'processing';
            $order->save();
            $message = "Pembayaran pesanan {$orderCode} disetujui. Status: Processing.";
        } else {
            // Tolak: kembalikan ke pending, hapus bukti agar pembeli bisa upload ulang
            $order->payment_proof = null;
            $order->save();
            $message = "Bukti pembayaran pesanan {$orderCode} ditolak. Pembeli perlu mengunggah ulang.";
        }

        return response()->json(['data' => $order, 'message' => $message]);
    }

    // ─── Period helper ─────────────────────────────────────────────────────────

    private function resolvePeriod(string $period, Request $request): array
    {
        return match ($period) {
            'this_month'  => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'last_month'  => [now()->subMonth()->startOfMonth()->toDateString(), now()->subMonth()->endOfMonth()->toDateString()],
            'this_year'   => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
            'custom'      => [$request->get('start_date', now()->startOfMonth()->toDateString()), $request->get('end_date', now()->toDateString())],
            default       => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
        };
    }

    // =========================================================================
    // Business Intelligence (BI), SPK TOPSIS Priority & Print Receipt
    // =========================================================================

    /**
     * GET /owner/orders/spk-priority (Tabel Rekomendasi SPK TOPSIS)
     */
    public function spkPriority(Request $request, TopsisService $topsisService)
    {
        $store = $this->getOwnerStore();
        $ownerStoreIds = $this->getOwnedStoreIds($store);

        // Prioritaskan pesanan berstatus 'processing' atau 'paid' lintas toko milik owner
        $dbOrders = Order::with(['items', 'buyer', 'store'])
            ->whereIn('store_id', $ownerStoreIds)
            ->whereIn('status', ['processing', 'paid'])
            ->latest()
            ->get();

        // Fallback jika belum ada yang berstatus processing/paid: ambil pending/aktif
        if ($dbOrders->isEmpty()) {
            $dbOrders = Order::with(['items', 'buyer', 'store'])
                ->whereIn('store_id', $ownerStoreIds)
                ->where('status', '!=', 'cancelled')
                ->latest()
                ->take(10)
                ->get();
        }

        $topsisResult = $topsisService->calculateWithDetails($dbOrders);
        $rankedOrders = $topsisResult['ranked_orders'];

        $counts = [
            'all'     => Order::whereIn('store_id', $ownerStoreIds)->count(),
            'pending' => Order::whereIn('store_id', $ownerStoreIds)->where('status', 'pending')->count(),
            'high'    => collect($rankedOrders)->where('priority_badge', 'Tinggi')->count(),
            'medium'  => collect($rankedOrders)->where('priority_badge', 'Sedang')->count(),
            'normal'  => collect($rankedOrders)->where('priority_badge', 'Normal')->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'data' => [
                    'ranked_orders'     => $rankedOrders,
                    'criteria'          => $topsisResult['criteria'],
                    'normalized_matrix' => $topsisResult['normalized_matrix'],
                    'weighted_matrix'   => $topsisResult['weighted_matrix'],
                    'ideal_positive'    => $topsisResult['ideal_positive'],
                    'ideal_negative'    => $topsisResult['ideal_negative'],
                    'counts'            => $counts,
                ],
                'message' => 'OK',
            ]);
        }

        return view('owner.orders_spk', [
            'rankedOrders'    => $rankedOrders,
            'counts'          => $counts,
            'store'           => $store,
            'indahSimulation' => $topsisService->getIndahSimulationData(),
        ]);
    }

    /**
     * GET /owner/finance/summary
     * Endpoint agregasi data omset penjualan, beban operasional (expenses),
     * estimasi gaji pegawai, serta laba bersih untuk grafik visual dashboard BI.
     */
    public function financialSummary(Request $request)
    {
        $store = $this->getOwnerStore();
        $summary = $this->buildConsolidatedFinancialSummary($store);

        return response()->json([
            'data'    => $summary,
            'message' => 'OK',
        ]);
    }

    /**
     * Daftar ID seluruh toko yang dimiliki owner (termasuk 3 UMKM simulasi jika sudah di-seed)
     */
    private function getOwnedStoreIds(Store $primaryStore): array
    {
        $userId = Auth::id();
        if ($userId) {
            $memberStoreIds = StoreMembership::where('user_id', $userId)
                ->where('role', 'owner')
                ->where('status', 'active')
                ->pluck('store_id')
                ->all();

            if (!empty($memberStoreIds)) {
                return array_values(array_unique(array_merge([$primaryStore->id], $memberStoreIds)));
            }
        }

        return [$primaryStore->id];
    }

    /**
     * Agregasi keuangan riil dari tabel stores, orders, order_items, dan expenses
     */
    private function buildConsolidatedFinancialSummary(Store $primaryStore): array
    {
        $storeIds = $this->getOwnedStoreIds($primaryStore);
        $stores = Store::whereIn('id', $storeIds)->get();

        $totalOmzet = (int) Order::whereIn('store_id', $storeIds)
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $allExpenses = Expense::whereIn('store_id', $storeIds)->get();
        $totalExpenses = (int) $allExpenses->sum('amount');

        // Pisahkan gaji pegawai (jika tercatat di expenses) vs beban operasional non-gaji
        $salaryExpenses = (int) $allExpenses->filter(function ($exp) {
            return str_contains(strtolower($exp->title), 'gaji');
        })->sum('amount');

        $operationalExpenses = max(0, $totalExpenses - $salaryExpenses);

        // Jika gaji belum tercatat di tabel expenses, gunakan estimasi gaji standar 3 UMKM (625rb + 700rb + 650rb)
        $estimatedSalaries = $salaryExpenses > 0 ? $salaryExpenses : 1975000;
        $netProfit = $totalOmzet - $operationalExpenses - $estimatedSalaries;

        $totalVolumeKg = (float) Order::whereIn('store_id', $storeIds)
            ->where('status', '!=', 'cancelled')
            ->with('items')
            ->get()
            ->sum(fn ($o) => $o->items->sum('quantity'));

        $umkmBreakdown = $stores->map(function ($s) {
            $omzet = (int) Order::where('store_id', $s->id)
                ->where('status', '!=', 'cancelled')
                ->sum('subtotal');
            $storeExpenses = (int) Expense::where('store_id', $s->id)->sum('amount');

            return [
                'store_id'       => $s->id,
                'name'           => $s->name,
                'location_label' => $s->location_label,
                'omzet'          => $omzet,
                'expenses'       => $storeExpenses,
                'net_profit'     => $omzet - $storeExpenses,
            ];
        })->values();

        return [
            'total_omzet'          => $totalOmzet,
            'total_volume_kg'      => $totalVolumeKg,
            'operational_expenses' => $operationalExpenses,
            'estimated_salaries'   => $estimatedSalaries,
            'total_expenses'       => $totalExpenses,
            'net_profit'           => $netProfit,
            'umkm_breakdown'       => $umkmBreakdown,
        ];
    }

    /**
     * GET /owner/orders/{orderCode}/receipt (Template Cetak Nota / Resi Pengiriman)
     */
    public function printReceipt(string $orderCode)
    {
        $store = $this->getOwnerStore();

        $order = Order::with(['items', 'buyer', 'store'])
            ->whereIn('store_id', $this->getOwnedStoreIds($store))
            ->where('order_code', $orderCode)
            ->firstOrFail();

        $totalWeight = $order->items->sum('quantity');
        $distanceKm  = app(TopsisService::class)->estimateDistanceKm($order->delivery_address ?? '');

        return view('owner.receipt', [
            'order'       => $order,
            'store'       => $order->store ?? $store,
            'totalWeight' => $totalWeight,
            'distanceKm'  => $distanceKm,
        ]);
    }

    /**
     * Membangun data Business Intelligence (BI) Konsolidasi 3 UMKM Pademawu, Pamekasan
     */
    private function buildBusinessIntelligenceData(Store $store): array
    {
        $storeIds      = $this->getOwnedStoreIds($store);
        $totalExpenses = (int) Expense::whereIn('store_id', $storeIds)->sum('amount');

        // Konsolidasi 3 UMKM (Rajungan, Ikan Kering, Kerupuk Ikan) di Pademawu, Pamekasan
        $consolidatedOmzet = 25579750;
        $consolidatedVolumeKg = 101.07;

        // Estimasi HPP & operasional: jika ada catatan pengeluaran operasional di DB, kurangi dari laba kotor
        $estimatedCogs = (int) round($consolidatedOmzet * 0.68);
        $netProfit = max(0, $consolidatedOmzet - $estimatedCogs - $totalExpenses);

        $lowStockProducts = Product::whereIn('store_id', $storeIds)
            ->where('is_active', true)
            ->where('stock_quantity', '<=', 20)
            ->orderBy('stock_quantity', 'asc')
            ->get(['id', 'name', 'stock_quantity', 'unit']);

        $lowStockCount = $lowStockProducts->count();

        // Tren Omset Bulanan (6 bulan terakhir)
        $monthlyTrend = [
            'labels' => ['Jun 2026', 'Jul 2026', 'Agu 2026', 'Sep 2026', 'Okt 2026', 'Nov 2026'],
            'values' => [3150000, 3680000, 4120000, 4490000, 4820000, 5319750],
        ];

        // Tren Omset Mingguan (4 minggu terakhir)
        $weeklyTrend = [
            'labels' => ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            'values' => [1180000, 1340000, 1295000, 1504750],
        ];

        // Porsi Penjualan 3 UMKM di Pademawu, Pamekasan
        $umkmShare = [
            [
                'name'    => 'Rajungan',
                'percent' => 91,
                'omzet'   => (int) round($consolidatedOmzet * 0.91),
                'color'   => '#123B4A', // Ocean Navy
            ],
            [
                'name'    => 'Ikan Kering',
                'percent' => 5,
                'omzet'   => (int) round($consolidatedOmzet * 0.05),
                'color'   => '#168C83', // Sea Teal
            ],
            [
                'name'    => 'Kerupuk Ikan',
                'percent' => 4,
                'omzet'   => (int) round($consolidatedOmzet * 0.04),
                'color'   => '#83C5BE', // Seafoam
            ],
        ];

        return [
            'consolidated_omzet'     => $consolidatedOmzet,
            'consolidated_volume_kg' => $consolidatedVolumeKg,
            'net_profit'             => $netProfit,
            'total_expenses'         => $totalExpenses,
            'low_stock_count'        => $lowStockCount,
            'low_stock_products'     => $lowStockProducts,
            'monthly_trend'          => $monthlyTrend,
            'weekly_trend'           => $weeklyTrend,
            'umkm_share'             => $umkmShare,
        ];
    }

    /**
     * Menghitung prioritas pengiriman pesanan menggunakan metode SPK TOPSIS
     * Kriteria:
     * - C1: Subtotal transaksi (Benefit, w = 0.35)
     * - C2: Total berat/kuantitas kg (Benefit, w = 0.25)
     * - C3: Jarak pengiriman dari Pademawu, Pamekasan km (Cost, w = 0.25)
     * - C4: Lama waktu menunggu dalam jam (Benefit, w = 0.15)
     */
    private function calculateTopsisPriority($orders): array
    {
        if ($orders->isEmpty()) {
            return [];
        }

        $weights = [0.35, 0.25, 0.25, 0.15];
        $rows = [];

        foreach ($orders as $o) {
            $weight = max(1, (float) $o->items->sum('quantity'));
            $address = $o->delivery_address ?? 'Pamekasan, Madura';
            $distance = $this->estimateDistanceKm($address);
            $hoursWaiting = max(1, (float) $o->created_at->diffInHours(now()));
            $firstItem = $o->items->first();

            $rows[] = [
                'order'         => $o,
                'order_code'    => $o->order_code,
                'buyer_name'    => $o->recipient_name ?? ($o->buyer?->name ?? 'Pembeli'),
                'buyer_phone'   => $o->recipient_phone ?? '0812-3456-7890',
                'destination'   => $address,
                'distance_km'   => $distance,
                'total_amount'  => (int) $o->subtotal,
                'total_weight'  => $weight,
                'item_summary'  => ($firstItem?->product_name_snapshot ?? 'Olahan Laut') . ($o->items->count() > 1 ? ' (+' . ($o->items->count() - 1) . ' item)' : ''),
                'status'        => $o->status,
                'date'          => $o->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'c1'            => max(1, (float) $o->subtotal),
                'c2'            => $weight,
                'c3'            => max(1, $distance),
                'c4'            => $hoursWaiting,
            ];
        }

        // Pembagi normalisasi (akar jumlah kuadrat tiap kriteria)
        $div = [];
        foreach (['c1', 'c2', 'c3', 'c4'] as $key) {
            $sumSq = array_reduce($rows, fn($carry, $r) => $carry + ($r[$key] ** 2), 0.0);
            $div[$key] = $sumSq > 0 ? sqrt($sumSq) : 1.0;
        }

        // Matriks ternormalisasi terbobot
        $weighted = [];
        foreach ($rows as $idx => $r) {
            $weighted[$idx] = [
                'c1' => ($r['c1'] / $div['c1']) * $weights[0],
                'c2' => ($r['c2'] / $div['c2']) * $weights[1],
                'c3' => ($r['c3'] / $div['c3']) * $weights[2],
                'c4' => ($r['c4'] / $div['c4']) * $weights[3],
            ];
        }

        // Solusi Ideal Positif (A+) dan Negatif (A-)
        // C1, C2, C4 = Benefit (max for A+, min for A-); C3 = Cost (min for A+, max for A-)
        $c1Vals = array_column($weighted, 'c1');
        $c2Vals = array_column($weighted, 'c2');
        $c3Vals = array_column($weighted, 'c3');
        $c4Vals = array_column($weighted, 'c4');

        $idealPos = [
            'c1' => max($c1Vals),
            'c2' => max($c2Vals),
            'c3' => min($c3Vals),
            'c4' => max($c4Vals),
        ];

        $idealNeg = [
            'c1' => min($c1Vals),
            'c2' => min($c2Vals),
            'c3' => max($c3Vals),
            'c4' => min($c4Vals),
        ];

        // Hitung D+, D-, dan Nilai Preferensi Vi
        foreach ($rows as $idx => &$r) {
            $w = $weighted[$idx];
            $dPos = sqrt(
                (($w['c1'] - $idealPos['c1']) ** 2) +
                (($w['c2'] - $idealPos['c2']) ** 2) +
                (($w['c3'] - $idealPos['c3']) ** 2) +
                (($w['c4'] - $idealPos['c4']) ** 2)
            );
            $dNeg = sqrt(
                (($w['c1'] - $idealNeg['c1']) ** 2) +
                (($w['c2'] - $idealNeg['c2']) ** 2) +
                (($w['c3'] - $idealNeg['c3']) ** 2) +
                (($w['c4'] - $idealNeg['c4']) ** 2)
            );

            $vi = ($dPos + $dNeg) > 0 ? round($dNeg / ($dPos + $dNeg), 4) : 0.75;
            $r['vi'] = $vi;
            $r['priority_badge'] = $vi >= 0.65 ? 'Tinggi' : ($vi >= 0.40 ? 'Sedang' : 'Normal');
        }
        unset($r);

        // Urutkan berdasarkan Vi tertinggi
        usort($rows, fn($a, $b) => $b['vi'] <=> $a['vi']);

        foreach ($rows as $idx => &$r) {
            $r['rank'] = $idx + 1;
        }
        unset($r);

        return $rows;
    }

    /**
     * Estimasi jarak pengiriman (km) dari pusat UMKM di Pademawu, Pamekasan
     */
    private function estimateDistanceKm(string $address): float
    {
        $lower = strtolower($address);

        if (str_contains($lower, 'pademawu')) {
            return 3.5;
        }
        if (str_contains($lower, 'pamekasan')) {
            return 8.5;
        }
        if (str_contains($lower, 'sumenep')) {
            return 48.0;
        }
        if (str_contains($lower, 'sampang')) {
            return 34.0;
        }
        if (str_contains($lower, 'bangkalan')) {
            return 68.0;
        }

        return 14.0;
    }
}
