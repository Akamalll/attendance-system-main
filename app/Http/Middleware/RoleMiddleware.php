<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  mixed ...$roles
     * @return mixed
     */
    public function handle($request, Closure $next, ...$roles)
    {
        $user = Auth::user();
        $needle = $user ? Str::lower(User::canonicalRole($user->role)) : null;
        $haystack = array_map(static fn ($role) => Str::lower(User::canonicalRole($role)), $roles);

        if (!$needle || !in_array($needle, $haystack, true)) {
            abort(403);
        }
        return $next($request);
    }
}




