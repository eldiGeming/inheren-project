<?php

namespace Database\Factories;

use App\Models\AuditCompany;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditCompany>
 */
class AuditCompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'PT '.fake()->unique()->company(),
            'logo_path' => null,
        ];
    }
}
