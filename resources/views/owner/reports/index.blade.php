@extends('layouts.app')
@section('title', 'Sales report')
@section('page-heading', 'Sales report')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="text-3xl font-bold">Sales report</h1><p class="mt-1 text-sm text-kofi-muted">Recorded transaction history for the selected dates.</p></div>
    <a href="{{ route('dashboard') }}" class="font-medium text-kofi-green-dark hover:underline">Back to dashboard</a>
</div>
<form method="GET" action="{{ route('owner.reports.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-kofi-line bg-white p-4 shadow-sm">
    <label class="text-sm font-medium">From
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block min-h-11 rounded-lg border border-kofi-line px-3 font-normal">
    </label>
    <label class="text-sm font-medium">To
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block min-h-11 rounded-lg border border-kofi-line px-3 font-normal">
    </label>
    <button class="min-h-11 rounded-lg bg-kofi-green px-4 font-medium text-white hover:bg-kofi-green-dark">Apply dates</button>
</form>
<div class="mb-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
    <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm"><p class="text-sm text-kofi-muted">Paid sales</p><p class="mt-1 text-2xl font-bold">₱{{ number_format($sales, 2) }}</p></div>
    <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm"><p class="text-sm text-kofi-muted">Paid transactions</p><p class="mt-1 text-2xl font-bold">{{ number_format($paidTransactions) }}</p></div>
    <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm"><p class="text-sm text-kofi-muted">Pending payments</p><p class="mt-1 text-2xl font-bold text-amber-700">₱{{ number_format($pendingPayments, 2) }}</p></div>
    <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm"><p class="text-sm text-kofi-muted">Voided amount</p><p class="mt-1 text-2xl font-bold text-rose-600">₱{{ number_format($voided, 2) }}</p></div>
    <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm"><p class="text-sm text-kofi-muted">Low stock items</p><p class="mt-1 text-2xl font-bold">{{ number_format($inventory->filter(fn ($item) => (float) $item->quantity <= (float) $item->ingredient->minimum_stock)->count()) }}</p></div>
</div>
<p class="mb-4 text-xs text-kofi-muted">Paid sales include completed orders with confirmed payments. Pending payments and voided orders are shown separately. Transaction history is retained in receipts.</p>
<section class="overflow-hidden rounded-xl border border-kofi-line bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-kofi-muted"><tr><th class="px-4 py-3">Receipt</th><th class="px-4 py-3">Date & time</th><th class="px-4 py-3">Cashier</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Order status</th><th class="px-4 py-3 text-right">Total</th><th></th></tr></thead>
            <tbody class="divide-y divide-kofi-line">
                @forelse($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $order->order_number }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-kofi-muted">{{ $order->created_at->format('M d, Y · h:i A') }}</td>
                        <td class="px-4 py-3">{{ $order->cashier?->name }}</td>
                        <td class="px-4 py-3">{{ strtoupper($order->payment?->method ?? '—') }} · {{ ucfirst($order->payment?->status ?? '—') }}</td>
                        <td class="px-4 py-3">{{ ucfirst($order->status) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">₱{{ number_format($order->total, 2) }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('receipts.show', $order) }}" class="font-medium text-kofi-green-dark hover:underline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-kofi-muted">No transactions found for these dates.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-kofi-line p-4">{{ $orders->links() }}</div>
</section>
@endsection
