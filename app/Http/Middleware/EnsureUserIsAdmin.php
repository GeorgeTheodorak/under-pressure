<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Δεν έχετε δικαίωμα πρόσβασης στον πίνακα διαχείρισης.');
        }

        return $next($request);
    }
}
