<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seo\SaveSeoPageRequest;
use App\Http\Resources\SeoPageResource;
use App\Models\SeoPage;
use App\Support\SeoPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SeoController extends Controller
{
    public function index(): JsonResponse
    {
        // The built-in pages are only a stand-in for an empty table: hiding every page lists none
        if (SeoPage::query()->exists()) {
            $pages = SeoPage::query()->where('status', '!=', 'inactive')->orderBy('slug')->get();

            return response()->json([
                'success' => true,
                'data' => SeoPageResource::collection($pages),
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => array_values(SeoPages::all()),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $page = SeoPage::query()->where('slug', $slug)->first();

        if ($page !== null) {
            if ($page->status === 'inactive') {
                return response()->json(['success' => false, 'message' => 'SEO page not found'], 404);
            }

            return response()->json(['success' => true, 'data' => $this->resourcePage($page)]);
        }

        $fallback = SeoPages::find($slug);

        return $fallback === null
            ? response()->json(['success' => false, 'message' => 'SEO page not found'], 404)
            : response()->json(['success' => true, 'data' => $fallback]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $query = SeoPage::query();
        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('slug', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('path', 'like', "%{$search}%");
            });
        }

        $pages = $query->orderBy('slug')->get();

        return response()->json([
            'success' => true,
            'data' => SeoPageResource::collection($pages),
        ]);
    }

    public function adminShow(string $id): JsonResponse
    {
        $page = SeoPage::query()->find($id);

        return $page === null
            ? response()->json(['success' => false, 'message' => 'SEO page not found'], 404)
            : response()->json(['success' => true, 'data' => new SeoPageResource($page)]);
    }

    public function store(SaveSeoPageRequest $request): JsonResponse
    {
        try {
            $attributes = $this->attributes($request);

            if (SeoPage::query()->where('slug', $attributes['slug'])->exists()
                || SeoPage::query()->where('path', $attributes['path'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An SEO page already exists for this slug or path.',
                ], 409);
            }

            $page = SeoPage::query()->create($attributes);

            return response()->json([
                'success' => true,
                'message' => 'SEO page created successfully',
                'data' => new SeoPageResource($page),
            ], 201);
        } catch (Throwable $exception) {
            return $this->serverError('Error creating SEO page', $exception);
        }
    }

    public function update(SaveSeoPageRequest $request, string $id): JsonResponse
    {
        try {
            $page = SeoPage::query()->find($id);

            if ($page === null) {
                return response()->json(['success' => false, 'message' => 'SEO page not found'], 404);
            }

            $attributes = $this->attributes($request);

            if (SeoPage::query()->where('slug', $attributes['slug'])->whereKeyNot($id)->exists()
                || SeoPage::query()->where('path', $attributes['path'])->whereKeyNot($id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Another SEO page already uses this slug or path.',
                ], 409);
            }

            $page->applyUpdate($attributes);

            return response()->json([
                'success' => true,
                'message' => 'SEO page updated successfully',
                'data' => new SeoPageResource($page),
            ]);
        } catch (Throwable $exception) {
            return $this->serverError('Error updating SEO page', $exception);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        $page = SeoPage::query()->find($id);

        if ($page === null) {
            return response()->json(['success' => false, 'message' => 'SEO page not found'], 404);
        }

        $page->delete();

        return response()->json(['success' => true, 'message' => 'SEO page deleted successfully']);
    }

    private function attributes(SaveSeoPageRequest $request): array
    {
        return [
            'slug' => trim((string) $request->input('slug')),
            'path' => trim((string) $request->input('path')),
            'canonical_url' => trim((string) $request->input('canonicalUrl')),
            'title' => trim((string) $request->input('title')),
            'description' => trim((string) $request->input('description')),
            'keywords' => $request->input('keywords'),
            'h1' => trim((string) $request->input('h1')),
            'ai_overview' => (string) $request->input('aiOverview', ''),
            'sections' => $request->input('sections', []),
            'faqs' => $request->input('faqs', []),
            'json_ld' => $request->input('jsonLd', []),
            'og_title' => $request->input('ogTitle'),
            'og_description' => $request->input('ogDescription'),
            'og_image' => $request->input('ogImage'),
            'robots' => $request->input('robots', 'index, follow'),
            'status' => $request->input('status', 'active'),
        ];
    }

    private function resourcePage(SeoPage $page): array
    {
        $resource = (new SeoPageResource($page))->resolve();

        return [
            'slug' => $resource['slug'],
            'path' => $resource['path'],
            'url' => $resource['canonicalUrl'],
            'title' => $resource['title'],
            'description' => $resource['description'],
            'keywords' => $resource['keywords'],
            'h1' => $resource['h1'],
            'aiOverview' => $resource['aiOverview'],
            'sections' => $resource['sections'],
            'faqs' => $resource['faqs'],
            'jsonLd' => $resource['jsonLd'],
            'ogTitle' => $resource['ogTitle'],
            'ogDescription' => $resource['ogDescription'],
            'ogImage' => $resource['ogImage'],
            'robots' => $resource['robots'],
        ];
    }
}
