<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Internal audit accounts (and demo audits outside production). On a live server run only:
        // php artisan db:seed --class=AuditInternalSeeder --force
        $this->call(AuditInternalSeeder::class);
    }
}
