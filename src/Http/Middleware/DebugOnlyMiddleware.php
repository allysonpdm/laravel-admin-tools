<?php

namespace AdminToolsLibrary\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DebugOnlyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!config('app.debug')) {
            abort(403, 'Admin tools are only available in debug mode.');
        }

        return $next($request);
    }
}
