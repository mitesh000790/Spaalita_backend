<?php

use App\Models\SeoPage;
use App\Support\SeoPages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_pages', function (Blueprint $table) {
            $table->objectId('id')->primary();
            $table->string('slug')->unique();
            $table->string('path')->unique();
            $table->string('canonical_url');
            $table->string('title');
            $table->string('description', 320);
            $table->string('keywords', 500)->nullable();
            $table->string('h1');
            $table->text('ai_overview');
            $table->json('sections')->nullable();
            $table->json('faqs')->nullable();
            $table->json('json_ld')->nullable();
            $table->string('og_title')->nullable();
            $table->string('og_description', 320)->nullable();
            $table->text('og_image')->nullable();
            $table->string('robots', 100)->default('index, follow');
            $table->string('status', 20)->default('active')->index();
            $table->datetimes(3);
        });

        foreach (SeoPages::all() as $page) {
            SeoPage::query()->create([
                'slug' => $page['slug'],
                'path' => $page['path'],
                'canonical_url' => $page['url'],
                'title' => $page['title'],
                'description' => $page['description'],
                'keywords' => null,
                'h1' => $page['h1'],
                'ai_overview' => $page['aiOverview'],
                'sections' => $page['sections'],
                'faqs' => $page['faqs'],
                'json_ld' => $page['jsonLd'],
                'og_title' => $page['title'],
                'og_description' => $page['description'],
                'og_image' => null,
                'robots' => 'index, follow',
                'status' => 'active',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pages');
    }
};
