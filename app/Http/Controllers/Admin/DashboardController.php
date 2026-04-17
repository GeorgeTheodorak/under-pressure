<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'adminCount' => User::query()->where('role', User::ROLE_ADMIN)->count(),
            'studentCount' => User::query()->where('role', User::ROLE_STUDENT)->count(),
        ]);
    }
}
