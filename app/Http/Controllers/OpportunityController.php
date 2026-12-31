<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'work_mode', 'city', 'job_type']);

        $opportunities = Opportunity::query()
            ->with(['company:id,name,location', 'skills:id,name'])
            ->where('status', 'active')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(($filters['work_mode'] ?? null) && $filters['work_mode'] !== 'all', function ($query) use ($filters) {
                $query->where('job_type', $filters['work_mode']);
            })
            ->when($filters['city'] ?? null, function ($query, $city) {
                $query->where('location', 'like', "%{$city}%");
            })
            ->when(($filters['job_type'] ?? null) && $filters['job_type'] !== 'all', function ($query) use ($filters) {
                $query->where('job_type', $filters['job_type']);
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Opportunities/Index', [
            'opportunities' => $opportunities,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Opportunity $opportunity): Response
    {
        $opportunity->load(['company', 'skills']);

        $candidateProfile = $request->user()?->candidateProfile;
        $hasApplied = $candidateProfile
            ? $opportunity->applications()
                ->where('candidate_id', $candidateProfile->id)
                ->exists()
            : false;

        $isClosed = $opportunity->status !== 'active'
            || ($opportunity->application_deadline && $opportunity->application_deadline->isPast());

        return Inertia::render('Opportunities/Show', [
            'opportunity' => $opportunity,
            'hasApplied' => $hasApplied,
            'isClosed' => $isClosed,
        ]);
    }
}
