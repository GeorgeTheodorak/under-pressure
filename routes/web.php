<?php

use App\Http\Controllers\Admin\AttendanceQrTokenController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeaderboardController as AdminLeaderboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserMonthlyFeeController;
use App\Http\Controllers\Attendance\CheckInController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Student\CharacterController;
use App\Http\Controllers\Student\DungeonController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\LoginController as StudentLoginController;
use App\Http\Controllers\Student\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/programs', [PageController::class, 'programs'])->name('programs');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/krav-maga', [PageController::class, 'kravMaga'])->name('krav-maga');
Route::get('/stigmes', [PageController::class, 'gallery'])->name('gallery');

Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');

Route::get('/login', [StudentLoginController::class, 'create'])->name('student.login');
Route::post('/login', [StudentLoginController::class, 'store'])->middleware('throttle:10,1');
Route::get('/register', [RegisterController::class, 'create'])->name('student.register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [StudentLoginController::class, 'destroy'])->middleware('auth')->name('student.logout');

Route::middleware(['auth', 'student'])->group(function (): void {
    Route::get('/me', StudentDashboardController::class)->name('student.dashboard');
    Route::get('/me/character', [CharacterController::class, 'show'])->name('student.character');
    Route::post('/me/character', [CharacterController::class, 'update'])->middleware('throttle:30,1')->name('student.character.update');
    Route::post('/me/character/shop/buy', [CharacterController::class, 'shopBuy'])->middleware('throttle:45,1')->name('student.character.shop.buy');
    Route::post('/me/character/shop/equip', [CharacterController::class, 'shopEquip'])->middleware('throttle:45,1')->name('student.character.shop.equip');
    Route::post('/me/character/stats', [CharacterController::class, 'allocateStat'])->middleware('throttle:60,1')->name('student.character.stats');
    Route::get('/me/dungeon', [DungeonController::class, 'show'])->name('student.dungeon');
    Route::post('/me/dungeon/battle/start', [DungeonController::class, 'startBattle'])->middleware('throttle:45,1')->name('student.dungeon.battle.start');
    Route::post('/me/dungeon/battle/turn', [DungeonController::class, 'battleTurn'])->middleware('throttle:90,1')->name('student.dungeon.battle.turn');
    Route::get('/attendance/check-in/{token}', [CheckInController::class, 'show'])
        ->middleware('throttle:30,1')
        ->name('attendance.check-in');
    Route::post('/attendance/check-in/{token}', [CheckInController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('attendance.check-in.store');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1');

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');

        Route::get('users/{user}/fees', [UserMonthlyFeeController::class, 'index'])->name('users.fees.index');
        Route::post('users/{user}/fees', [UserMonthlyFeeController::class, 'store'])->name('users.fees.store');
        Route::get('users/{user}/fees/{fee}/edit', [UserMonthlyFeeController::class, 'edit'])->name('users.fees.edit');
        Route::put('users/{user}/fees/{fee}', [UserMonthlyFeeController::class, 'update'])->name('users.fees.update');
        Route::delete('users/{user}/fees/{fee}', [UserMonthlyFeeController::class, 'destroy'])->name('users.fees.destroy');

        Route::get('attendance-tokens', [AttendanceQrTokenController::class, 'index'])->name('attendance-tokens.index');
        Route::get('attendance-tokens/create', [AttendanceQrTokenController::class, 'create'])->name('attendance-tokens.create');
        Route::post('attendance-tokens', [AttendanceQrTokenController::class, 'store'])->name('attendance-tokens.store');
        Route::delete('attendance-tokens/{attendance_qr_token}', [AttendanceQrTokenController::class, 'destroy'])->name('attendance-tokens.destroy');
        Route::post('attendance-tokens/{attendance_qr_token}/toggle', [AttendanceQrTokenController::class, 'toggle'])->name('attendance-tokens.toggle');

        Route::get('leaderboard', AdminLeaderboardController::class)->name('leaderboard');
    });
});
