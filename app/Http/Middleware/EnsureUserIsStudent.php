<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if (! $user->isStudent()) {
            abort(403, 'Μόνο μαθητές έχουν πρόσβαση εδώ.');
        }

        return $next($request);
    }
}
