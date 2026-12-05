<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

// ── Beranda Utama (Publik untuk Tamu/Pembeli; Staff diarahkan ke Panel) ─────
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (\Illuminate\Support\Facades\Auth::check()) {
        $membership = \App\Models\StoreMembership::where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->where('status', 'active')
            ->first();

        if ($membership && $membership->role === 'owner') {
            return redirect()->route('owner.dashboard');
        } elseif ($membership && $membership->role === 'employee') {
            return redirect()->route('employee.orders');
        }
    }

    return app(CatalogController::class)->index($request);
})->name('home');

// ── Authentication Routes ─────────────────────────────────────────────────────
Route::get('/login',             [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',            [AuthController::class, 'login'])->name('login.post')->middleware('throttle:5,1');
Route::get('/register',          [AuthController::class, 'showRegister'])->name('register');
Route::post('/register',         [AuthController::class, 'register'])->name('register.post');
Route::post('/logout',           [AuthController::class, 'logout'])->name('logout');

// ── Cart API (Wajib Autentikasi) ──────────────────────────────────────────────
Route::prefix('cart')->name('cart.')->middleware('auth')->group(function () {
    Route::get('/items',                 [CartController::class, 'get'])->name('items');
    Route::post('/add',                  [CartController::class, 'add'])->name('add');
    Route::patch('/update/{productId}',  [CartController::class, 'update'])->name('update');
    Route::delete('/remove/{productId}', [CartController::class, 'remove'])->name('remove');
    Route::post('/checkout',             [CartController::class, 'checkout'])->name('checkout');
});

// ── Public Beranda & Katalog Routes (Dapat Diakses Sebelum Login) ────────────
Route::prefix('catalog')->name('catalog.')->group(function () {
    Route::get('/',             [CatalogController::class, 'index'])->name('index');
    Route::get('/product/{id}', [CatalogController::class, 'show'])->name('show');
});

// ── Buyer Protected Routes (Wajib Autentikasi) ────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/cart', [CatalogController::class, 'cart'])->name('cart.index');
    Route::get('/favorites', [CatalogController::class, 'favorites'])->name('catalog.favorites');
    Route::post('/favorites/toggle/{productId}', [CatalogController::class, 'toggleFavorite'])->name('favorites.toggle');

    Route::prefix('catalog')->name('catalog.')->group(function () {
        Route::post('/order',       [CatalogController::class, 'storeOrder'])->name('order.store')->middleware('throttle:10,1');

        // Riwayat pesanan pembeli
        Route::get('/orders',       [CatalogController::class, 'orders'])->name('orders');

        // Upload bukti pembayaran
        Route::post('/orders/{order}/upload-payment',
                    [CatalogController::class, 'uploadPaymentProof'])
            ->name('order.upload_payment');
    });
});

// ── Buyer Profile Route ───────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/profile',  [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['put', 'patch', 'post'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// ── Owner Routes (Terproteksi Role Owner) ────────────────────────────────────
Route::prefix('owner')->name('owner.')->middleware(['auth', 'store.role:owner'])->group(function () {
    Route::get('/dashboard',                           [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/products',                            [OwnerController::class, 'products'])->name('products');
    Route::post('/products',                           [OwnerController::class, 'storeProduct'])->name('products.store');
    Route::match(['post', 'patch'], '/products/{id}',  [OwnerController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{id}',                    [OwnerController::class, 'destroyProduct'])->name('products.destroy');

    Route::get('/orders',                              [OwnerController::class, 'orders'])->name('orders');
    Route::get('/orders/spk-priority',                 [OwnerController::class, 'spkPriority'])->name('orders.spk_priority');
    Route::get('/orders/{orderCode}/receipt',          [OwnerController::class, 'printReceipt'])->name('orders.receipt');
    Route::patch('/orders/{orderCode}/status',         [OwnerController::class, 'updateOrderStatus'])->name('orders.update_status');
    Route::patch('/orders/{orderCode}/verify-payment', [OwnerController::class, 'verifyPayment'])->name('orders.verify_payment');

    Route::get('/finance',                             [OwnerController::class, 'finance'])->name('finance');
    Route::get('/finance/summary',                     [OwnerController::class, 'financialSummary'])->name('finance.summary');

    // FR-10: Buku Kas Operasional
    Route::get('/expenses',                            [OwnerController::class, 'expenses'])->name('expenses');
    Route::post('/expenses',                           [OwnerController::class, 'storeExpense'])->name('expenses.store');
    Route::delete('/expenses/{id}',                    [OwnerController::class, 'destroyExpense'])->name('expenses.destroy');

    Route::get('/employees',                           [OwnerController::class, 'employees'])->name('employees');
    Route::post('/employees',                          [OwnerController::class, 'storeEmployee'])->name('employees.store');
    Route::patch('/employees/{id}',                    [OwnerController::class, 'updateEmployee'])->name('employees.update');
    Route::delete('/employees/{id}',                   [OwnerController::class, 'destroyEmployee'])->name('employees.destroy');
});

// ── Employee Routes (Terproteksi Role Pegawai) ───────────────────────────────
Route::prefix('employee')->name('employee.')->middleware(['auth', 'store.role:employee'])->group(function () {
    Route::get('/orders',                      [EmployeeController::class, 'orders'])->name('orders');
    Route::post('/orders/quick-sale',          [EmployeeController::class, 'storeQuickSale'])->name('orders.quick_sale');
    Route::patch('/orders/{orderCode}/status', [EmployeeController::class, 'updateOrderStatus'])->name('orders.update_status');
    Route::get('/summary',                     [EmployeeController::class, 'summary'])->name('summary');
    Route::get('/products',                    [EmployeeController::class, 'products'])->name('products');
});
