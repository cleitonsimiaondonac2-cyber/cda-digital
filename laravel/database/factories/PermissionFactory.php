<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::slug(fake()->unique()->words(3, true), '_');

        return [
            'name' => $name,
            'label' => Str::title(str_replace('_', ' ', $name)),
        ];
    }
}
