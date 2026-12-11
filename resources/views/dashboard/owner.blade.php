@extends('layouts.app')
@section('title','Owner Dashboard')
@section('page-heading', 'Owner Dashboard')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-bold">Owner Dashboard</h1>
        <p class="mt-1 text-sm text-kofi-muted">Confirmed sales and current store activity.</p>
    </div>
    <a href="{{ route('owner.reports.index') }}" class="rounded-xl bg-kofi-green px-5 py-3 font-semibold text-white hover:bg-kofi-green-dark">View sales report</a>
</div>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <div class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm"><p class="text-sm text-kofi-muted">Paid sales today</p><p class="mt-2 text-2xl font-bold">₱{{ number_format($salesToday, 2) }}</p></div>
    <div class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm"><p class="text-sm text-kofi-muted">Paid sales this month</p><p class="mt-2 text-2xl font-bold">₱{{ number_format($monthSales, 2) }}</p></div>
    <div class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm"><p class="text-sm text-kofi-muted">Paid transactions today</p><p class="mt-2 text-2xl font-bold">{{ number_format($transactionsToday) }}</p></div>
    <div class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm"><p class="text-sm text-kofi-muted">Pending payments today</p><p class="mt-2 text-2xl font-bold text-amber-700">₱{{ number_format($pendingPaymentsToday, 2) }}</p></div>
    <div class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm"><p class="text-sm text-kofi-muted">Low stock items</p><p class="mt-2 text-2xl font-bold text-rose-600">{{ number_format($lowStock) }}</p></div>
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div><h2 class="text-lg font-bold">Sales trend</h2><p class="text-xs text-kofi-muted">Last 14 days · confirmed payments</p></div>
            <a href="{{ route('owner.reports.index') }}" class="text-sm font-medium text-kofi-green-dark hover:underline">Full history</a>
        </div>
        @php($chartMax = max((float) $chart->max('total'), 1))
        <div class="flex h-44 items-end gap-2 overflow-x-auto border-b border-kofi-line pb-2">
            @forelse($chart as $day)
                @php($barHeight = max(6, (int) round(((float) $day->total / $chartMax) * 100)))
                <div class="flex h-full min-w-8 flex-1 flex-col items-center justify-end gap-2">
                    <div class="w-full rounded-t-md bg-kofi-green" style="height: {{ $barHeight }}%" title="₱{{ number_format($day->total, 2) }}"></div>
                    <span class="whitespace-nowrap text-[10px] text-kofi-muted">{{ \Illuminate\Support\Carbon::parse($day->date)->format('M d') }}</span>
                </div>
            @empty
                <p class="mb-4 w-full text-center text-sm text-kofi-muted">No confirmed sales in this period.</p>
            @endforelse
        </div>
    </section>
    <section class="rounded-2xl border border-kofi-line bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-lg font-bold">Pending void requests</h2>
        <div class="space-y-3">
            @forelse($pendingVoids as $void)
                <div class="rounded-xl bg-amber-50 p-3"><b>{{ $void->order->order_number }}</b><div class="text-sm text-slate-600">{{ $void->requestedBy?->name }} — {{ $void->reason }}</div></div>
            @empty
                <div class="text-slate-500">No pending requests.</div>
            @endforelse
        </div>
    </section>
</div>
<section class="mt-6 rounded-2xl border border-kofi-line bg-white p-5 shadow-sm">
    <div class="mb-4 flex items-center justify-between gap-3"><h2 class="text-lg font-bold">Recent transactions</h2><a href="{{ route('receipts.index') }}" class="text-sm font-medium text-kofi-green-dark hover:underline">All receipts</a></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-kofi-muted"><tr><th class="py-2">Receipt</th><th>Cashier</th><th>Payment</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
            <tbody>
                @forelse($recentOrders as $order)
                    <tr class="border-t border-kofi-line">
                        <td class="py-3 font-medium">{{ $order->order_number }}</td>
                        <td>{{ $order->cashier?->name }}</td>
                        <td>{{ strtoupper($order->payment?->method ?? '—') }} · {{ ucfirst($order->payment?->status ?? '—') }}</td>
                        <td>{{ ucfirst($order->status) }}</td>
                        <td class="text-right">₱{{ number_format($order->total, 2) }}</td>
                        <td class="pl-4 text-right"><a href="{{ route('receipts.show', $order) }}" class="font-medium text-kofi-green-dark hover:underline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-kofi-muted">No transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
