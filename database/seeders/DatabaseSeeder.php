<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CategoriaDespesaSeeder::class);

        User::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Usuário Demonstração',
                'password' => 'demo-password-123',
                'email_verified_at' => now(),
            ],
        );
    }
}
