<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserBranch>
 */
class UserBranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'branch_id' => fake()->unique()->numberBetween(1, 1000000),
            'is_active' => true,
            'assigned_by' => null,
        ];
    }
}
