<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\PlacementJob;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $recruiter = User::factory()->create([
            'name' => 'Demo Recruiter',
            'email' => 'recruiter@example.com',
            'role' => 'recruiter',
        ]);

        $student = User::factory()->create([
            'name' => 'Demo Student',
            'email' => 'student@example.com',
            'role' => 'student',
        ]);

        User::factory()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $jobs = PlacementJob::factory()
            ->count(5)
            ->create(['posted_by' => $recruiter->id]);

        foreach ($jobs->take(2) as $job) {
            Application::factory()->create([
                'placement_job_id' => $job->id,
                'user_id' => $student->id,
                'status' => 'pending',
            ]);
        }
    }
}