@extends('layouts.app')
@section('title','Void Management')
@section('content')
<h1 class="mb-2 text-3xl font-bold">Void Management</h1>
<p class="mb-6 text-sm text-kofi-muted">Review a request before changing a completed transaction. Approving a void restores the used ingredients to inventory.</p>
<section class="rounded-2xl bg-white p-5 shadow">
    <h2 class="mb-4 font-bold">Pending Requests</h2>
    <div class="space-y-4">
        @forelse($pending as $void)
            <div class="rounded-xl border p-4">
                <div class="flex flex-wrap justify-between gap-3">
                    <div>
                        <b>{{ $void->order->order_number }}</b>
                        <div class="text-sm text-slate-500">Requested by {{ $void->requestedBy?->name }} · {{ $void->reason }}</div>
                    </div>
                    <div class="font-bold">₱{{ number_format($void->order->total,2) }}</div>
                </div>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <form method="POST" action="{{ route('owner.voids.approve',$void) }}"
                        onsubmit="return confirm('Approve this void? The order will be marked voided and its ingredient usage restored to inventory.')">
                        @csrf
                        <button class="min-h-11 rounded-xl bg-emerald-600 px-4 text-white">Approve void</button>
                    </form>
                    <form method="POST" action="{{ route('owner.voids.reject',$void) }}" class="flex flex-1 gap-2"
                        onsubmit="return confirm('Reject this void request? The transaction will remain completed.')">
                        @csrf
                        <input name="rejection_reason" required minlength="5" maxlength="1000" placeholder="Rejection reason" class="min-w-0 flex-1 rounded-xl border-slate-300 px-3">
                        <button class="min-h-11 rounded-xl bg-rose-600 px-4 text-white">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-slate-500">No pending requests.</p>
        @endforelse
    </div>
</section>
<section class="mt-6 rounded-2xl bg-white p-5 shadow">
    <h2 class="mb-4 font-bold">Recent Decisions</h2>
    <div class="space-y-3">
        @forelse($history as $void)
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="flex flex-wrap justify-between gap-2">
                    <b>{{ $void->order->order_number }}</b>
                    <span class="{{ $void->status === 'approved' ? 'text-emerald-700' : 'text-rose-700' }}">{{ ucfirst($void->status) }}</span>
                </div>
                <div class="text-sm text-slate-600">Requested by {{ $void->requestedBy?->name }} — {{ $void->reason }}</div>
                <div class="text-xs text-kofi-muted">Reviewed by {{ $void->reviewedBy?->name ?? 'Unknown' }}{{ $void->reviewed_at ? ' · '.$void->reviewed_at->format('M j, Y g:i A') : '' }}</div>
                @if($void->rejection_reason)
                    <div class="mt-1 text-sm text-rose-700">Reason: {{ $void->rejection_reason }}</div>
                @endif
            </div>
        @empty
            <p class="text-slate-500">No reviewed requests yet.</p>
        @endforelse
    </div>
</section>
@endsection
