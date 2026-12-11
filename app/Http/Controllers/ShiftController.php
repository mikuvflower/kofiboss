<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $activeShift = Shift::where('user_id', $user->id)->where('status', 'open')->with('cashMovements')->latest('opened_at')->first();
        $shifts = Shift::with('user')->when($user->role !== 'owner', fn ($query) => $query->where('user_id', $user->id))
            ->when($activeShift, fn ($query) => $query->where('id', '!=', $activeShift->id))
            ->latest('opened_at')->paginate(15);

        $summary = $activeShift ? $this->cashSummary($activeShift) : null;

        return view('shifts.index', compact('activeShift', 'shifts', 'summary'));
    }

    public function open(Request $request)
    {
        $validated = $request->validate([
            'shift_period' => ['required', 'in:AM,PM'],
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $user = $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (Shift::where('user_id', $user->id)->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['shift' => 'You already have an open shift.']);
            }

            Shift::create([
                'user_id' => $user->id,
                'shift_period' => $validated['shift_period'],
                'opening_cash' => $validated['opening_cash'],
                'status' => 'open',
                'opened_at' => now(),
            ]);
        });

        return back()->with('success', 'Shift opened.');
    }

    public function updatePeriod(Request $request, Shift $shift)
    {
        $validated = $request->validate(['shift_period' => ['required', 'in:AM,PM']]);

        DB::transaction(function () use ($request, $shift, $validated) {
            $lockedShift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedShift->user_id === $request->user()->id, 403);
            if ($lockedShift->status !== 'open') {
                throw ValidationException::withMessages(['shift' => 'Only open shifts can be updated.']);
            }

            $lockedShift->update(['shift_period' => $validated['shift_period']]);
        });

        return back()->with('success', 'Shift period updated.');
    }

    public function close(Request $request, Shift $shift)
    {
        $validated = $request->validate(['closing_cash' => ['required', 'numeric', 'min:0', 'max:9999999999']]);

        DB::transaction(function () use ($request, $shift, $validated) {
            $lockedShift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedShift->user_id === $request->user()->id, 403);
            if ($lockedShift->status !== 'open') {
                throw ValidationException::withMessages(['shift' => 'This shift is already closed.']);
            }

            $expected = $this->cashSummary($lockedShift)['expected'];
            $closing = (float) $validated['closing_cash'];
            $lockedShift->update([
                'status' => 'closed',
                'closing_cash' => $closing,
                'expected_cash' => $expected,
                'cash_difference' => round($closing - $expected, 2),
                'closed_at' => now(),
            ]);
        });

        return back()->with('success', 'Shift closed and cash difference recorded.');
    }

    public function cashMovement(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:paid_in,paid_out'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $shift, $validated) {
            $lockedShift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedShift->user_id === $request->user()->id, 403);
            abort_unless($lockedShift->status === 'open', 409, 'Cash movements can only be recorded on an open shift.');
            if ($validated['type'] === 'paid_out' && (float) $validated['amount'] > $this->cashSummary($lockedShift)['expected']) {
                throw ValidationException::withMessages(['amount' => 'Paid out amount exceeds the expected cash in this drawer.']);
            }

            $lockedShift->cashMovements()->create([
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'reason' => $validated['reason'],
            ]);
        });

        return back()->with('success', 'Cash movement recorded.');
    }

    private function cashSummary(Shift $shift): array
    {
        $cashSales = Payment::where('method', 'cash')
            ->where('status', 'confirmed')
            ->whereHas('order', fn ($query) => $query->where('shift_id', $shift->id)->where('status', 'completed'))
            ->sum('amount');
        $paidIn = $shift->cashMovements()->where('type', 'paid_in')->sum('amount');
        $paidOut = $shift->cashMovements()->where('type', 'paid_out')->sum('amount');

        return [
            'starting' => (float) $shift->opening_cash,
            'cash_sales' => (float) $cashSales,
            'paid_in' => (float) $paidIn,
            'paid_out' => (float) $paidOut,
            'expected' => round((float) $shift->opening_cash + (float) $cashSales + (float) $paidIn - (float) $paidOut, 2),
        ];
    }
}
