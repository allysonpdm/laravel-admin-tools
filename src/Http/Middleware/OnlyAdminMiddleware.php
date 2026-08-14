<?php

namespace AdminToolsLibrary\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class OnlyAdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!$this->isAdmin(auth()->user())) {
            abort(403, 'You do not have permission to access admin tools.');
        }

        return $next($request);
    }

    private function isAdmin($user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->is_admin ?? false;
    }
}
