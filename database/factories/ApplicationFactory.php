<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\PlacementJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    public function definition(): array
    {
        return [
            'placement_job_id' => PlacementJob::factory(),
            'user_id' => User::factory()->state(['role' => 'student']),
            'status' => fake()->randomElement(['pending', 'shortlisted', 'rejected', 'accepted']),
            'resume_url' => fake()->url(),
            'cover_note' => fake()->sentence(12),
        ];
    }
}