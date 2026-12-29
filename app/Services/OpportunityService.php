<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function create(User $actor, array $data): Opportunity
    {
        $company = Company::findOrFail((int) $data['company_id']);

        if ($actor->role !== 'admin' && (int) $company->owner_id !== (int) $actor->id) {
            throw new AuthorizationException('You do not own this company.');
        }

        return DB::transaction(function () use ($company, $data): Opportunity {
            $slug = $data['slug'] ?? $this->uniqueSlug($data['title']);

            $opportunity = Opportunity::create([
                'company_id' => $company->id,
                'title' => $data['title'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'location' => $data['location'] ?? $company->location,
                'job_type' => $data['job_type'] ?? 'full-time',
                'status' => $data['status'] ?? 'draft',
                'application_deadline' => $data['application_deadline'] ?? null,
            ]);

            if (array_key_exists('skill_ids', $data)) {
                $opportunity->skills()->sync($data['skill_ids'] ?? []);
            }

            return $opportunity->fresh(['company', 'skills']) ?? $opportunity;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Opportunity $opportunity, array $data): Opportunity
    {
        return DB::transaction(function () use ($opportunity, $data): Opportunity {
            $payload = array_intersect_key($data, array_flip([
                'title',
                'slug',
                'description',
                'location',
                'job_type',
                'status',
                'application_deadline',
            ]));

            if ($payload !== []) {
                $opportunity->update($payload);
            }

            if (array_key_exists('skill_ids', $data)) {
                $opportunity->skills()->sync($data['skill_ids'] ?? []);
            }

            return $opportunity->fresh(['company', 'skills']) ?? $opportunity;
        });
    }

    public function delete(Opportunity $opportunity): void
    {
        DB::transaction(function () use ($opportunity): void {
            $opportunity->delete();
        });
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'opportunity';
        $slug = $base;
        $counter = 2;

        while (Opportunity::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}