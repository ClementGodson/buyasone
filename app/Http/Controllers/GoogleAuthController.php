<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $data = $request->validate(['intent' => ['required', Rule::in(['register', 'login'])], 'account_type' => [Rule::requiredIf($request->input('intent') === 'register'), Rule::in(['buyer', 'vendor'])]]);
        $request->session()->forget(['google_intent', 'google_link']);
        $request->session()->put('google_intent', $data);
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            $request->session()->forget('google_intent');

            return back()->withErrors(['google' => 'Google sign-in is not configured yet.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google_intent');
        try {
            if (! is_array($intent) || $request->has('error')) {
                throw new \RuntimeException('Google sign-in was cancelled.');
            }
            $google = Socialite::driver('google')->user();
            $id = $google->getId();
            $email = Str::lower((string) $google->getEmail());
            if (! is_string($id) || $id === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false) !== true) {
                throw new \RuntimeException('Google did not provide a verified email.');
            }
            $user = User::where('google_id', $id)->first();
            if ($user) {
                Auth::login($user);
                $request->session()->regenerate();

                return redirect()->to($request->session()->pull('join_offer_url', route('home')));
            }
            $existing = User::where('email', $email)->first();
            if ($existing) {
                $request->session()->put('google_link', ['user_id' => $existing->id, 'google_id' => $id, 'expires' => now()->addMinutes(10)->timestamp]);

                return redirect()->route('login')->with('status', 'An account already uses this email. Sign in to that account to review linking Google.');
            }
            if (($intent['intent'] ?? null) !== 'register' || ! in_array($intent['account_type'] ?? null, ['buyer', 'vendor'], true)) {
                return redirect()->route('register')->withErrors(['google' => 'No account is linked to this Google identity. Please register first.']);
            }
            $user = new User;
            $user->username = 'user_'.Str::lower(Str::random(20));
            $user->name = mb_substr(trim((string) $google->getName()), 0, 255) ?: $user->username;
            $user->email = $email;
            $user->password = Str::random(64);
            $user->account_type = $intent['account_type'];
            $user->google_id = $id;
            $user->email_verified_at = now();
            $user->save();
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route($user->account_type.'.dashboard');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['google' => 'Google sign-in was cancelled or could not be completed. Please try again.']);
        }
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_link');
        if (! is_array($pending) || $pending['user_id'] !== Auth::id() || $pending['expires'] < now()->timestamp) {
            $request->session()->forget('google_link');

            return redirect()->route('home');
        }

        return view('auth.link-google');
    }

    public function link(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('google_link');
        abort_unless(is_array($pending) && $pending['user_id'] === Auth::id() && $pending['expires'] >= now()->timestamp, 403);
        $user = $request->user();
        if ($user->google_id || User::where('google_id', $pending['google_id'])->exists()) {
            return redirect()->route('home')->withErrors(['google' => 'This Google identity or account is already linked.']);
        }
        $user->google_id = $pending['google_id'];
        $user->save();

        return redirect()->route('home')->with('status', 'Google account linked.');
    }
}
