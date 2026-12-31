<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Opportunity;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function store(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $user = $request->user();

        if ($opportunity->status !== 'active' || ($opportunity->application_deadline && $opportunity->application_deadline->isPast())) {
            return back()->withErrors(['general' => 'This opportunity is no longer accepting applications.']);
        }

        $validated = $request->validate([
            'cover_letter' => ['required', 'string', 'min:20', 'max:3000'],
            'resume' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $candidateProfile = $user->candidateProfile()->firstOrCreate([
            'user_id' => $user->id,
        ]);

        $resumeUrl = $candidateProfile->resume_url;
        if ($request->hasFile('resume')) {
            $path = $request->file('resume')->store('resumes', 'public');
            $resumeUrl = asset('storage/' . $path);
        }

        try {
            Application::create([
                'opportunity_id' => $opportunity->id,
                'candidate_id' => $candidateProfile->id,
                'status' => 'submitted',
                'cover_note' => $validated['cover_letter'],
                'resume_url' => $resumeUrl,
                'applied_at' => now(),
            ]);
        } catch (QueryException $e) {
            return back()->withErrors(['general' => 'You have already applied to this opportunity.']);
        }

        return redirect()
            ->route('opportunities.show', $opportunity)
            ->with('success', 'Application submitted successfully!');
    }
}
