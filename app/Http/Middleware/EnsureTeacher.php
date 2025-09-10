<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTeacher
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();

        // Allow teacher or admin
        if ($u && in_array($u->role, ['teacher','admin'], true)) {
            return $next($request);
        }

        // Otherwise forbid
        abort(403);
    }
}
