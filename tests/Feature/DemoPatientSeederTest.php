<?php

use App\Models\User;
use Database\Seeders\DemoPatientSeeder;
use Illuminate\Support\Facades\Hash;

test('demo patient seeder creates a usable patient and is safe to rerun', function () {
    config()->set('services.clinic.patient_email', 'pasien@email.com');
    config()->set('services.clinic.patient_password', 'pasien23');

    $this->seed(DemoPatientSeeder::class);
    $this->seed(DemoPatientSeeder::class);

    $user = User::where('email', 'pasien@email.com')->sole();
    expect($user->name)->toBe('Pasien Demo Hospia');
    expect($user->role)->toBe('patient');
    expect($user->email_verified_at)->toBeNull();
    expect(Hash::check('pasien23', $user->password))->toBeTrue();
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseHas('patient_profiles', ['user_id' => $user->id]);
    $this->post(route('login.store'), ['email' => 'pasien@email.com', 'password' => 'pasien23'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});
