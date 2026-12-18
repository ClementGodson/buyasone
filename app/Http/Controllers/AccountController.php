<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['username' => Str::lower((string) $request->input('username')), 'email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[a-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_type' => ['required', Rule::in(['buyer', 'vendor'])],
        ]);
        $user = new User;
        $user->name = $data['username'];
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->account_type = $data['account_type'];
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->account_type.'.dashboard');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $identifier = Str::lower(trim($data['login']));
        $key = Str::transliterate($identifier.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        $field = str_contains($identifier, '@') ? 'email' : 'username';
        if (! Auth::attempt([$field => $identifier, 'password' => $data['password']])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login' => 'The supplied credentials are incorrect.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $pending = $request->session()->get('google_link');
        if (is_array($pending) && $pending['user_id'] === Auth::id() && $pending['expires'] >= now()->timestamp) {
            return redirect()->route('google.link.confirm');
        }
        $request->session()->forget('google_link');

        return redirect()->to($request->session()->pull('join_offer_url', route('home')));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
