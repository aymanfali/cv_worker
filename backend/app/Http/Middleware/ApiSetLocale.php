<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ApiSetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = config('app.supported_locales', ['en', 'ar']);
        $locale = null;

        // 1. Check route parameter (e.g. /api/v1/ar/posts or /api/ar/v1/posts)
        $routeLocale = $request->route('locale');
        if ($routeLocale && in_array($routeLocale, $supportedLocales, true)) {
            $locale = $routeLocale;
        }

        // 2. Check query parameter (e.g. /api/v1/posts?locale=ar)
        if (! $locale && $request->has('locale') && in_array($request->query('locale'), $supportedLocales, true)) {
            $locale = $request->query('locale');
        }

        // 3. Check Accept-Language header (e.g. Accept-Language: ar)
        if (! $locale && $request->hasHeader('Accept-Language')) {
            $acceptLanguage = strtolower($request->header('Accept-Language'));
            if (str_contains($acceptLanguage, 'ar')) {
                $locale = 'ar';
            } elseif (str_contains($acceptLanguage, 'en')) {
                $locale = 'en';
            }
        }

        // Default fallback
        $locale ??= config('app.locale', 'en');

        App::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        if ($request->route() && $request->route()->hasParameter('locale')) {
            $request->route()->forgetParameter('locale');
        }

        return $next($request);
    }
}
