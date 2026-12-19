<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('registration creates a patient immediately and allows password login', function () {
    $email = 'pasien@example.com';
    $credentials = [
        'name' => 'Nama Pasien',
        'email' => $email,
        'password' => 'kata-sandi-baru',
        'password_confirmation' => 'kata-sandi-baru',
    ];

    $this->post(route('registration.send'), ['email' => $email])->assertSessionHasErrors(['name', 'password']);
    $this->post(route('registration.send'), [...$credentials, 'role' => 'admin'])
        ->assertRedirect(route('dashboard'));

    $user = User::where('email', $email)->sole();
    expect($user->name)->toBe('Nama Pasien');
    expect($user->role)->toBe('patient');
    expect($user->email_verified_at)->toBeNull();
    expect(Hash::check($credentials['password'], $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseCount('patient_profiles', 0);
    $this->get(route('dashboard'))->assertRedirect(route('patient.profile'));
    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->post(route('login.store'), ['email' => $email, 'password' => $credentials['password']])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('registration rejects an email already in use', function () {
    User::factory()->create(['email' => 'pasien@example.com']);

    $this->post(route('registration.send'), [
        'name' => 'Nama Pasien',
        'email' => 'pasien@example.com',
        'password' => 'kata-sandi-baru',
        'password_confirmation' => 'kata-sandi-baru',
    ])->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);

    $this->assertDatabaseCount('users', 1);
    $this->assertGuest();
});

test('old confirmation route no longer creates accounts', function () {
    $this->get('/daftar/konfirmasi')->assertNotFound();
    $this->post('/daftar/konfirmasi')->assertNotFound();
    $this->assertDatabaseCount('users', 0);
});

test('a password reset replaces the password and consumes the reset token', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
    $notice = Notification::sent($user, ResetPassword::class)->sole();
    $data = ['email' => $user->email, 'token' => $notice->token, 'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru'];

    $this->post(route('password.update'), $data)->assertRedirect(route('login'));
    expect(Hash::check('kata-sandi-baru', $user->fresh()->password))->toBeTrue();
    $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'kata-sandi-baru'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('Google accounts do not receive password reset links', function () {
    Notification::fake();
    $user = User::factory()->create(['google_id' => 'google-test-account']);

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
    Notification::assertNothingSent();
});
