<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectStageFactory extends Factory
{
    public function definition()
    {
        return [
            'project_id' => \App\Models\Project::factory(),
            'order' => $this->faker->numberBetween(1, 9),
            'name' => $this->faker->words(3, true),
            'is_completed' => false,
            'notes' => $this->faker->sentence(),
            'amount' => $this->faker->randomFloat(2, 100, 1000),
            'received_by' => $this->faker->name(),
            'survey_employee' => $this->faker->name(),
            'delivery_date' => $this->faker->date(),
            'delivery_employee' => $this->faker->name(),
            'installation_start_date' => $this->faker->date(),
            'installation_end_date' => $this->faker->date(),
            'inspection_date' => $this->faker->date(),
            'inspection_by' => $this->faker->name(),
        ];
    }

    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_completed' => true,
                'completed_at' => now(),
                'completed_by' => 1, // Default user ID
            ];
        });
    }
}