<?php

namespace Database\Seeders;

use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoPatientSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('services.clinic.patient_email');
        $password = config('services.clinic.patient_password');

        if (blank($email) || blank($password)) {
            throw new LogicException('Set CLINIC_PATIENT_EMAIL dan CLINIC_PATIENT_PASSWORD sebelum menjalankan DemoPatientSeeder.');
        }

        DB::transaction(function () use ($email, $password): void {
            $existingUser = User::where('email', $email)->first();

            if ($existingUser !== null && $existingUser->role !== 'patient') {
                throw new LogicException('Email akun demo sudah digunakan oleh akun non-pasien.');
            }

            $user = User::updateOrCreate(['email' => $email], [
                'name' => 'Pasien Demo Hospia',
                'password' => $password,
                'role' => 'patient',
            ]);

            PatientProfile::firstOrCreate(['user_id' => $user->id], [
                'nik' => str_pad((string) $user->id, 16, '9', STR_PAD_LEFT),
                'birth_date' => '2000-01-01',
                'gender' => 'female',
                'blood_type' => 'unknown',
                'phone' => '081234567891',
                'address' => 'Alamat contoh untuk akun demo Hospia',
            ]);
        });
    }
}
