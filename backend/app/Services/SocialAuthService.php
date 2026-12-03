<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\SocialLoginCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class SocialAuthService
{
    public function resolve(string $provider, SocialiteUser $socialUser): User
    {
        return DB::transaction(function () use ($provider, $socialUser) {
            $account = SocialAccount::where(['provider' => $provider, 'provider_user_id' => $socialUser->getId()])->first();
            if ($account) {
                return $account->user;
            }
            $email = $socialUser->getEmail();
            $user = $email ? User::where('email', $email)->first() : null;
            if (! $user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'New user',
                    'email' => $email ?: sprintf('%s-%s@social.invalid', $provider, $socialUser->getId()),
                    'email_verified_at' => $email ? now() : null,
                    'password' => Hash::make(Str::random(48)),
                    'role' => 'user',
                ]);
            }
            $user->socialAccounts()->create(['provider' => $provider, 'provider_user_id' => $socialUser->getId(), 'provider_email' => $email, 'avatar' => $socialUser->getAvatar()]);

            return $user;
        });
    }

    public function issueCode(User $user): string
    {
        $plain = Str::random(64);
        SocialLoginCode::create(['user_id' => $user->id, 'code_hash' => hash('sha256', $plain), 'expires_at' => now()->addMinutes(5)]);

        return $plain;
    }

    public function exchange(string $plain, string $deviceName): array
    {
        return DB::transaction(function () use ($plain, $deviceName) {
            $code = SocialLoginCode::where('code_hash', hash('sha256', $plain))->lockForUpdate()->first();
            abort_unless($code && ! $code->used_at && $code->expires_at->isFuture(), 422, 'Invalid or expired social login code.');
            $code->update(['used_at' => now()]);

            return ['access_token' => $code->user->createToken($deviceName)->plainTextToken, 'token_type' => 'Bearer', 'user' => $code->user];
        });
    }
}
