<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out accounts that an admin deactivated while they were still signed in.
 */
class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            // Only the audit login ends; the shared session keeps a certification login, if any.
            Auth::guard('audit')->logout();
            $request->session()->regenerate(destroy: true);
            $request->session()->regenerateToken();

            return redirect()->route('audit.login')->with('status', 'Akun Anda dinonaktifkan. Hubungi administrator.');
        }

        return $next($request);
    }
}
