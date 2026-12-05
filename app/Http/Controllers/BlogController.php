<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Services\SeoMetadataService;

class BlogController extends Controller
{
    public function index()
    {
        return view('blog.index', [
            'blogs' => Blog::with(['category', 'author'])
                ->published()
                ->latest('published_at')
                ->paginate(9),
            'metaTitle' => 'Latest News | MILLENNIUM NEWSROOM',
            'metaDescription' => 'Latest news, analysis and opinion from MILLENNIUM NEWSROOM.',
        ]);
    }

    public function redirectLegacy(Blog $blog)
    {
        abort_unless($blog->isPubliclyVisible(), 404);

        return redirect()->to($blog->load('category')->publicUrl(), 301);
    }

    public function show(Category $category, Blog $blog, SeoMetadataService $seoService)
    {
        abort_unless($blog->isPubliclyVisible(), 404);

        // If category slug in URL doesn't match blog's actual category, redirect 301 to official canonical URL
        if ($blog->category && (int) $blog->category_id !== (int) $category->id) {
            return redirect()->to($blog->publicUrl(), 301);
        }

        $blog->load(['category.parent', 'author', 'tags', 'seoSetting']);

        $canonicalUrl = $blog->canonical_url
            ? ($seoService->normalizeCanonicalOverride($blog->canonical_url) ?? $seoService->absoluteUrl('/'.($blog->category?->slug ?: 'news').'/'.$blog->slug))
            : $seoService->absoluteUrl('/'.($blog->category?->slug ?: 'news').'/'.$blog->slug);

        $description = $blog->meta_description ?: ($blog->excerpt ?: (string) str($blog->content)->stripTags()->limit(160));
        $rawImage = $blog->getDisplayImageUrl();
        if (! $rawImage && ! empty($blog->gallery_images) && is_array($blog->gallery_images) && count($blog->gallery_images) > 0) {
            $rawImage = $blog->gallery_images[0];
        }
        if (! $rawImage && ! empty($blog->content)) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $blog->content, $imgMatch)) {
                $rawImage = $imgMatch[1];
            }
        }
        $image = $rawImage ? $seoService->absoluteAsset($rawImage) : null;

        $relatedPosts = Blog::fetchWithFallback(4, [$blog->id], $blog->category_id);

        return view('blog.show', [
            'blog' => $blog,
            'relatedPosts' => $relatedPosts,
            'trendingPosts' => Blog::with('category')
                ->published()
                ->orderByDesc('views_count')
                ->take(5)
                ->get(),
            'metaTitle' => $blog->meta_title
                ?: $blog->title.' | MILLENNIUM NEWSROOM',
            'metaDescription' => $blog->meta_description
                ?: $description,
            'robotsMeta' => $blog->robots_meta
                ?: 'index,follow,max-image-preview:large',
            'canonicalUrl' => $canonicalUrl,
            'ogType' => 'article',
            'ogImage' => $image,
            'twitterImage' => $image,
            'articlePublishedTime' => optional($blog->published_at)->toAtomString(),
            'articleModifiedTime' => optional($blog->updated_at)->toAtomString(),
            'articleAuthor' => $blog->author?->name ?? 'MILLENNIUM NEWSROOM Desk',
        ]);
    }
}
