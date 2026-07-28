<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ResearchLabAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->session()->get('researchlab_authenticated', false)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Authentication required',
                ], 401);
            }

            return redirect('/login');
        }

        return $next($request);
    }
}
