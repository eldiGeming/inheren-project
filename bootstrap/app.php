<?php

// use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance; // WAJIB ADA
use App\Http\Middleware\SetAuditInternalContext;
use App\Livewire\Auth\Login;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            // Internal audit module at /audit-internal (route names audit.*).
            __DIR__.'/../routes/audit-internal.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Fix typo: appearance
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            // HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->trustProxies(
            '*',
            Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO
        );

        // Internal audit module.
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Logged-in users who open a login page go to the start page of their own app.
        $middleware->redirectUsersTo(fn (Request $request) => $request->routeIs('audit.*')
            ? route('audit.home')
            : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Audit guests go to the audit login. The page they asked for is kept under the audit module's own
        // session key, because Laravel's url.intended is read by the certification login in the same session.
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! in_array(SetAuditInternalContext::GUARD, $exception->guards(), true) || $request->expectsJson()) {
                return null;
            }

            if ($request->isMethod('GET')) {
                $request->session()->put(Login::INTENDED_URL_KEY, $request->fullUrl());
            }

            return redirect()->route('audit.login');
        });
    })
    ->create();
