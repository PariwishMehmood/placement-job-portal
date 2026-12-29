<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCandidateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:120'],
            'resume_url' => ['nullable', 'url', 'max:255'],
            'education' => ['nullable', 'array'],
            'experience' => ['nullable', 'array'],
            'skills' => ['nullable', 'array'],
            'skills.*.id' => ['required_with:skills', 'integer', 'exists:skills,id'],
            'skills.*.proficiency' => ['nullable', 'string', 'in:beginner,intermediate,advanced'],
            'skills.*.years_exp' => ['nullable', 'integer', 'min:0', 'max:50'],
        ];
    }
}
