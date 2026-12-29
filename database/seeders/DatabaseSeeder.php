<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@placement.pk'],
            ['name' => 'Admin User', 'password' => Hash::make('password'), 'role' => 'admin']
        );

        $employerA = User::firstOrCreate(
            ['email' => 'employer1@placement.pk'],
            ['name' => 'Employer A', 'password' => Hash::make('password'), 'role' => 'employer']
        );

        $employerB = User::firstOrCreate(
            ['email' => 'employer2@placement.pk'],
            ['name' => 'Employer B', 'password' => Hash::make('password'), 'role' => 'employer']
        );

        $candidateUser = User::firstOrCreate(
            ['email' => 'candidate@placement.pk'],
            ['name' => 'Candidate One', 'password' => Hash::make('password'), 'role' => 'candidate']
        );

        $candidateProfile = CandidateProfile::firstOrCreate(
            ['user_id' => $candidateUser->id],
            [
                'headline' => 'Full-Stack Developer',
                'location' => 'Islamabad',
                'education' => [['degree' => 'BS CS', 'institution' => 'Demo University']],
                'experience' => [['role' => 'Intern', 'company' => 'Placement.pk']],
            ]
        );

        $companyA = Company::firstOrCreate(
            ['slug' => 'placement-pk'],
            [
                'owner_id' => $employerA->id,
                'name' => 'Placement.pk',
                'industry' => 'EdTech',
                'location' => 'Islamabad',
                'is_verified' => true,
            ]
        );

        $companyB = Company::firstOrCreate(
            ['slug' => 'systems-lab'],
            [
                'owner_id' => $employerB->id,
                'name' => 'Systems Lab',
                'industry' => 'Software',
                'location' => 'Lahore',
                'is_verified' => true,
            ]
        );

        $oppA = Opportunity::firstOrCreate(
            ['slug' => 'laravel-developer'],
            [
                'company_id' => $companyA->id,
                'title' => 'Laravel Developer',
                'description' => 'Backend Laravel API development.',
                'location' => 'Islamabad',
                'job_type' => 'full-time',
                'status' => 'active',
            ]
        );

        Opportunity::firstOrCreate(
            ['slug' => 'vue-frontend-intern'],
            [
                'company_id' => $companyB->id,
                'title' => 'Vue Frontend Intern',
                'description' => 'Build Vue 3 UI components.',
                'location' => 'Lahore',
                'job_type' => 'internship',
                'status' => 'active',
            ]
        );

        Skill::firstOrCreate(['slug' => 'laravel'], ['name' => 'Laravel']);
        Skill::firstOrCreate(['slug' => 'vue-js'], ['name' => 'Vue.js']);
        Skill::firstOrCreate(['slug' => 'sql'], ['name' => 'SQL']);

        $application = Application::firstOrCreate(
            [
                'opportunity_id' => $oppA->id,
                'candidate_id' => $candidateProfile->id,
            ],
            [
                'status' => 'submitted',
                'resume_url' => 'https://example.com/resume.pdf',
                'cover_note' => 'Excited to apply for the Laravel Developer role.',
                'applied_at' => now(),
            ]
        );

        ApplicationStatusHistory::firstOrCreate(
            [
                'application_id' => $application->id,
                'to_status' => 'submitted',
            ],
            [
                'changed_by' => $candidateUser->id,
                'from_status' => null,
                'note' => 'Initial application submitted.',
            ]
        );
    }
}