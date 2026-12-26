<?php

namespace Database\Factories;

use App\Models\PlacementJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlacementJobFactory extends Factory
{
    protected $model = PlacementJob::class;

    public function definition(): array
    {
        return [
            'posted_by' => User::factory()->state(['role' => 'recruiter']),
            'title' => fake()->jobTitle(),
            'company_name' => fake()->company(),
            'location' => fake()->city(),
            'job_type' => fake()->randomElement(['internship', 'full-time', 'remote']),
            'stipend_or_salary' => fake()->randomElement(['$800/mo', '$1,200/mo', 'Competitive', null]),
            'description' => fake()->paragraphs(2, true),
            'application_deadline' => fake()->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d'),
        ];
    }
}
