<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\VoidRequest;
use App\Services\VoidService;
use Illuminate\Http\Request;

class VoidController extends Controller
{
    public function staffIndex(Request $request)
    {
        $orders = Order::where('cashier_id',$request->user()->id)->latest()->take(50)->get();
        $requests = VoidRequest::with(['order','reviewedBy'])->where('requested_by',$request->user()->id)->latest()->get();
        return view('voids.staff', compact('orders','requests'));
    }

    public function store(Request $request, Order $order, VoidService $service)
    {
        $validated = $request->validate(['reason'=>'required|string|min:5|max:1000']);
        $service->request($order,$request->user()->id,$validated['reason']);
        return back()->with('success','Void request submitted.');
    }

    public function ownerIndex()
    {
        $pending = VoidRequest::with(['order.cashier','order.payment','order.items','requestedBy'])->where('status','pending')->latest()->get();
        $history = VoidRequest::with(['order','requestedBy','reviewedBy'])->whereIn('status',['approved','rejected'])->latest()->take(100)->get();
        return view('voids.owner', compact('pending','history'));
    }

    public function approve(Request $request, VoidRequest $voidRequest, VoidService $service)
    {
        $service->approve($voidRequest,$request->user()->id);
        return back()->with('success','Void approved and inventory restored.');
    }

    public function reject(Request $request, VoidRequest $voidRequest, VoidService $service)
    {
        $validated = $request->validate(['rejection_reason'=>'required|string|min:5|max:1000']);
        $service->reject($voidRequest,$request->user()->id,$validated['rejection_reason']);
        return back()->with('success','Void request rejected.');
    }
}
