<?php

namespace App\Http\Requests\Api\PortfolioProfile;

use App\Http\Requests\ApiFormRequest;

class UpdatePortfolioProfileRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:191'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50'],
            'resume_url' => ['nullable', 'string', 'max:500'],
            'availability_status' => ['nullable', 'string', 'in:available,limited,unavailable', 'max:30'],
            'availability_text' => ['nullable', 'string', 'max:191'],
            'years_of_experience' => ['nullable', 'integer', 'min:0'],
            'socials' => ['nullable', 'array'],
            'socials.*.platform' => ['required_with:socials', 'string', 'max:50'],
            'socials.*.url' => ['required_with:socials', 'string', 'max:500'],
            'skills' => ['nullable', 'array'],
            'skills.*.group' => ['required_with:skills', 'string', 'max:100'],
            'skills.*.items' => ['required_with:skills', 'array'],
            'skills.*.items.*' => ['string', 'max:100'],
            'stats' => ['nullable', 'array'],
            'stats.*.label' => ['required_with:stats', 'string', 'max:100'],
            'stats.*.value' => ['required_with:stats', 'string', 'max:100'],
            'seo_title' => ['nullable', 'string', 'max:191'],
            'seo_description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
