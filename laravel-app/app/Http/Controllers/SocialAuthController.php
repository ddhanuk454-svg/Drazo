<?php

namespace App\Http\Controllers;

use App\Services\CustomerCart;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

class SocialAuthController extends Controller
{
    public function __construct(private CustomerCart $customerCart) {}

    public function redirect(string $provider)
    {
        $this->ensureProvider($provider);
        if (! $this->isConfigured($provider)) {
            return redirect()->route('login')->withErrors([
                'social' => ucfirst($provider).' sign-in is not configured yet.',
            ]);
        }

        $driver = Socialite::driver($provider);
        $driver->scopes($provider === 'google' ? ['openid', 'email', 'profile'] : ['email', 'public_profile']);

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        $this->ensureProvider($provider);
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'social' => 'Sign-in was cancelled. You can try again or use your email and password.',
            ]);
        }
        if (! $this->isConfigured($provider)) {
            return redirect()->route('login')->withErrors([
                'social' => ucfirst($provider).' sign-in is not configured yet.',
            ]);
        }

        try {
            $providerUser = Socialite::driver($provider)->user();
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'social' => 'The sign-in session expired. Please try again.',
            ]);
        } catch (IdentityProviderException|GuzzleException $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'social' => ucfirst($provider).' could not complete sign-in. Please try again.',
            ]);
        }

        $providerUserId = $providerUser->getId();
        $validProviderUserId = is_string($providerUserId) || is_int($providerUserId);
        if (! $validProviderUserId || (string) $providerUserId === '' || strlen((string) $providerUserId) > 191) {
            return redirect()->route('login')->withErrors([
                'social' => ucfirst($provider).' did not return a valid account identifier.',
            ]);
        }
        $providerUserId = (string) $providerUserId;
        $email = strtolower(trim((string) $providerUser->getEmail()));
        $rawUser = $providerUser->getRaw();
        $emailVerified = $provider === 'google'
            && filter_var($rawUser['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $user = DB::transaction(function () use ($provider, $providerUserId, $email, $emailVerified, $providerUser) {
            $linkedAccount = DB::table('social_accounts')
                ->where('provider', $provider)
                ->where('provider_user_id', $providerUserId)
                ->first();

            if ($linkedAccount) {
                return DB::table('users')
                    ->where('id', $linkedAccount->user_id)
                    ->where('role', 'customer')
                    ->where('status', 'active')
                    ->first();
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
                return null;
            }

            $user = DB::table('users')->where('email', $email)->lockForUpdate()->first();
            if ($user) {
                if ($user->role !== 'customer' || $user->status !== 'active' || ! $emailVerified) {
                    return null;
                }
            } else {
                $name = trim((string) ($providerUser->getName() ?: $providerUser->getNickname() ?: 'DRAZOE customer'));
                $userId = DB::table('users')->insertGetId([
                    'full_name' => Str::limit($name, 120, ''),
                    'email' => $email,
                    'password_hash' => Hash::make(Str::random(64)),
                    'role' => 'customer',
                    'status' => 'active',
                    'email_verified_at' => $emailVerified ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $user = DB::table('users')->where('id', $userId)->first();
            }

            DB::table('social_accounts')->insert([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
                'provider_email' => $email,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $user;
        });

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'social' => 'This social account cannot be linked to an active customer account. Sign in with your password or use a verified Google email.',
            ]);
        }

        DB::table('users')->where('id', $user->id)->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $this->customerCart->mergeGuestCart((int) $user->id, (array) $request->session()->get('cart', []));
        $request->session()->forget('cart');
        $request->session()->put(['user_id' => $user->id, 'user_name' => $user->full_name]);

        if ($request->session()->pull('checkout_after_login')) {
            return redirect()->route('checkout');
        }

        return redirect()->route('profile');
    }

    private function ensureProvider(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);
    }

    private function isConfigured(string $provider): bool
    {
        return is_string(config("services.{$provider}.client_id"))
            && trim(config("services.{$provider}.client_id")) !== ''
            && is_string(config("services.{$provider}.client_secret"))
            && trim(config("services.{$provider}.client_secret")) !== ''
            && is_string(config("services.{$provider}.redirect"))
            && filter_var(config("services.{$provider}.redirect"), FILTER_VALIDATE_URL) !== false;
    }
}
