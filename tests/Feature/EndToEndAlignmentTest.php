<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\SimulationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_beranda_first_while_staff_and_checkout_require_login(): void
    {
        $this->seed(SimulationSeeder::class);
        $product = Product::where('is_active', true)->firstOrFail();

        // Tampilan awal (/) & katalog dapat dibuka tamu sebelum login
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Temukan produk');
        $home->assertSee('Sentra UMKM Mitra Pademawu');
        $home->assertSee('Olahan Rajungan Hj. Abdul Aziz');
        $home->assertSee($product->name);

        $this->get('/catalog')->assertStatus(200);
        $this->get('/catalog/product/' . $product->id)
            ->assertStatus(200)
            ->assertSee('Masuk untuk Memesan');

        // Akses keranjang, favorit, pesanan, profil, dan panel staf tetap wajib login
        $this->get('/cart')->assertRedirect(route('login'));
        $this->get('/favorites')->assertRedirect(route('login'));
        $this->get('/catalog/orders')->assertRedirect(route('login'));
        $this->get('/owner/dashboard')->assertRedirect(route('login'));
        $this->get('/employee/orders')->assertRedirect(route('login'));
        $this->postJson('/catalog/order', [])->assertStatus(401);
        $this->postJson('/favorites/toggle/' . $product->id)->assertStatus(401);

        $loginPage = $this->get('/login');
        $loginPage->assertStatus(200);
        $loginPage->assertDontSee('1-Click Demo Login');
        $loginPage->assertSee('Kembali ke Beranda');

        $this->get('/login/demo/owner')->assertStatus(404);
        $this->get('/login/demo/employee')->assertStatus(404);
    }

    public function test_manual_login_redirects_each_role_to_their_workspace(): void
    {
        $this->seed(SimulationSeeder::class);

        $this->post('/login', [
            'email'    => 'hasan@seasupply.com',
            'password' => '12345',
        ])->assertRedirect(route('owner.dashboard'));

        $this->post('/logout');

        $this->post('/login', [
            'email'    => 'rian@seasupply.com',
            'password' => '12345',
        ])->assertRedirect(route('employee.orders'));

        $this->post('/logout');

        $this->post('/login', [
            'email'    => 'ahmad.pamekasan@seasupply.com',
            'password' => '12345',
        ])->assertRedirect(route('catalog.index'));
    }

    public function test_buyer_checkout_and_payment_proof_appear_in_owner_and_employee_panels(): void
    {
        Storage::fake('public');
        $this->seed(SimulationSeeder::class);

        $buyer    = User::where('email', 'ahmad.pamekasan@seasupply.com')->firstOrFail();
        $owner    = User::where('email', 'hasan@seasupply.com')->firstOrFail();
        $employee = User::where('email', 'rian@seasupply.com')->firstOrFail();

        $product      = Product::where('name', 'like', '%Rajungan%')->firstOrFail();
        $initialStock = $product->stock_quantity;

        // 1. Pembeli melakukan checkout dari produk 3 UMKM Pademawu
        $orderRes = $this->actingAs($buyer)->postJson(route('catalog.order.store'), [
            'product_id'       => $product->id,
            'quantity'         => 2,
            'recipient_name'   => 'Ahmad Pembeli Uji',
            'recipient_phone'  => '0812-9999-0000',
            'delivery_address' => 'Jl. Trunojoyo, Pamekasan, Madura',
            'buyer_note'       => 'Mohon dikirim segar',
        ]);
        $orderRes->assertStatus(201);

        $orderCode = $orderRes->json('data.order_code');
        $orderId   = $orderRes->json('data.order_id');

        $this->assertEquals($initialStock - 2, $product->fresh()->stock_quantity);

        // 2. Pembeli mengunggah bukti transfer ke backend (PNG valid 1x1 byte)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $proofFile = UploadedFile::fake()->createWithContent('bukti-tf.png', $pngBytes);
        $this->actingAs($buyer)
            ->postJson(route('catalog.order.upload_payment', $orderId), [
                'proof_image' => $proofFile,
            ])
            ->assertStatus(200);

        $order = Order::findOrFail($orderId);
        $this->assertNotNull($order->payment_proof);
        Storage::disk('public')->assertExists($order->payment_proof);

        // 3. Pesanan muncul di Panel Pegawai (Employee)
        $empPage = $this->actingAs($employee)->get(route('employee.orders'));
        $empPage->assertStatus(200);
        $empPage->assertSee('#' . $orderCode);
        $empPage->assertSee('Ahmad Pembeli Uji');

        // 4. Pesanan muncul di Dashboard & Halaman Pesanan Owner beserta bukti bayar
        $ownerDash = $this->actingAs($owner)->get(route('owner.dashboard'));
        $ownerDash->assertStatus(200);
        $ownerDash->assertSee('#' . $orderCode);

        $ownerOrders = $this->actingAs($owner)->get(route('owner.orders'));
        $ownerOrders->assertStatus(200);
        $ownerOrders->assertSee('#' . $orderCode);
        $ownerOrders->assertSee('Ahmad Pembeli Uji');
        $ownerOrders->assertSee('Bukti');

        // 5. Owner menyetujui pembayaran -> status berubah ke processing
        $this->actingAs($owner)
            ->patchJson(route('owner.orders.verify_payment', $orderCode), ['action' => 'approve'])
            ->assertStatus(200);

        $this->assertEquals('processing', $order->fresh()->status);

        // 6. Pegawai mencatat Quick Sale untuk produk 3 UMKM
        $this->actingAs($employee)
            ->postJson(route('employee.orders.quick_sale'), [
                'product_id'     => $product->id,
                'quantity'       => 1,
                'buyer_name'     => 'Pembeli Tunai Pademawu',
                'payment_method' => 'Tunai di Tempat',
            ])
            ->assertStatus(201);

        $this->assertEquals($initialStock - 3, $product->fresh()->stock_quantity);
    }

    public function test_unpaid_orders_cannot_be_processed_or_shipped_until_payment_proof_is_uploaded(): void
    {
        Storage::fake('public');
        $this->seed(SimulationSeeder::class);

        $buyer    = User::where('email', 'ahmad.pamekasan@seasupply.com')->firstOrFail();
        $owner    = User::where('email', 'hasan@seasupply.com')->firstOrFail();
        $employee = User::where('email', 'rian@seasupply.com')->firstOrFail();
        $product  = Product::where('is_active', true)->firstOrFail();

        // Pembeli checkout (belum unggah bukti bayar)
        $orderRes = $this->actingAs($buyer)->postJson(route('catalog.order.store'), [
            'product_id'       => $product->id,
            'quantity'         => 1,
            'recipient_name'   => 'Uji Belum Bayar',
            'recipient_phone'  => '0812-0000-1111',
            'delivery_address' => 'Pamekasan, Madura',
        ]);
        $orderRes->assertStatus(201);
        $orderCode = $orderRes->json('data.order_code');
        $orderId   = $orderRes->json('data.order_id');

        // Halaman checkout & pesanan pembeli menampilkan input/tombol upload bukti transfer
        $this->actingAs($buyer)->get(route('cart.index'))->assertSee('cartProofFile');
        $this->actingAs($buyer)->get(route('catalog.show', $product->id))->assertSee('directProofFile');
        $this->actingAs($buyer)->get(route('catalog.orders'))->assertSee('Upload Bukti Transfer');

        // Owner & Pegawai tidak boleh memproses/mengirim pesanan sebelum bukti diunggah
        foreach (['processing', 'shipped', 'completed'] as $blockedStatus) {
            $this->actingAs($owner)
                ->patchJson(route('owner.orders.update_status', $orderCode), ['status' => $blockedStatus])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'PAYMENT_REQUIRED');

            $this->actingAs($employee)
                ->patchJson(route('employee.orders.update_status', $orderCode), ['status' => $blockedStatus])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'PAYMENT_REQUIRED');
        }

        $this->actingAs($owner)
            ->patchJson(route('owner.orders.verify_payment', $orderCode), ['action' => 'approve'])
            ->assertStatus(422);

        $this->assertEquals('pending', Order::findOrFail($orderId)->status);

        // Pembeli unggah bukti transfer
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $this->actingAs($buyer)
            ->postJson(route('catalog.order.upload_payment', $orderId), [
                'proof_image' => UploadedFile::fake()->createWithContent('proof.png', $pngBytes),
            ])
            ->assertStatus(200);

        // Masih pending: tidak boleh langsung loncat ke shipped sebelum diproses
        $this->actingAs($employee)
            ->patchJson(route('employee.orders.update_status', $orderCode), ['status' => 'shipped'])
            ->assertStatus(422);

        // Owner menyetujui pembayaran -> status menjadi processing -> sekarang boleh dikirim & diselesaikan
        $this->actingAs($owner)
            ->patchJson(route('owner.orders.verify_payment', $orderCode), ['action' => 'approve'])
            ->assertStatus(200);
        $this->actingAs($employee)
            ->patchJson(route('employee.orders.update_status', $orderCode), ['status' => 'shipped'])
            ->assertStatus(200);
        $this->actingAs($employee)
            ->patchJson(route('employee.orders.update_status', $orderCode), ['status' => 'completed'])
            ->assertStatus(200);

        $this->assertEquals('completed', Order::findOrFail($orderId)->status);
    }

    public function test_buyer_can_toggle_and_view_favorite_products(): void
    {
        $this->seed(SimulationSeeder::class);

        $buyer   = User::where('email', 'ahmad.pamekasan@seasupply.com')->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        // Katalog & halaman detail menampilkan tombol favorit yang aktif
        $this->actingAs($buyer)
            ->get(route('catalog.index'))
            ->assertStatus(200)
            ->assertSee('btn-toggle-favorite')
            ->assertSee(route('catalog.favorites'));

        $this->actingAs($buyer)
            ->get(route('catalog.show', $product->id))
            ->assertStatus(200)
            ->assertSee('btn-toggle-favorite');

        // Tambah ke favorit via JSON
        $this->actingAs($buyer)
            ->postJson(route('favorites.toggle', $product->id))
            ->assertStatus(200)
            ->assertJson([
                'status'    => 'ok',
                'favorited' => true,
                'count'     => 1,
            ]);

        // Halaman /favorites menampilkan produk yang disimpan
        $this->actingAs($buyer)
            ->get(route('catalog.favorites'))
            ->assertStatus(200)
            ->assertSee($product->name);

        // Hapus dari favorit via toggle kedua
        $this->actingAs($buyer)
            ->postJson(route('favorites.toggle', $product->id))
            ->assertStatus(200)
            ->assertJson([
                'status'    => 'ok',
                'favorited' => false,
                'count'     => 0,
            ]);

        $this->actingAs($buyer)
            ->get(route('catalog.favorites'))
            ->assertStatus(200)
            ->assertDontSee('data-fav-card="' . $product->id . '"', false)
            ->assertSee('Belum ada produk favorit');
    }

    public function test_owner_delete_product_removes_database_row_and_orders_use_wib_timezone(): void
    {
        $this->seed(SimulationSeeder::class);

        $this->assertEquals('Asia/Jakarta', config('app.timezone'));

        $owner = User::where('email', 'hasan@seasupply.com')->firstOrFail();
        $buyer = User::where('email', 'ahmad.pamekasan@seasupply.com')->firstOrFail();

        // Buat produk baru lalu checkout sebelum dihapus untuk memastikan histori order tetap aman
        $product = Product::create([
            'store_id'       => \App\Models\Store::firstOrFail()->id,
            'category_id'    => \App\Models\Category::firstOrFail()->id,
            'name'           => 'Produk Uji Hapus Permanen',
            'price'          => 55000,
            'unit'           => 'kg',
            'stock_quantity' => 10,
            'is_active'      => true,
        ]);

        $orderRes = $this->actingAs($buyer)->postJson(route('catalog.order.store'), [
            'product_id'       => $product->id,
            'quantity'         => 1,
            'recipient_name'   => 'Uji Waktu WIB',
            'recipient_phone'  => '0812-3333-4444',
            'delivery_address' => 'Pamekasan, Madura',
        ]);
        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('data.order_id');

        // Halaman pesanan menampilkan jam bertanda WIB
        $this->actingAs($buyer)
            ->get(route('catalog.orders'))
            ->assertStatus(200)
            ->assertSee('WIB');

        // Owner menghapus produk -> baris benar-benar terhapus permanen dari tabel products
        $this->actingAs($owner)
            ->deleteJson(route('owner.products.destroy', $product->id))
            ->assertStatus(200);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        // Snapshot histori order tetap ada dengan product_id = null
        $this->assertDatabaseHas('order_items', [
            'order_id'              => $orderId,
            'product_name_snapshot' => 'Produk Uji Hapus Permanen',
        ]);
    }
}
