<?php

namespace App\Http\Controllers\AuditInternal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::guard('audit')->logout();

        // The session is shared with the certification app: end only the audit login (new session ID and
        // CSRF token) instead of invalidating the whole session, which would log that app out too.
        $request->session()->regenerate(destroy: true);
        $request->session()->regenerateToken();

        return redirect()->route('audit.login');
    }
}
