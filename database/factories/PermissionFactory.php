<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('test.??????'),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'module' => 'test',
            'is_active' => true,
        ];
    }
}
