<?php

namespace Database\Factories;

use App\Models\AuthAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuthAuditLog>
 */
class AuthAuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_uuid' => (string) Str::uuid(),
            'actor_user_id' => User::factory(),
            'subject_user_id' => User::factory(),
            'action' => 'user.branches.replace',
            'old_values' => ['branch_ids' => []],
            'new_values' => ['branch_ids' => [1]],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'request_id' => (string) Str::uuid(),
        ];
    }
}
