@extends('layouts.app')
@section('title','Void Requests')
@section('content')
<h1 class="mb-2 text-3xl font-bold">Void Requests</h1>
<p class="mb-6 text-sm text-kofi-muted">A transaction stays completed until an owner or manager approves your request.</p>
<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl bg-white p-5 shadow">
        <h2 class="mb-4 font-bold">Your Transactions</h2>
        <div class="space-y-3">
            @foreach($orders as $order)
                <div class="rounded-xl border p-3">
                    <div class="flex justify-between"><b>{{ $order->order_number }}</b><span>{{ ucfirst($order->status) }}</span></div>
                    <div class="mt-1 text-sm">₱{{ number_format($order->total,2) }}</div>
                    @if($order->status === 'completed')
                        <form method="POST" action="{{ route('voids.store',$order) }}" class="mt-3 flex gap-2"
                            onsubmit="return confirm('Submit this void request for owner or manager review? The transaction remains completed unless approved.')">
                            @csrf
                            <input name="reason" required minlength="5" maxlength="1000" placeholder="Mandatory reason" class="min-w-0 flex-1 rounded-lg border-slate-300 px-3 py-2">
                            <button class="rounded-lg bg-rose-600 px-3 text-white">Request void</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    <section class="rounded-2xl bg-white p-5 shadow">
        <h2 class="mb-4 font-bold">Request Status</h2>
        <div class="space-y-3">
            @forelse($requests as $request)
                <div class="rounded-xl bg-slate-50 p-3">
                    <b>{{ $request->order->order_number }}</b>
                    <div class="text-sm">{{ ucfirst($request->status) }} — {{ $request->reason }}</div>
                    @if($request->status === 'rejected' && $request->rejection_reason)
                        <div class="mt-1 text-sm text-rose-700">Review note: {{ $request->rejection_reason }}</div>
                    @endif
                    @if($request->reviewedBy)
                        <div class="mt-1 text-xs text-kofi-muted">Reviewed by {{ $request->reviewedBy->name }}{{ $request->reviewed_at ? ' · '.$request->reviewed_at->format('M j, Y g:i A') : '' }}</div>
                    @endif
                </div>
            @empty
                <p class="text-slate-500">No void requests.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
