<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticated();
        }

        return view('student.login', [
            'page' => 'student-login',
            'title' => 'Σύνδεση μαθητή — Under Pressure',
            'meta_description' => 'Σύνδεση στον λογαριασμό μαθητή Under Pressure — παρουσίες και σερί.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('Τα στοιχεία σύνδεσης δεν είναι έγκυρα.'),
            ]);
        }

        $user = Auth::user();
        if ($user === null || ! $user->isStudent()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('Χρησιμοποιήστε τη σύνδεση διαχειριστή για λογαριασμούς διαχείρισης.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function redirectAuthenticated(): RedirectResponse
    {
        $user = Auth::user();
        if ($user?->isStudent()) {
            return redirect()->route('student.dashboard');
        }
        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    }
}
