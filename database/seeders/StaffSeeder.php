<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\StaffRole;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo accounts are allowed only in local/testing environments.');
        }

        foreach (StaffRole::ALL as $role) {
            User::firstOrCreate(
                [
                    'email' => $role . '@thalassemia.test',
                ],
                [
                    'name' => ucfirst($role),
                    'password' => 'Test@123456',
                    'role' => $role,
                ]
            );
        }
    }
}
