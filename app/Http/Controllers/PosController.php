<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\PosService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->with(['products' => fn ($query) => $query
                ->where('is_active', true)
                ->where('is_available', true)
                ->with(['cupSizes', 'addons'])])
            ->get();
        $products = Product::where('is_active', true)
            ->where('is_available', true)
            ->with(['category', 'cupSizes', 'addons'])
            ->get();

        return view('pos.index', compact('categories','products'));
    }

    public function checkout(Request $request, PosService $service)
    {
        $validated = $request->validate([
            'items'=>'required|array|min:1',
            'items.*.product_id'=>'required|integer',
            'items.*.cup_size_id'=>'required|integer',
            'items.*.quantity'=>'required|integer|min:1|max:100',
            'items.*.addon_ids'=>'nullable|array',
            'items.*.sugar_level'=>'nullable|string|max:20',
            'items.*.ice_level'=>'nullable|string|max:30',
            'items.*.special_instructions'=>'nullable|string|max:500',
            'discount'=>'nullable|numeric|min:0',
            'payment'=>'required|array',
            'payment.method'=>'required|in:cash,gcash',
            'payment.amount_received'=>'nullable|numeric|min:0',
            'payment.reference'=>'nullable|string|max:100',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key')
            ?: $request->string('idempotency_key')->toString()
            ?: null;

        $order = $service->checkout(
            $request->user()->id,
            $validated['items'],
            $validated['payment'],
            (float)($validated['discount'] ?? 0),
            $idempotencyKey
        );

        return response()->json(['success'=>true,'order'=>$order,'message'=>'Transaction completed successfully!']);
    }

    public function receipt(Order $order)
    {
        abort_unless(auth()->user()->role === 'owner' || $order->cashier_id === auth()->id(), 403);
        $order->load(['items.addons','items.usages','payment','cashier']);
        return view('pos.receipt', compact('order'));
    }
}
