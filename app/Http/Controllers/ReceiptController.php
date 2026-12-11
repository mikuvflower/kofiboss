<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\CupSize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReceiptController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'cup_size_id' => ['nullable', 'integer', Rule::exists('cup_sizes', 'id')->where(fn ($query) => $query->where('capacity', '>', 0))],
        ]);

        $cupSizes = CupSize::query()->where('capacity', '>', 0)->orderBy('capacity')->get();
        $today = now();
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $ordersQuery = Order::query()
            ->when($request->user()->role !== 'owner', fn ($query) => $query->where('cashier_id', $request->user()->id))
            ->when($request->filled('search'), fn ($query) => $query->where('order_number', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('cup_size_id'), fn ($query) => $query->whereHas('items', fn ($items) => $items->where('cup_size_id', $request->integer('cup_size_id'))));

        $cupSizeTotals = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('cup_sizes', 'cup_sizes.id', '=', 'order_items.cup_size_id')
            ->where('orders.status', 'completed')
            ->where('cup_sizes.capacity', '>', 0)
            ->whereBetween('orders.created_at', [$todayStart, $todayEnd])
            ->whereIn('order_items.order_id', (clone $ordersQuery)->select('orders.id'))
            ->select('cup_sizes.id', 'cup_sizes.name')
            ->selectRaw('SUM(order_items.quantity) as total')
            ->groupBy('cup_sizes.id', 'cup_sizes.name', 'cup_sizes.capacity')
            ->orderBy('cup_sizes.capacity')
            ->get()
            ->keyBy('id');
        $totalCups = (int) $cupSizeTotals->sum('total');

        $orders = (clone $ordersQuery)
            ->with(['cashier', 'payment', 'items.cupSize'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('receipts.index', compact('orders', 'cupSizes', 'cupSizeTotals', 'totalCups', 'today'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($request->user()->role === 'owner' || $order->cashier_id === $request->user()->id, 403);
        $order->load(['items.addons', 'items.usages', 'items.cupSize', 'payment', 'cashier']);

        return view('pos.receipt', compact('order'));
    }
}
