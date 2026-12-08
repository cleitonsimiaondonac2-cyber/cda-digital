<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::slug(fake()->unique()->words(2, true), '_');

        return [
            'name' => $name,
            'label' => Str::title(str_replace('_', ' ', $name)),
        ];
    }
}
