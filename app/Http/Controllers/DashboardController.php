<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if ($user->role === 'employer') {
            return $this->employerDashboard($user);
        }

        return $this->candidateDashboard($user);
    }

    private function candidateDashboard($user): Response
    {
        $profile = CandidateProfile::with('skills')
            ->where('user_id', $user->id)
            ->first();

        $completeness = 0;
        if ($profile) {
            $checks = [
                filled($profile->headline),
                filled($profile->bio),
                filled($profile->location),
                filled($profile->experience_level),
                filled($profile->availability),
                filled($profile->resume_url),
                $profile->skills->isNotEmpty(),
            ];
            $completeness = (int) round((count(array_filter($checks)) / count($checks)) * 100);
        }

        $statuses = ['submitted', 'screening', 'shortlisted', 'interview', 'offered', 'rejected'];
        $counts = array_fill_keys($statuses, 0);

        $candidateId = $profile?->id;
        $applicationsQuery = Application::query()->where(function ($q) use ($user, $candidateId) {
            if ($candidateId) {
                $q->where('candidate_id', $candidateId);
            } else {
                $q->where('user_id', $user->id);
            }
        });

        $rawCounts = (clone $applicationsQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($statuses as $status) {
            $counts[$status] = (int) ($rawCounts[$status] ?? 0);
        }

        $applicationIds = (clone $applicationsQuery)->pluck('id');

        $recentTimeline = ApplicationStatusHistory::query()
            ->whereIn('application_id', $applicationIds)
            ->with(['application.opportunity.company'])
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(function ($history) {
                $opportunity = $history->application?->opportunity;

                return [
                    'id' => $history->id,
                    'opportunity_title' => $opportunity?->title ?? 'Opportunity',
                    'company_name' => $opportunity?->company?->name,
                    'from_status' => $history->from_status,
                    'to_status' => $history->to_status,
                    'note' => $history->note,
                    'created_at' => optional($history->created_at)->diffForHumans() ?? '',
                ];
            })
            ->values();

        return Inertia::render('Dashboard', [
            'profileCompleteness' => $completeness,
            'applicationCounts' => $counts,
            'recentTimeline' => $recentTimeline,
            'opportunitiesUrl' => '/opportunities',
        ]);
    }

    private function employerDashboard($user): Response
    {
        $companyIds = Company::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $opportunitiesQuery = Opportunity::query()->whereIn('company_id', $companyIds);

        $statusCounts = (clone $opportunitiesQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $opportunityCounts = [
            'published' => (int) ($statusCounts['published'] ?? $statusCounts['active'] ?? 0),
            'pending' => (int) ($statusCounts['pending'] ?? $statusCounts['draft'] ?? 0),
            'closed' => (int) ($statusCounts['closed'] ?? 0),
        ];

        $opportunityIds = (clone $opportunitiesQuery)->pluck('id');

        $applicationsQuery = Application::query()->whereIn('opportunity_id', $opportunityIds);
        $totalApplicants = (clone $applicationsQuery)->count();

        $appCounts = (clone $applicationsQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $funnel = [
            'shortlisted' => (int) ($appCounts['shortlisted'] ?? 0),
            'interview' => (int) ($appCounts['interview'] ?? 0),
            'offered' => (int) ($appCounts['offered'] ?? 0),
            'hired' => (int) ($appCounts['hired'] ?? 0),
            'rejected' => (int) ($appCounts['rejected'] ?? 0),
        ];

        return Inertia::render('Dashboard', [
            'opportunityCounts' => $opportunityCounts,
            'totalApplicants' => $totalApplicants,
            'funnel' => $funnel,
            'createOpportunityUrl' => '/opportunities/create',
        ]);
    }
}