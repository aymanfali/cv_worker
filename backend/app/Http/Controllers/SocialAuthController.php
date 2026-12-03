<?php

namespace App\Http\Controllers;

use App\Services\SocialAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'github', 'linkedin'];

    private const DRIVERS = ['google' => 'google', 'github' => 'github', 'linkedin' => 'linkedin-openid'];

    public function redirect(Request $request): RedirectResponse
    {
        $locale = $request->route('locale');
        $provider = $request->route('provider');

        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        session(['social_locale' => $locale]);

        return Socialite::driver(self::DRIVERS[$provider])->redirect();
    }

    public function callback(
        string $provider,
        SocialAuthService $service
    ): RedirectResponse {
        abort_unless(
            in_array($provider, self::PROVIDERS, true),
            404
        );

        $locale = session()->pull('social_locale') ?: 'en';

        try {
            $socialUser = Socialite::driver(
                self::DRIVERS[$provider]
            )->user();

            $user = $service->resolve(
                $provider,
                $socialUser
            );

            $code = $service->issueCode($user);

            return redirect()->away(
                rtrim(config('app.frontend_url'), '/')
                    . "/{$locale}/auth/callback?code="
                    . urlencode($code)
            );
        } catch (Throwable $error) {
            report($error);

            return redirect()->away(
                rtrim(config('app.frontend_url'), '/')
                    . "/{$locale}/login?social_error=1"
            );
        }
    }
}
