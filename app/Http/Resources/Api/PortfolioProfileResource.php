<?php

namespace App\Http\Resources\Api;

use App\Services\PortfolioProfileService;
use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortfolioProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'headline' => $this->headline,
            'tagline' => $this->tagline,
            'bio' => $this->bio,
            'location' => $this->location,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'avatar_url' => PublicStorageUrl::resolve($this->avatar),
            'resume_url' => $this->resume_url,
            'resume_full_url' => PublicStorageUrl::resolve($this->resume_url),
            'availability_status' => $this->availability_status,
            'availability_text' => $this->availability_text,
            'years_of_experience' => (int) $this->years_of_experience,
            'socials' => PortfolioProfileService::decodeJson($this->socials),
            'skills' => PortfolioProfileService::decodeJson($this->skills),
            'stats' => PortfolioProfileService::decodeJson($this->stats),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
