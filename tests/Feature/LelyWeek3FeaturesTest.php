<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\TopsisService;
use Database\Seeders\SimulationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LelyWeek3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_simulation_seeder_populates_three_madura_umkms_and_sample_orders(): void
    {
        $this->seed(SimulationSeeder::class);

        $this->assertDatabaseHas('stores', ['name' => 'Olahan Rajungan Hj. Abdul Aziz']);
        $this->assertDatabaseHas('stores', ['name' => 'Ikan Kering Bapak Ismak']);
        $this->assertDatabaseHas('stores', ['name' => 'Kerupuk Ikan Bapak Munir']);

        $this->assertEquals(13, Product::count()); // 7 rajungan + 5 ikan kering + 1 kerupuk ikan

        $this->assertDatabaseHas('orders', ['order_code' => 'TR-RJ-001']);
        $this->assertDatabaseHas('orders', ['order_code' => 'TR-IK-001']);
        $this->assertDatabaseHas('orders', ['order_code' => 'TR-KI-001']);

        $totalOmzet = Order::where('status', '!=', 'cancelled')->sum('subtotal');
        $this->assertEquals(25579750, $totalOmzet);
    }

    public function test_topsis_service_computes_complete_matrices_and_ranks_orders(): void
    {
        $this->seed(SimulationSeeder::class);

        $orders = Order::with(['items', 'buyer', 'store'])
            ->whereIn('status', ['processing', 'paid'])
            ->get();

        $service = new TopsisService();
        $result = $service->calculateWithDetails($orders);

        $this->assertCount(4, $result['criteria']);
        $this->assertNotEmpty($result['normalized_matrix']);
        $this->assertNotEmpty($result['weighted_matrix']);
        $this->assertArrayHasKey('c1', $result['ideal_positive']);
        $this->assertArrayHasKey('c4', $result['ideal_negative']);

        $ranked = $result['ranked_orders'];
        $this->assertCount(4, $ranked);
        $this->assertEquals(1, $ranked[0]['rank']);

        // Pastikan terurut descending berdasarkan nilai preferensi Vi
        for ($i = 0; $i < count($ranked) - 1; $i++) {
            $this->assertGreaterThanOrEqual($ranked[$i + 1]['vi'], $ranked[$i]['vi']);
            $this->assertGreaterThanOrEqual(0.0, $ranked[$i]['vi']);
            $this->assertLessThanOrEqual(1.0, $ranked[$i]['vi']);
        }
    }

    public function test_owner_spk_priority_endpoint_returns_topsis_ranking(): void
    {
        $this->seed(SimulationSeeder::class);
        $owner = User::where('email', 'hasan@seasupply.local')->firstOrFail();

        $response = $this->actingAs($owner)
            ->getJson(route('owner.orders.spk_priority'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'ranked_orders',
                    'criteria',
                    'normalized_matrix',
                    'weighted_matrix',
                    'ideal_positive',
                    'ideal_negative',
                    'counts',
                ],
                'message',
            ]);
    }

    public function test_owner_financial_summary_endpoint_aggregates_omzet_expenses_and_net_profit(): void
    {
        $this->seed(SimulationSeeder::class);
        $owner = User::where('email', 'hasan@seasupply.local')->firstOrFail();

        $response = $this->actingAs($owner)
            ->getJson(route('owner.finance.summary'));

        $response->assertStatus(200)
            ->assertJsonPath('data.total_omzet', 25579750)
            ->assertJsonPath('data.estimated_salaries', 1975000)
            ->assertJsonPath('data.operational_expenses', 400000)
            ->assertJsonPath('data.net_profit', 23204750);
    }
}
