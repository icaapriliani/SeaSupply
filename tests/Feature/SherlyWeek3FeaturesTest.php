<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SherlyWeek3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Store $store;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name'  => 'Pak Hasan',
            'email' => 'owner-bi@seasupply.local',
        ]);

        $this->store = Store::create([
            'name'           => 'Usaha Pak Hasan',
            'location_label' => 'Pademawu, Pamekasan',
            'is_active'      => true,
        ]);

        StoreMembership::create([
            'store_id'    => $this->store->id,
            'user_id'     => $this->owner->id,
            'role'        => 'owner',
            'status'      => 'active',
            'permissions' => ['*'],
        ]);

        $category = Category::create([
            'name'      => 'Rajungan',
            'slug'      => 'rajungan',
            'icon'      => '🦀',
            'is_active' => true,
        ]);

        $product = Product::create([
            'store_id'       => $this->store->id,
            'category_id'    => $category->id,
            'name'           => 'Rajungan Kupas Premium',
            'price'          => 150000,
            'unit'           => 'kg',
            'stock_quantity' => 12,
            'is_active'      => true,
        ]);

        $this->order = Order::create([
            'order_code'       => 'ORD-SPK-001',
            'store_id'         => $this->store->id,
            'buyer_user_id'    => $this->owner->id,
            'status'           => 'processing',
            'subtotal'         => 450000,
            'recipient_name'   => 'Bu Aminah',
            'recipient_phone'  => '0812-1111-2222',
            'delivery_address' => 'Sumenep, Madura',
        ]);

        OrderItem::create([
            'order_id'              => $this->order->id,
            'product_id'            => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_price_snapshot'   => $product->price,
            'unit_snapshot'         => 'kg',
            'quantity'              => 3,
            'line_total'            => 450000,
        ]);
    }

    public function test_owner_dashboard_displays_bi_kpis_and_charts(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Total Omset Konsolidasi');
        $response->assertSee('25.579.750');
        $response->assertSee('101,07 kg');
        $response->assertSee('Laba Bersih Usaha');
        $response->assertSee('Indikator Stok Minimum');
        $response->assertSee('biRevenueTrendChart');
        $response->assertSee('biUmkmDonutChart');
        $response->assertSee('Rajungan');
        $response->assertSee('91%');
    }

    public function test_owner_finance_displays_bi_kpis_and_charts(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.finance'));

        $response->assertStatus(200);
        $response->assertSee('Total Omset Konsolidasi');
        $response->assertSee('25.579.750');
        $response->assertSee('biRevenueTrendChart');
        $response->assertSee('biUmkmDonutChart');
    }

    public function test_owner_spk_priority_displays_topsis_ranking_table(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.orders.spk_priority'));

        $response->assertStatus(200);
        $response->assertSee('ORD-SPK-001');
        $response->assertSee('Bu Aminah');
        $response->assertSee('Sumenep, Madura');
        $response->assertSee('Rank 1');
        $response->assertSee('Kirim Pesanan');
    }

    public function test_owner_print_receipt_renders_clean_invoice(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.orders.receipt', $this->order->order_code));

        $response->assertStatus(200);
        $response->assertSee('ORD-SPK-001');
        $response->assertSee('Bu Aminah');
        $response->assertSee('Rajungan Kupas Premium');
        $response->assertSee('window.print()');
    }
}
