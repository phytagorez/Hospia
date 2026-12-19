<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountAccessController extends Controller
{
    public function register(): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'register', 'action' => route('registration.send', absolute: false)]);
    }

    public function sendRegistration(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $email = Str::lower($data['email']);

        try {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'password' => $data['password'],
                'role' => 'patient',
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function forgot(): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'forgot', 'action' => route('password.email', absolute: false)]);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => ['required', 'email', 'max:254']])['email']);
        Password::sendResetLink(['email' => $email, User::passwordAccountFilter(...)]);

        return back()->with('success', 'Jika akun menggunakan kata sandi, tautan pemulihan akan dikirim ke email Anda.');
    }

    public function reset(Request $request, string $token): Response
    {
        return Inertia::render('Auth/AccountAccess', ['mode' => 'reset', 'action' => route('password.update', absolute: false), 'token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $data['email'] = Str::lower($data['email']);
        $status = Password::reset([...$data, User::passwordAccountFilter(...)], function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()->route('login')->with('success', 'Kata sandi diperbarui. Silakan masuk kembali.');
    }
}
