<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceQrToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceQrTokenController extends Controller
{
    public function index(): View
    {
        $tokens = AttendanceQrToken::query()->orderByDesc('id')->get();

        return view('admin.attendance.tokens.index', [
            'tokens' => $tokens,
            'flash_ok' => session()->pull('flash_ok'),
        ]);
    }

    public function create(): View
    {
        return view('admin.attendance.tokens.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
        ]);

        AttendanceQrToken::query()->create([
            'label' => $data['label'],
            'token' => AttendanceQrToken::generateTokenString(),
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.attendance-tokens.index')
            ->with('flash_ok', 'Δημιουργήθηκε νέος κωδικός QR.');
    }

    public function destroy(AttendanceQrToken $attendance_qr_token): RedirectResponse
    {
        $attendance_qr_token->delete();

        return redirect()
            ->route('admin.attendance-tokens.index')
            ->with('flash_ok', 'Ο κωδικός διαγράφηκε.');
    }

    public function toggle(AttendanceQrToken $attendance_qr_token): RedirectResponse
    {
        $attendance_qr_token->update(['is_active' => ! $attendance_qr_token->is_active]);

        return redirect()->route('admin.attendance-tokens.index');
    }
}
