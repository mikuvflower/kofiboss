<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }

        $ordersQuery = Order::query()->whereBetween('created_at', [$from, $to]);
        $orders = (clone $ordersQuery)
            ->with('payment', 'cashier')
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        $paidOrders = fn () => (clone $ordersQuery)
            ->where('status', 'completed')
            ->whereHas('payment', fn ($query) => $query->where('status', 'confirmed'));
        $sales = $paidOrders()->sum('total');
        $paidTransactions = $paidOrders()->count();
        $pendingPayments = (clone $ordersQuery)
            ->where('status', 'completed')
            ->whereHas('payment', fn ($query) => $query->where('status', 'pending'))
            ->sum('total');
        $voided = (clone $ordersQuery)->where('status', 'voided')->sum('total');
        $inventory = Inventory::with('ingredient')->get();

        return view('owner.reports.index', compact('orders', 'sales', 'paidTransactions', 'pendingPayments', 'voided', 'inventory', 'from', 'to'));
    }
}
