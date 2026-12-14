<?php

use App\Exceptions\CrmApiException;
use App\Http\Middleware\PortalAuthenticate;
use App\Http\Middleware\PortalCustomerOnly;
use App\Http\Middleware\SetLocale;
use App\Services\PortalSession;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'set.locale' => SetLocale::class,
            'portal.auth' => PortalAuthenticate::class,
            'portal.customer' => PortalCustomerOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fallback for any CRM failure a controller did not handle itself.
        $exceptions->render(function (CrmApiException $e, Request $request) {
            $locale = in_array($request->route('locale'), ['en', 'fr', 'ar'], true) ? $request->route('locale') : config('app.locale', 'en');
            app()->setLocale($locale);

            if ($e->isUnauthenticated()) {
                app(PortalSession::class)->clear($request);

                return redirect()->guest(route('portal.login', ['locale' => $locale]))
                    ->with('portal_error', __('site.portal_session_expired'));
            }

            if ($e->status === 404) {
                abort(404);
            }

            if ($e->isUnreachable()) {
                view()->share('currentLocale', $locale);
                view()->share('isRtl', $locale === 'ar');

                return response()->view('portal.unavailable', ['errorStatus' => 503], 503);
            }

            $back = url()->previous() ?: route('portal.dashboard', ['locale' => $locale]);

            return redirect($back)->with('portal_error', __('site.portal_generic_error'));
        });

        // Errors raised inside the customer portal (/{locale}/dash/*) keep the dashboard look instead of falling
        // back to the public website pages. JSON requests and the public site are left to Laravel.
        $portalErrorView = function (int $status, Request $request) {
            $segment = $request->segment(1);
            $locale = in_array($segment, ['en', 'fr', 'ar'], true) ? $segment : config('app.locale', 'en');
            app()->setLocale($locale);
            view()->share('currentLocale', $locale);
            view()->share('isRtl', $locale === 'ar');

            return response()->view('portal.unavailable', ['errorStatus' => $status], $status);
        };
        $isPortalRequest = fn (Request $request) => ! $request->expectsJson()
            && in_array($request->segment(1), ['en', 'fr', 'ar'], true)
            && $request->segment(2) === config('portal.prefix');

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($portalErrorView, $isPortalRequest) {
            if (! $isPortalRequest($request)) {
                return null;
            }
            $status = $e->getStatusCode();

            return $status >= 400 ? $portalErrorView($status, $request) : null;
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($portalErrorView, $isPortalRequest) {
            if (! $isPortalRequest($request) || $e instanceof HttpExceptionInterface) {
                return null;
            }

            // Exceptions Laravel turns into 404 / 403 / 419 itself.
            if ($e instanceof ModelNotFoundException) {
                return $portalErrorView(404, $request);
            }
            if ($e instanceof AuthorizationException) {
                return $portalErrorView(403, $request);
            }
            if ($e instanceof TokenMismatchException) {
                return $portalErrorView(419, $request);
            }

            // Validation, authentication and explicit responses keep Laravel's own handling.
            if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof HttpResponseException || $e instanceof CrmApiException) {
                return null;
            }

            // Unexpected failures: with APP_DEBUG on, keep Laravel's detailed page for developers.
            return config('app.debug') ? null : $portalErrorView(500, $request);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
