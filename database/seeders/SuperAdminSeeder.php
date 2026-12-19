<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@portfolio-saas.test'],
            [
                'tenant_id' => null,
                'name' => 'Platform Super Admin',
                'password' => 'password',
                'role' => UserRole::SUPER_ADMIN,
                'is_active' => true,
            ]
        );
    }
}
