<?php

namespace App\Models;

class SeoPage extends BaseModel
{
    public const STATUSES = ['active', 'inactive'];

    protected $fillable = [
        'slug',
        'path',
        'canonical_url',
        'title',
        'description',
        'keywords',
        'h1',
        'ai_overview',
        'sections',
        'faqs',
        'json_ld',
        'og_title',
        'og_description',
        'og_image',
        'robots',
        'status',
    ];

    protected $casts = [
        'sections' => 'array',
        'faqs' => 'array',
        'json_ld' => 'array',
    ];

    protected $attributes = [
        'status' => 'active',
        'robots' => 'index, follow',
    ];

    protected function schemaRules(): array
    {
        return [
            'slug' => ['path' => 'slug', 'required' => 'Please provide a page slug'],
            'path' => ['path' => 'path', 'required' => 'Please provide a page path'],
            'canonical_url' => ['path' => 'canonicalUrl', 'required' => 'Please provide a canonical URL'],
            'title' => ['path' => 'title', 'required' => 'Please provide a meta title'],
            'description' => ['path' => 'description', 'required' => 'Please provide a meta description'],
            'h1' => ['path' => 'h1', 'required' => 'Please provide an H1'],
            'status' => ['path' => 'status', 'enum' => self::STATUSES],
        ];
    }
}
