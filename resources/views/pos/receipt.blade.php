@extends('layouts.app')
@section('title', 'Receipt · Kofiboss')
@section('page-heading', 'Receipt')
@section('content')
<article class="mx-auto max-w-xl rounded-xl border border-kofi-line bg-white p-5 shadow-sm sm:p-8">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-kofi-line pb-5">
        <div><div class="text-2xl font-bold text-kofi-green">Kofi Boss</div><p class="mt-1 text-sm text-kofi-muted">Sales receipt</p></div>
        <div class="text-right"><div class="font-semibold">{{ $order->order_number }}</div><p class="mt-1 text-sm text-kofi-muted">{{ $order->created_at->format('M d, Y · h:i A') }}</p></div>
    </div>
    <div class="flex justify-between gap-3 py-4 text-sm">
        <div><p class="text-kofi-muted">Cashier</p><p class="font-medium">{{ $order->cashier?->name }}</p></div>
        <div class="text-right"><p class="text-kofi-muted">Payment</p><p class="font-medium">{{ strtoupper($order->payment?->method ?? '—') }} · {{ ucfirst($order->payment?->status ?? 'unknown') }}</p></div>
    </div>
    <div class="border-y border-kofi-line py-3">
        @foreach($order->items as $item)
            @php($addonsTotal = $item->addons->sum('selling_price'))
            <div class="flex justify-between gap-4 py-2">
                <div>
                    <p class="font-medium">{{ $item->quantity }} × {{ $item->product_name }} <span class="text-kofi-muted">({{ $item->cupSize?->name }})</span></p>
                    @if($item->addons->isNotEmpty())<p class="mt-1 text-xs text-kofi-muted">Add-ons: {{ $item->addons->map(fn($addon) => $addon->addon_name)->join(', ') }}</p>@endif
                    @if($item->sugar_level || $item->ice_level)<p class="text-xs text-kofi-muted">{{ $item->sugar_level }} sugar · {{ $item->ice_level }}</p>@endif
                    @if($item->special_instructions)<p class="text-xs text-kofi-muted">{{ $item->special_instructions }}</p>@endif
                </div>
                <span class="whitespace-nowrap">₱{{ number_format(($item->unit_price + $item->cup_adjustment + $addonsTotal) * $item->quantity, 2) }}</span>
            </div>
        @endforeach
    </div>
    <div class="space-y-2 py-4 text-sm">
        <div class="flex justify-between"><span class="text-kofi-muted">Subtotal</span><span>₱{{ number_format($order->subtotal, 2) }}</span></div>
        <div class="flex justify-between"><span class="text-kofi-muted">Discount</span><span>−₱{{ number_format($order->discount, 2) }}</span></div>
        <div class="flex justify-between border-t border-kofi-line pt-3 text-lg font-semibold"><span>Total</span><span>₱{{ number_format($order->total, 2) }}</span></div>
        @if($order->payment?->method === 'cash')
            <div class="flex justify-between"><span class="text-kofi-muted">Cash received</span><span>₱{{ number_format($order->payment->amount_received, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-kofi-muted">Change</span><span>₱{{ number_format($order->payment->change, 2) }}</span></div>
        @elseif($order->payment?->reference)
            <div class="flex justify-between"><span class="text-kofi-muted">Reference</span><span>{{ $order->payment->reference }}</span></div>
        @endif
    </div>
    @if($order->payment?->status === 'pending')
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Payment is pending confirmation. Verify receipt of payment before considering it settled.</p>
    @endif
    <div class="no-print flex gap-3 border-t border-kofi-line pt-4">
        <a href="{{ route('receipts.index') }}" class="flex min-h-11 flex-1 items-center justify-center rounded-lg border border-kofi-line text-sm font-medium">Back to receipts</a>
        <button onclick="window.print()" class="min-h-11 flex-1 rounded-lg bg-kofi-green text-sm font-semibold text-white hover:bg-kofi-green-dark">Print receipt</button>
    </div>
</article>
@endsection
