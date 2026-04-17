<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceQrToken;
use App\Services\Attendance\AttendanceService;
use App\Support\GeoDistance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckInController extends Controller
{
    public function show(string $token): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user === null || ! $user->isStudent()) {
            abort(403);
        }

        $qr = AttendanceQrToken::query()->where('token', $token)->first();
        if ($qr === null) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Μη έγκυρος κωδικός παρουσίας. Ρωτήστε το γυμναστήριο για ενημερωμένο QR.');
        }

        if (! $qr->is_active) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Αυτός ο κωδικός QR δεν είναι ενεργός.');
        }

        if (! $this->geofenceConfigured()) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Η τοποθεσία γυμναστηρίου δεν έχει ρυθμιστεί ακόμα. Ρώτα το προσωπικό.');
        }

        return view('attendance.check_in', [
            'page' => 'attendance-check-in',
            'title' => 'Παρουσία — Under Pressure',
            'meta_description' => 'Επιβεβαίωση τοποθεσίας για παρουσία στο γυμναστήριο.',
            'token' => $token,
            'qr_label' => $qr->label,
            'radius_m' => (int) config('attendance.gym_radius_meters', 150),
            'flash_error' => session('flash_error'),
        ]);
    }

    public function store(Request $request, string $token, AttendanceService $attendance): RedirectResponse
    {
        $user = Auth::user();
        if ($user === null || ! $user->isStudent()) {
            abort(403);
        }

        if (! $this->geofenceConfigured()) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Η τοποθεσία γυμναστηρίου δεν έχει ρυθμιστεί ακόμα.');
        }

        $qr = AttendanceQrToken::query()->where('token', $token)->first();
        if ($qr === null) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Μη έγκυρος κωδικός παρουσίας.');
        }

        if (! $qr->is_active) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Αυτός ο κωδικός QR δεν είναι ενεργός.');
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];

        $centerLat = (float) config('attendance.gym_latitude');
        $centerLng = (float) config('attendance.gym_longitude');
        $radius = (int) config('attendance.gym_radius_meters', 150);

        $distance = GeoDistance::metersBetween($lat, $lng, $centerLat, $centerLng);

        if ($distance > $radius) {
            return redirect()
                ->route('attendance.check-in', ['token' => $token])
                ->with('flash_error', sprintf(
                    'Η τοποθεσία σου δεν είναι εντός του επιτρεπτού χώρου του γυμναστηρίου (απόσταση ~%d m, επιτρεπόμενη έως %d m). Βεβαιώσου ότι είσαι στο χώρο και δοκίμασε ξανά.',
                    (int) round($distance),
                    $radius
                ));
        }

        $result = $attendance->recordCheckIn($user, $qr);

        if ($result->isSuccess()) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_ok', sprintf(
                    'Παρουσία καταχωρήθηκε! Σερί: %d ημέρες · +%d πόντοι σήμερα · +%d νομίσματα (σύνολο: %d).',
                    $result->streakCurrent,
                    $result->pointsEarned,
                    $result->coinsEarned,
                    $result->coinsTotal
                ));
        }

        if ($result->isAlreadyToday()) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_info', 'Έχεις ήδη καταχωρήσει παρουσία σήμερα. Συνέχισε το σερί αύριο!');
        }

        if ($result->isInvalidToken()) {
            return redirect()
                ->route('student.dashboard')
                ->with('flash_error', 'Αυτός ο κωδικός QR δεν είναι ενεργός.');
        }

        return redirect()->route('student.dashboard');
    }

    private function geofenceConfigured(): bool
    {
        $lat = config('attendance.gym_latitude');
        $lng = config('attendance.gym_longitude');

        if ($lat === null || $lat === '' || $lng === null || $lng === '') {
            return false;
        }

        return is_numeric($lat) && is_numeric($lng);
    }
}
