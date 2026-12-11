@extends('layouts.app')
@section('title', 'Shift · Kofiboss')
@section('page-heading', 'Shift')
@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5"><h1 class="text-2xl font-semibold">Cash drawer & shifts</h1><p class="mt-1 text-sm text-kofi-muted">Track opening cash, sales, cash movements, and shift closeout.</p></div>
    @if(!$activeShift)
        <section class="rounded-xl border border-kofi-line bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-kofi-green-soft text-xl text-kofi-green-dark">◷</span><div><h2 class="font-semibold">No open shift</h2><p class="text-sm text-kofi-muted">Enter the starting cash amount to begin your shift.</p></div></div>
            <form method="POST" action="{{ route('shifts.open') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <label class="flex-1 text-sm font-medium">Starting cash (₱)<input type="number" step="0.01" min="0" name="opening_cash" required class="mt-1 min-h-12 w-full rounded-lg border border-kofi-line px-3"></label>
                <label class="text-sm font-medium">Shift period
                    <select name="shift_period" required class="mt-1 min-h-12 w-full rounded-lg border border-kofi-line bg-white px-3 sm:w-32">
                        <option value="" disabled @selected(old('shift_period') === null)>Choose AM/PM</option>
                        <option value="AM" @selected(old('shift_period') === 'AM')>AM</option>
                        <option value="PM" @selected(old('shift_period') === 'PM')>PM</option>
                    </select>
                </label>
                <button class="min-h-12 rounded-lg bg-kofi-green px-6 font-semibold text-white hover:bg-kofi-green-dark">Open Shift</button>
            </form>
        </section>
    @else
        <section class="rounded-xl border border-kofi-line bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kofi-line p-5">
                <div><div class="flex items-center gap-2"><h2 class="text-lg font-semibold">Shift #{{ $activeShift->id }} · {{ $activeShift->shift_period ?? 'Unassigned' }}</h2><span class="rounded-full bg-kofi-green-soft px-2.5 py-1 text-xs font-medium text-kofi-green-dark">Open</span></div><p class="mt-1 text-sm text-kofi-muted">Opened by {{ $activeShift->user->name }} · {{ $activeShift->opened_at->format('M d, Y h:i A') }}</p></div>
                <form method="POST" action="{{ route('shifts.period', $activeShift) }}" class="flex items-end gap-2">@csrf
                    <label class="text-xs font-medium text-kofi-muted">Shift period
                        <select name="shift_period" required class="mt-1 min-h-11 rounded-lg border border-kofi-line bg-white px-3 text-sm text-kofi-ink">
                            <option value="AM" @selected($activeShift->shift_period === 'AM')>AM</option>
                            <option value="PM" @selected($activeShift->shift_period === 'PM')>PM</option>
                        </select>
                    </label>
                    <button class="min-h-11 rounded-lg border border-kofi-green px-3 text-sm font-medium text-kofi-green-dark hover:bg-kofi-green-soft">Save</button>
                </form>
                <form method="POST" action="{{ route('shifts.close', $activeShift) }}" class="flex flex-wrap items-end gap-2">@csrf
                    <label class="text-xs font-medium text-kofi-muted">Counted cash (₱)<input type="number" step="0.01" min="0" name="closing_cash" required class="mt-1 min-h-11 w-40 rounded-lg border border-kofi-line px-3 text-sm text-kofi-ink"></label>
                    <button class="min-h-11 rounded-lg bg-kofi-green px-4 text-sm font-semibold text-white">Close Shift</button>
                </form>
            </div>
            <div class="grid grid-cols-2 gap-px bg-kofi-line sm:grid-cols-4">
                <div class="bg-white p-4"><p class="text-xs text-kofi-muted">Starting cash</p><p class="mt-1 text-lg font-semibold">₱{{ number_format($summary['starting'], 2) }}</p></div>
                <div class="bg-white p-4"><p class="text-xs text-kofi-muted">Cash payments</p><p class="mt-1 text-lg font-semibold">₱{{ number_format($summary['cash_sales'], 2) }}</p></div>
                <div class="bg-white p-4"><p class="text-xs text-kofi-muted">Paid in / out</p><p class="mt-1 text-lg font-semibold">₱{{ number_format($summary['paid_in'] - $summary['paid_out'], 2) }}</p></div>
                <div class="bg-white p-4"><p class="text-xs text-kofi-muted">Expected cash</p><p class="mt-1 text-lg font-semibold text-kofi-green-dark">₱{{ number_format($summary['expected'], 2) }}</p></div>
            </div>
            <div class="grid gap-6 p-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    <h3 class="font-semibold">Cash movement history</h3>
                    <div class="mt-3 divide-y divide-kofi-line">
                        @forelse($activeShift->cashMovements->sortByDesc('created_at') as $movement)
                            <div class="flex justify-between gap-3 py-3 text-sm"><div><span class="font-medium">{{ ucfirst(str_replace('_', ' ', $movement->type)) }}</span><div class="text-xs text-kofi-muted">{{ $movement->reason }} · {{ $movement->created_at->format('h:i A') }}</div></div><b class="{{ $movement->type==='paid_in'?'text-kofi-green-dark':'text-rose-600' }}">{{ $movement->type==='paid_in'?'+':'−' }}₱{{ number_format($movement->amount, 2) }}</b></div>
                        @empty<p class="py-4 text-sm text-kofi-muted">No cash movements on this shift.</p>@endforelse
                    </div>
                </div>
                <form method="POST" action="{{ route('shifts.cash-movements', $activeShift) }}" class="h-fit rounded-lg bg-kofi-canvas p-4">@csrf
                    <h3 class="font-semibold">Cash management</h3>
                    <label class="mt-3 block text-sm">Movement<select name="type" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line bg-white px-3"><option value="paid_in">Paid in</option><option value="paid_out">Paid out</option></select></label>
                    <label class="mt-3 block text-sm">Amount (₱)<input type="number" min="0.01" step="0.01" name="amount" required class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line bg-white px-3"></label>
                    <label class="mt-3 block text-sm">Reason<input name="reason" required minlength="3" maxlength="500" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line bg-white px-3"></label>
                    <button class="mt-4 min-h-11 w-full rounded-lg border border-kofi-green text-sm font-semibold text-kofi-green-dark hover:bg-kofi-green-soft">Record movement</button>
                </form>
            </div>
        </section>
    @endif

    <section class="mt-7 overflow-hidden rounded-xl border border-kofi-line bg-white shadow-sm">
        <div class="border-b border-kofi-line px-5 py-4"><h2 class="font-semibold">Shift history</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-kofi-muted"><tr><th class="px-4 py-3">Shift</th><th class="px-4 py-3">Period</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Opened</th><th class="px-4 py-3">Closed</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Cash difference</th></tr></thead>
                <tbody class="divide-y divide-kofi-line">
                    @forelse($shifts as $shift)
                        <tr><td class="px-4 py-3">#{{ $shift->id }}</td><td class="px-4 py-3">{{ $shift->shift_period ?? 'Unassigned' }}</td><td class="px-4 py-3">{{ $shift->user->name }}</td><td class="px-4 py-3">{{ $shift->opened_at->format('M d, Y h:i A') }}</td><td class="px-4 py-3">{{ $shift->closed_at?->format('M d, Y h:i A') ?? '—' }}</td><td class="px-4 py-3">{{ ucfirst($shift->status) }}</td><td class="px-4 py-3 text-right">{{ $shift->cash_difference===null?'—':'₱'.number_format($shift->cash_difference,2) }}</td></tr>
                    @empty<tr><td colspan="7" class="px-4 py-8 text-center text-kofi-muted">No shift history yet.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-kofi-line p-4">{{ $shifts->links() }}</div>
    </section>
</div>
@endsection
