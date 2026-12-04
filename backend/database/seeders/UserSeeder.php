<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@incarail.test', 'role' => 'admin'],
            ['name' => 'Viewer', 'email' => 'viewer@incarail.test', 'role' => 'viewer'],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => 'password', 'is_active' => true],
            );

            $user->syncRoles([$data['role']]);
        }
    }
}
