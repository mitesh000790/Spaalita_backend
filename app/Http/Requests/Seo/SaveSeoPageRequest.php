<?php

namespace App\Http\Requests\Seo;

use App\Http\Requests\ApiFormRequest;

class SaveSeoPageRequest extends ApiFormRequest
{
    protected ?string $failureMessage = 'Please provide all required SEO fields.';

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:100'],
            'path' => ['required', 'string', 'max:255'],
            'canonicalUrl' => ['required', 'url', 'max:255'],
            'title' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:320'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'h1' => ['required', 'string', 'max:255'],
            'aiOverview' => ['nullable', 'string'],
            'sections' => ['nullable', 'array'],
            'faqs' => ['nullable', 'array'],
            'jsonLd' => ['nullable', 'array'],
            'ogTitle' => ['nullable', 'string', 'max:255'],
            'ogDescription' => ['nullable', 'string', 'max:320'],
            'ogImage' => ['nullable', 'string', 'max:2048'],
            'robots' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ];
    }
}
