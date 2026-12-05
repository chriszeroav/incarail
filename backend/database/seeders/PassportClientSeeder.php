<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Client;

class PassportClientSeeder extends Seeder
{
    private const CLIENT_NAME = 'Inca Rail Personal Access Client';

    public function run(): void
    {
        if (Client::query()->where('name', self::CLIENT_NAME)->exists()) {
            return;
        }

        Artisan::call('passport:client', [
            '--personal' => true,
            '--name' => self::CLIENT_NAME,
            '--provider' => 'users',
            '--no-interaction' => true,
        ]);
    }
}
