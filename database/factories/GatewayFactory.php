<?php

namespace Database\Factories;

use App\Models\Gateway;
use Illuminate\Database\Eloquent\Factories\Factory;

class GatewayFactory extends Factory
{
    protected $model = Gateway::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['gateway1', 'gateway2']),
            'is_active' => true,
            'priority' => fake()->numberBetween(1, 10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function gateway1(): static
    {
        return $this->state(['name' => 'gateway1', 'priority' => 1]);
    }

    public function gateway2(): static
    {
        return $this->state(['name' => 'gateway2', 'priority' => 2]);
    }
}
