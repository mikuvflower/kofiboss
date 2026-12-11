<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\VoidRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->role === 'owner') {
            $now = now();
            $todayStart = $now->copy()->startOfDay();
            $todayEnd = $now->copy()->endOfDay();
            $paidOrders = fn () => Order::query()
                ->where('status', 'completed')
                ->whereHas('payment', fn ($query) => $query->where('status', 'confirmed'));

            $salesToday = $paidOrders()->whereBetween('created_at', [$todayStart, $todayEnd])->sum('total');
            $monthSales = $paidOrders()->whereBetween('created_at', [$now->copy()->startOfMonth(), $now])->sum('total');
            $transactionsToday = $paidOrders()->whereBetween('created_at', [$todayStart, $todayEnd])->count();
            $pendingPaymentsToday = Payment::query()
                ->where('status', 'pending')
                ->whereHas('order', fn ($query) => $query
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [$todayStart, $todayEnd]))
                ->sum('amount');
            $lowStock = Inventory::with('ingredient')->get()->filter(fn ($i) => (float)$i->quantity <= (float)$i->ingredient->minimum_stock)->count();
            $recentOrders = Order::with('cashier','payment')->latest('created_at')->take(8)->get();
            $pendingVoids = VoidRequest::with('order','requestedBy')->where('status','pending')->latest()->take(8)->get();
            $chart = $paidOrders()
                ->selectRaw('DATE(created_at) as date, SUM(total) as total')
                ->whereBetween('created_at', [$now->copy()->subDays(13)->startOfDay(), $now])
                ->groupBy('date')->orderBy('date')->get();
            return view('dashboard.owner', compact('salesToday','monthSales','transactionsToday','pendingPaymentsToday','lowStock','recentOrders','pendingVoids','chart'));
        }

        $todaySales = Order::where('cashier_id',$request->user()->id)->where('status','completed')->where('created_at', '>=', now()->startOfDay())->sum('total');
        $todayCount = Order::where('cashier_id',$request->user()->id)->where('status','completed')->where('created_at', '>=', now()->startOfDay())->count();
        $recentOrders = Order::with('payment')->where('cashier_id',$request->user()->id)->latest('created_at')->take(8)->get();
        $pendingVoids = VoidRequest::with('order')->where('requested_by',$request->user()->id)->where('status','pending')->latest()->take(8)->get();
        return view('dashboard.staff', compact('todaySales','todayCount','recentOrders','pendingVoids'));
    }
}
