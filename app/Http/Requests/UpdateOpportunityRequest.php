<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $opportunity = $this->route('opportunity');

        return $opportunity !== null && $this->user()?->can('update', $opportunity);
    }

    public function rules(): array
    {
        $opportunityId = $this->route('opportunity')?->id;

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('opportunities', 'slug')->ignore($opportunityId)],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:120'],
            'job_type' => ['nullable', 'string', 'in:full-time,part-time,internship,contract,remote'],
            'status' => ['sometimes', 'required', 'string', 'in:draft,active,closed'],
            'application_deadline' => ['nullable', 'date'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['integer', 'exists:skills,id'],
        ];
    }
}
