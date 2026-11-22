<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs every /audit-internal request, and the Livewire updates of its pages, as the internal audit module:
 * its own session guard, Indonesian texts and Jakarta time. The certification app on the same domain
 * keeps its own guard, locale and timezone from .env.
 */
class SetAuditInternalContext
{
    /** @var string */
    public const GUARD = 'audit';

    /** @var string */
    public const LOCALE = 'id';

    /** @var string */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        static::apply();

        return $next($request);
    }

    /**
     * Also called by the audit test case, because Livewire::test() skips route middleware.
     */
    public static function apply(): void
    {
        Auth::shouldUse(self::GUARD);

        // Carbon follows the app locale, so month names in dates and PDFs become Indonesian too.
        App::setLocale(self::LOCALE);

        config(['app.timezone' => self::TIMEZONE]);
        date_default_timezone_set(self::TIMEZONE);
    }
}
