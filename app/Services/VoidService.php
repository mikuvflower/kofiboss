<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItemIngredientUsage;
use App\Models\VoidRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidService
{
    public function request(Order $order, int $staffId, string $reason): VoidRequest
    {
        if ($order->cashier_id !== $staffId) throw ValidationException::withMessages(['order' => 'You can only request voids for your own transactions.']);
        if ($order->status !== 'completed') throw ValidationException::withMessages(['order' => 'Only completed transactions can be voided.']);
        if (VoidRequest::where('order_id', $order->id)->where('status', 'pending')->exists()) throw ValidationException::withMessages(['order' => 'A pending void request already exists.']);

        return VoidRequest::create([
            'order_id' => $order->id,
            'requested_by' => $staffId,
            'status' => 'pending',
            'reason' => $reason,
        ]);
    }

    public function approve(VoidRequest $voidRequest, int $ownerId): Order
    {
        return DB::transaction(function () use ($voidRequest, $ownerId) {
            $voidRequest = VoidRequest::whereKey($voidRequest->id)->lockForUpdate()->firstOrFail();
            if ($voidRequest->status !== 'pending') throw ValidationException::withMessages(['void' => 'This void request has already been reviewed.']);

            $order = Order::whereKey($voidRequest->order_id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'voided') throw ValidationException::withMessages(['order' => 'This transaction is already voided.']);
            if ($order->status !== 'completed') throw ValidationException::withMessages(['order' => 'Only completed transactions can be voided.']);

            $order->update(['status' => 'voided']);
            $voidRequest->update([
                'status' => 'approved',
                'reviewed_by' => $ownerId,
                'reviewed_at' => now(),
            ]);

            $usages = OrderItemIngredientUsage::whereHas('orderItem', fn ($q) => $q->where('order_id', $order->id))->get();
            $totals = $usages->groupBy('ingredient_id')->map(fn ($rows) => [
                'quantity' => $rows->sum(fn ($row) => (float) $row->quantity),
                'unit' => $rows->first()->unit,
            ]);

            foreach ($totals as $ingredientId => $total) {
                $inventory = Inventory::where('ingredient_id', $ingredientId)->lockForUpdate()->firstOrFail();
                $balance = (float) $inventory->quantity + (float) $total['quantity'];
                $inventory->update(['quantity'=>$balance,'last_movement_at'=>now()]);
                InventoryMovement::create([
                    'ingredient_id'=>$ingredientId,
                    'user_id'=>$ownerId,
                    'type'=>'void_restoration',
                    'quantity_change'=>$total['quantity'],
                    'balance_after'=>$balance,
                    'reason'=>'Approved void '.$order->order_number,
                    'reference_type'=>Order::class,
                    'reference_id'=>$order->id,
                ]);
            }

            return $order;
        });
    }

    public function reject(VoidRequest $voidRequest, int $ownerId, string $reason): VoidRequest
    {
        return DB::transaction(function () use ($voidRequest, $ownerId, $reason) {
            $voidRequest = VoidRequest::whereKey($voidRequest->id)->lockForUpdate()->firstOrFail();
            if ($voidRequest->status !== 'pending') {
                throw ValidationException::withMessages(['void' => 'This void request has already been reviewed.']);
            }

            $voidRequest->update([
                'status'=>'rejected',
                'reviewed_by'=>$ownerId,
                'rejection_reason'=>$reason,
                'reviewed_at'=>now(),
            ]);

            return $voidRequest;
        });
    }
}
