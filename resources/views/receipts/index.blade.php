@extends('layouts.app')
@section('title', 'Receipts · Kofiboss')
@section('page-heading', 'Receipts')
@section('content')
<div class="mx-auto max-w-6xl">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Receipts</h1><p class="mt-1 text-sm text-kofi-muted">Completed and voided transaction history</p></div>
        <form method="GET" action="{{ route('receipts.index') }}" class="flex flex-wrap gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Search receipt number" class="min-h-11 w-56 rounded-lg border border-kofi-line bg-white px-3 text-sm">
            <label>
                <span class="sr-only">Filter by cup size</span>
                <select name="cup_size_id" class="min-h-11 rounded-lg border border-kofi-line bg-white px-3 text-sm">
                    <option value="">All cup sizes</option>
                    @foreach($cupSizes as $cupSize)
                        <option value="{{ $cupSize->id }}" @selected((string) request('cup_size_id') === (string) $cupSize->id)>{{ $cupSize->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="min-h-11 rounded-lg bg-kofi-green px-4 text-sm font-medium text-white">Filter</button>
        </form>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm">
            <p class="text-sm text-kofi-muted">Cups sold today</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($totalCups) }}</p>
        </div>
        @foreach($cupSizes as $cupSize)
            <div class="rounded-xl border border-kofi-line bg-white p-4 shadow-sm">
                <p class="text-sm text-kofi-muted">{{ $cupSize->name }} cups today</p>
                <p class="mt-1 text-2xl font-semibold">{{ number_format((int) ($cupSizeTotals->get($cupSize->id)->total ?? 0)) }}</p>
            </div>
        @endforeach
    </div>
    <p class="mb-3 text-xs text-kofi-muted">Daily totals for {{ $today->format('M d, Y') }} include completed orders matching the current filters. Voided sales and add-ons are excluded; older receipts remain in the history below.</p>
    <div class="overflow-hidden rounded-xl border border-kofi-line bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-kofi-muted">
                    <tr><th class="px-4 py-3">Receipt</th><th class="px-4 py-3">Date & time</th><th class="px-4 py-3">Cup sizes</th><th class="px-4 py-3">Cashier</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Total</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-kofi-line">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $order->order_number }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-kofi-muted">{{ $order->created_at->format('M d, Y · h:i A') }}</td>
                            <td class="px-4 py-3">{{ $order->items->groupBy('cup_size_id')->map(fn ($items) => $items->sum('quantity').' × '.$items->first()->cupSize?->name)->join(', ') }}</td>
                            <td class="px-4 py-3">{{ $order->cashier?->name }}</td>
                            <td class="px-4 py-3">{{ strtoupper($order->payment?->method ?? '—') }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs {{ $order->status==='completed'?'bg-kofi-green-soft text-kofi-green-dark':'bg-rose-50 text-rose-700' }}">{{ ucfirst($order->status) }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">₱{{ number_format($order->total, 2) }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('receipts.show', $order) }}" class="font-medium text-kofi-green-dark hover:underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-kofi-muted">No receipts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-kofi-line p-4">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
