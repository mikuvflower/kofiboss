<?php

namespace Tests\Feature;

use App\Models\Shift;
use App\Models\CupSize;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosUiAndShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_kofiboss_is_installable_but_keeps_pos_online_only(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('id="install-app"', false)
            ->assertSee('downloads/Kofiboss-Android.apk', false);

        $user = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($user)
            ->get('/pos')
            ->assertOk()
            ->assertSee('id="install-app"', false)
            ->assertDontSee('data-kofi-connection', false)
            ->assertDontSee('Sync Now')
            ->assertDontSee('Offline POS');

        $this->get('/offline-shell')->assertNotFound();
        $this->get('/api/health')->assertNotFound();
        $this->get('/android/offline-catalog')->assertNotFound();
        $manifest = json_decode(
            file_get_contents(public_path('manifest.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertSame('./pos', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
        $this->assertFileDoesNotExist(public_path('offline.html'));
        $this->assertFileExists(public_path('downloads/Kofiboss-Android.apk'));
        $this->assertFileExists(public_path('service-worker.js'));
    }

    public function test_owner_and_staff_can_open_the_green_pos_screen(): void
    {
        foreach (['owner', 'staff'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get('/pos')
                ->assertOk()
                ->assertSee('Ticket')
                ->assertSee('Sales')
                ->assertDontSee('All items')
                ->assertSee('Receipts')
                ->assertSee('Shift')
                ->assertSee('Product categories');
        }
    }

    public function test_staff_can_open_and_close_a_shift_with_cash_movements(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)->post('/shifts/open', ['opening_cash' => 100, 'shift_period' => 'AM'])->assertRedirect();
        $shift = Shift::where('user_id', $staff->id)->firstOrFail();
        $this->assertSame('AM', $shift->shift_period);

        $this->get('/shifts')
            ->assertOk()
            ->assertSee("Shift #{$shift->id} · AM")
            ->assertDontSee('#'.$shift->id.'</td>', false);

        $this->post("/shifts/{$shift->id}/period", ['shift_period' => 'PM'])->assertRedirect();
        $this->assertSame('PM', $shift->fresh()->shift_period);

        $this->post("/shifts/{$shift->id}/cash-movements", [
            'type' => 'paid_out',
            'amount' => 20,
            'reason' => 'Purchase supplies',
        ])->assertRedirect();

        $this->post("/shifts/{$shift->id}/close", ['closing_cash' => 75])->assertRedirect();
        $this->get('/shifts')->assertOk()->assertSee('#'.$shift->id.'</td>', false);

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'status' => 'closed',
            'expected_cash' => 80,
            'cash_difference' => -5,
        ]);
    }

    public function test_staff_can_open_receipts_and_shift_screens_but_cannot_manage_products(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)->get('/receipts')->assertOk()->assertSee('Receipts');
        $this->get('/shifts')->assertOk()->assertSee('Cash drawer');
        $this->get('/owner/products')->assertForbidden();
    }

    public function test_staff_cannot_apply_a_discount_by_manipulating_checkout_data(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->postJson('/pos/checkout', [
                'items' => [['product_id' => 1, 'cup_size_id' => 1, 'quantity' => 1]],
                'discount' => 50,
                'payment' => ['method' => 'cash', 'amount_received' => 100],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('discount');
    }

    public function test_seeded_catalog_uses_the_reference_menu_instead_of_placeholder_drinks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@kofiboss.local')->firstOrFail();

        $this->actingAs($owner)
            ->get('/pos')
            ->assertOk()
            ->assertSee('Pure Delights')
            ->assertSee('Ice Cream Delights')
            ->assertSee('Frost & Soda - Pure')
            ->assertSee('Chocolate (Pure)')
            ->assertSee('Soda - Green Apple')
            ->assertSee('Big Boss (22 oz)')
            ->assertDontSee('Brown Sugar Milk Tea');
    }

    public function test_receipts_can_be_filtered_by_cup_size_and_record_size_quantities(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@kofiboss.local')->firstOrFail();
        $product = Product::where('name', 'Chocolate (Pure)')->firstOrFail();
        $cup12 = CupSize::where('name', '12 oz')->firstOrFail();
        $cup16 = CupSize::where('name', '16 oz')->firstOrFail();

        $filteredOrderId = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [
                ['product_id' => $product->id, 'cup_size_id' => $cup12->id, 'quantity' => 2],
                ['product_id' => $product->id, 'cup_size_id' => $cup16->id, 'quantity' => 1],
            ],
            'payment' => ['method' => 'cash', 'amount_received' => 200],
        ])->assertOk()->json('order.id');

        $otherOrderId = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'cup_size_id' => $cup12->id, 'quantity' => 1]],
            'payment' => ['method' => 'cash', 'amount_received' => 100],
        ])->assertOk()->json('order.id');

        $filteredOrder = Order::findOrFail($filteredOrderId);
        $otherOrder = Order::findOrFail($otherOrderId);
        $otherOrder->created_at = now()->subDay();
        $otherOrder->save();

        $this->get('/receipts?cup_size_id='.$cup16->id)
            ->assertOk()
            ->assertSee($filteredOrder->order_number)
            ->assertDontSee($otherOrder->order_number)
            ->assertSee('Cups sold today')
            ->assertSee('12 oz cups today')
            ->assertSee('16 oz cups today')
            ->assertSee('font-semibold">3</p>', false)
            ->assertSee('font-semibold">2</p>', false)
            ->assertSee('font-semibold">1</p>', false)
            ->assertSee('2 × 12 oz')
            ->assertSee('1 × 16 oz');

        $this->get('/receipts')
            ->assertOk()
            ->assertSee('Cups sold today')
            ->assertSee('12 oz cups today')
            ->assertSee($otherOrder->order_number)
            ->assertSee('font-semibold">3</p>', false)
            ->assertSee('font-semibold">2</p>', false)
            ->assertSee('font-semibold">1</p>', false);

        $this->get('/receipts/'.$filteredOrder->id)
            ->assertOk()
            ->assertSee('2 × Chocolate (Pure)')
            ->assertSee('12 oz')
            ->assertSee('16 oz');
    }

    public function test_owner_dashboard_and_sales_report_use_confirmed_sales_and_keep_transaction_history(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@kofiboss.local')->firstOrFail();
        $product = Product::where('name', 'Chocolate (Pure)')->firstOrFail();
        $cup12 = CupSize::where('name', '12 oz')->firstOrFail();
        $cup16 = CupSize::where('name', '16 oz')->firstOrFail();

        $paidOrderId = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'cup_size_id' => $cup12->id, 'quantity' => 1]],
            'payment' => ['method' => 'cash', 'amount_received' => 100],
        ])->assertOk()->json('order.id');

        $pendingOrderId = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'cup_size_id' => $cup16->id, 'quantity' => 1]],
            'payment' => ['method' => 'gcash', 'reference' => 'PENDING-REPORT-01'],
        ])->assertOk()->json('order.id');

        $paidOrder = Order::findOrFail($paidOrderId);
        $pendingOrder = Order::findOrFail($pendingOrderId);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Owner Dashboard')
            ->assertSee('Sales report')
            ->assertSee('Paid sales today')
            ->assertSee('₱49.00')
            ->assertSee('₱64.00');

        $paidOrder->update(['status' => 'voided']);

        $this->get('/owner/reports?from='.now()->toDateString().'&to='.now()->toDateString())
            ->assertOk()
            ->assertSee('Paid sales')
            ->assertSee('Pending payments')
            ->assertSee('Voided amount')
            ->assertSee($paidOrder->order_number)
            ->assertSee($pendingOrder->order_number)
            ->assertSee('₱64.00')
            ->assertSee('₱49.00');

        $this->get('/owner/reports?from='.now()->addDay()->toDateString().'&to='.now()->toDateString())
            ->assertSessionHasErrors('to');
    }
}
