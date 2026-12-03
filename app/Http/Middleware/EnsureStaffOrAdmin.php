<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffOrAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStaffOrAdmin()) {
            abort(403, 'Akses khusus administrator dan staf operasional.');
        }

        return $next($request);
    }
}
