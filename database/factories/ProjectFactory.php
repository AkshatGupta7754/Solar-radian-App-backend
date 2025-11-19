<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence(),
            'customer_id' => \App\Models\User::factory(),
            'assigned_to' => \App\Models\User::factory(),
            'total_value' => $this->faker->randomFloat(2, 1000, 10000),
            'advance_payment' => 0,
            'main_payment' => 0,
            'final_payment' => 0,
            'utility_provider' => $this->faker->randomElement(['BRPL', 'BYPL', 'TATA']),
            'progress' => 0,
            'estimated_completion' => $this->faker->dateTimeBetween('+1 month', '+6 months'),
        ];
    }
}