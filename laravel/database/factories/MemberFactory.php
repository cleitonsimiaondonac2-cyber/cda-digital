<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_number' => (string) fake()->unique()->numberBetween(1000, 999999),
            'license_number' => fake()->unique()->numerify('##########'),
            'full_name' => fake()->name(),
            'status' => 'active',
            'joined_on' => fake()->date(),
            'data_quality_flag' => null,
            'source_ref' => null,
            'legacy_ref' => null,
        ];
    }
}
