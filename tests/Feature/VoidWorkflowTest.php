<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\VoidRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoidWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_confirmation_and_manager_can_approve_void_requests(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'staff', 'is_manager' => true, 'is_active' => true]);
        $order = $this->createPaidOrder($staff);

        $this->actingAs($staff)
            ->get('/void-requests')
            ->assertOk()
            ->assertSee('Submit this void request for owner or manager review?', false);

        $this->post("/orders/{$order->id}/void-request", ['reason' => 'Customer received wrong drink'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Void request submitted.');

        $voidRequest = VoidRequest::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $voidRequest->status);

        $this->actingAs($manager)
            ->get('/owner/voids')
            ->assertOk()
            ->assertSee('Approve this void?', false)
            ->assertSee('Reject this void request?', false)
            ->assertSee('Void Management');

        $this->post("/owner/voids/{$voidRequest->id}/approve")
            ->assertRedirect()
            ->assertSessionHas('success', 'Void approved and inventory restored.');

        $this->assertSame('voided', $order->fresh()->status);
        $this->assertDatabaseHas('void_requests', [
            'id' => $voidRequest->id,
            'status' => 'approved',
            'reviewed_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'void_restoration',
            'reference_id' => $order->id,
            'user_id' => $manager->id,
        ]);
    }

    public function test_manager_can_reject_requests_and_staff_can_see_the_decision(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'staff', 'is_manager' => true, 'is_active' => true]);
        $order = $this->createPaidOrder($staff);

        $this->actingAs($staff)->post("/orders/{$order->id}/void-request", [
            'reason' => 'Customer changed their mind',
        ])->assertRedirect();
        $voidRequest = VoidRequest::where('order_id', $order->id)->firstOrFail();

        $this->actingAs($manager)->post("/owner/voids/{$voidRequest->id}/reject", [
            'rejection_reason' => 'Order was prepared correctly',
        ])->assertRedirect();

        $this->assertSame('completed', $order->fresh()->status);
        $this->actingAs($staff)
            ->get('/void-requests')
            ->assertOk()
            ->assertSee('Rejected — Customer changed their mind')
            ->assertSee('Review note: Order was prepared correctly');

        $this->actingAs($manager)
            ->get('/owner/voids')
            ->assertOk()
            ->assertSee('Reviewed by '.$manager->name)
            ->assertSee('Reason: Order was prepared correctly');
    }

    public function test_only_owners_can_manage_accounts_and_staff_cannot_review_voids(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'staff', 'is_manager' => true, 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($owner)
            ->post('/owner/staff', [
                'name' => 'Review Manager',
                'email' => 'review.manager@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'access_level' => 'manager',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'review.manager@example.com',
            'role' => 'staff',
            'is_manager' => true,
        ]);

        $this->actingAs($manager)
            ->get('/owner/staff')
            ->assertForbidden();

        $this->actingAs($staff)
            ->get('/owner/voids')
            ->assertForbidden();
    }

    private function createPaidOrder(User $cashier): Order
    {
        $product = \App\Models\Product::where('name', 'Chocolate (Pure)')->firstOrFail();
        $cupSize = \App\Models\CupSize::where('name', '12 oz')->firstOrFail();

        $response = $this->actingAs($cashier)->postJson('/pos/checkout', [
            'items' => [[
                'product_id' => $product->id,
                'cup_size_id' => $cupSize->id,
                'quantity' => 1,
            ]],
            'payment' => ['method' => 'cash', 'amount_received' => 100],
        ])->assertOk();

        return Order::findOrFail($response->json('order.id'));
    }
}
