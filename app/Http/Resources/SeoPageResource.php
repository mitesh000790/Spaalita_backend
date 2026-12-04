<?php

namespace App\Http\Resources;

use App\Models\SeoPage;
use Illuminate\Http\Request;

/** @mixin SeoPage */
class SeoPageResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            '_id' => $this->id,
            'slug' => $this->slug,
            'path' => $this->path,
            'canonicalUrl' => $this->canonical_url,
            'title' => $this->title,
            'description' => $this->description,
            'keywords' => $this->keywords,
            'h1' => $this->h1,
            'aiOverview' => $this->ai_overview,
            'sections' => $this->sections ?? [],
            'faqs' => $this->faqs ?? [],
            'jsonLd' => $this->json_ld ?? (object) [],
            'ogTitle' => $this->og_title,
            'ogDescription' => $this->og_description,
            'ogImage' => $this->og_image,
            'robots' => $this->robots,
            'status' => $this->status,
            'createdAt' => self::isoDate($this->created_at),
            'updatedAt' => self::isoDate($this->updated_at),
        ];
    }
}
