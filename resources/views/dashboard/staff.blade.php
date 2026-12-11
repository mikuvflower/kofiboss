@extends('layouts.app')
@section('title','Staff Dashboard')
@section('content')
<div class="flex items-center justify-between mb-6"><h1 class="text-3xl font-bold">Staff Dashboard</h1><a href="{{ route('pos') }}" class="rounded-xl bg-kofi-green px-5 py-3 font-bold text-white hover:bg-kofi-green-dark">Open POS</a></div>
<div class="grid sm:grid-cols-2 gap-4">
<div class="rounded-2xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Today's Personal Sales</p><p class="text-2xl font-bold mt-2">₱{{ number_format($todaySales,2) }}</p></div>
<div class="rounded-2xl bg-white p-5 shadow"><p class="text-sm text-slate-500">Today's Transactions</p><p class="text-2xl font-bold mt-2">{{ $todayCount }}</p></div>
</div>
<section class="rounded-2xl bg-white p-5 shadow mt-6"><h2 class="font-bold text-lg mb-4">Recent Transactions</h2>
<div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left text-slate-500"><th>Number</th><th>Status</th><th class="text-right">Total</th></tr></thead><tbody>@foreach($recentOrders as $order)<tr class="border-t"><td class="py-3">{{ $order->order_number }}</td><td>{{ ucfirst($order->status) }}</td><td class="text-right">₱{{ number_format($order->total,2) }}</td></tr>@endforeach</tbody></table></div></section>
@endsection
