<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        // OWNER always has full access across the application.
        if ($user->isOwner()) {
            return $next($request);
        }

        $allowedRoles = array_map(
            static fn (string $role): ?UserRole => UserRole::tryFrom(strtoupper(trim($role))),
            $roles
        );

        if (! in_array($user->role, array_filter($allowedRoles), true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.');
        }

        return $next($request);
    }
}
