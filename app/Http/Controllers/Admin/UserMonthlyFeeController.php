<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserMonthlyFee;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserMonthlyFeeController extends Controller
{
    /** @var array<int, string> */
    private const MONTH_NAMES_EL = [
        1 => 'Ιανουάριος',
        2 => 'Φεβρουάριος',
        3 => 'Μάρτιος',
        4 => 'Απρίλιος',
        5 => 'Μάιος',
        6 => 'Ιούνιος',
        7 => 'Ιούλιος',
        8 => 'Αύγουστος',
        9 => 'Σεπτέμβριος',
        10 => 'Οκτώβριος',
        11 => 'Νοέμβριος',
        12 => 'Δεκέμβριος',
    ];

    public function index(User $user): View
    {
        $fees = $user->monthlyFees()->paginate(24)->withQueryString();

        return view('admin.users.fees.index', [
            'user' => $user,
            'fees' => $fees,
            'pagination' => $fees->links(),
            'month_names' => self::MONTH_NAMES_EL,
            'current_year' => (int) now()->format('Y'),
            'current_month' => (int) now()->format('n'),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'is_paid' => ['sometimes', 'boolean'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        $yearMonth = Carbon::create($validated['year'], $validated['month'], 1)->startOfMonth();

        UserMonthlyFee::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'year_month' => $yearMonth->toDateString(),
            ],
            [
                'is_paid' => $request->boolean('is_paid'),
                'amount' => $validated['amount'],
            ]
        );

        return redirect()
            ->route('admin.users.fees.index', $user)
            ->with('status', 'Η καταχώρηση για τον μήνα αποθηκεύτηκε.');
    }

    public function edit(User $user, UserMonthlyFee $fee): View
    {
        $this->ensureFeeBelongsToUser($user, $fee);

        return view('admin.users.fees.edit', [
            'user' => $user,
            'fee' => $fee,
        ]);
    }

    public function update(Request $request, User $user, UserMonthlyFee $fee): RedirectResponse
    {
        $this->ensureFeeBelongsToUser($user, $fee);

        $validated = $request->validate([
            'is_paid' => ['sometimes', 'boolean'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        $fee->update([
            'is_paid' => $request->boolean('is_paid'),
            'amount' => $validated['amount'],
        ]);

        return redirect()
            ->route('admin.users.fees.index', $user)
            ->with('status', 'Η εγγραφή ενημερώθηκε.');
    }

    public function destroy(User $user, UserMonthlyFee $fee): RedirectResponse
    {
        $this->ensureFeeBelongsToUser($user, $fee);
        $fee->delete();

        return redirect()
            ->route('admin.users.fees.index', $user)
            ->with('status', 'Η εγγραφή διαγράφηκε.');
    }

    private function ensureFeeBelongsToUser(User $user, UserMonthlyFee $fee): void
    {
        abort_if($fee->user_id !== $user->id, 404);
    }
}
