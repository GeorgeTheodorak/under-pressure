<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! config('attendance.student_registration_enabled')) {
            abort(403, 'Η εγγραφή νέων μαθητών είναι προσωρινά κλειστή.');
        }

        if (Auth::check()) {
            return redirect()->route('student.dashboard');
        }

        return view('student.register', [
            'page' => 'student-register',
            'title' => 'Εγγραφή μαθητή — Under Pressure',
            'meta_description' => 'Δημιουργία λογαριασμού μαθητή Under Pressure.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! config('attendance.student_registration_enabled')) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => User::ROLE_STUDENT,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('student.dashboard');
    }
}
