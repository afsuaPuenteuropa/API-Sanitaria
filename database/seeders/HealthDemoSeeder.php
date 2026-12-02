<?php

namespace Database\Seeders;

use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class HealthDemoSeeder extends Seeder
{
    /**
     * Seed a doctor, two patients and their medical histories.
     */
    public function run(): void
    {
        $doctor = $this->verified(User::updateOrCreate(
            ['email' => 'medico@salud.test'],
            [
                'name' => 'Dra. Elena Martínez',
                'password' => 'Medico123!',
                'role' => User::ROLE_DOCTOR,
                'weight' => null,
                'height' => null,
                'allergies' => null,
            ],
        ));

        $juan = $this->verified(User::updateOrCreate(
            ['email' => 'paciente@salud.test'],
            [
                'name' => 'Juan Pérez',
                'password' => 'Paciente123!',
                'role' => User::ROLE_PATIENT,
                'weight' => 72.50,
                'height' => 1.76,
                'allergies' => 'Penicilina',
            ],
        ));

        $maria = $this->verified(User::updateOrCreate(
            ['email' => 'paciente2@salud.test'],
            [
                'name' => 'María López',
                'password' => 'Paciente123!',
                'role' => User::ROLE_PATIENT,
                'weight' => 64.20,
                'height' => 1.62,
                'allergies' => 'Ninguna conocida',
            ],
        ));

        $this->seedHistory($juan, $doctor, [
            [
                'date' => '2026-09-15',
                'diagnosis' => 'Hipertensión arterial etapa 1',
                'treatment' => 'Losartán 50 mg cada 12 horas',
                'notes' => 'Se recomienda reducir el consumo de sal y realizar actividad física.',
            ],
            [
                'date' => '2026-10-20',
                'diagnosis' => 'Control de hipertensión',
                'treatment' => 'Continuar con Losartán 50 mg cada 12 horas',
                'notes' => 'Presión arterial 128/82 mmHg. Evolución favorable.',
            ],
            [
                'date' => '2026-11-25',
                'diagnosis' => 'Faringitis aguda',
                'treatment' => 'Azitromicina 500 mg cada 24 horas por 5 días',
                'notes' => 'Paciente alérgico a la penicilina; se indicó antibiótico alternativo.',
            ],
        ]);

        $this->seedHistory($maria, $doctor, [
            [
                'date' => '2026-08-10',
                'diagnosis' => 'Diabetes mellitus tipo 2',
                'treatment' => 'Metformina 850 mg cada 12 horas',
                'notes' => 'Solicitar hemoglobina glicosilada en tres meses.',
            ],
            [
                'date' => '2026-11-18',
                'diagnosis' => 'Control metabólico',
                'treatment' => 'Continuar con Metformina 850 mg cada 12 horas',
                'notes' => 'Glucosa en ayunas 118 mg/dL. Se refuerza plan alimentario.',
            ],
        ]);
    }

    /**
     * Mark a seeded user as email verified.
     */
    private function verified(User $user): User
    {
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * Insert the given history entries for a patient without duplicating them.
     *
     * @param  array<int, array{date: string, diagnosis: string, treatment: string, notes?: string}>  $entries
     */
    private function seedHistory(User $patient, User $doctor, array $entries): void
    {
        foreach ($entries as $entry) {
            MedicalRecord::query()->firstOrCreate(
                [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'date' => $entry['date'],
                    'diagnosis' => $entry['diagnosis'],
                ],
                [
                    'treatment' => $entry['treatment'],
                    'notes' => $entry['notes'] ?? null,
                ],
            );
        }
    }
}
