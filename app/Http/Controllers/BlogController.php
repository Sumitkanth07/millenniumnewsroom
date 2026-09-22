<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;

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
        return redirect()->to($blog->load('category')->publicUrl(), 301);
    }

    public function show(Category $category, Blog $blog)
    {
        abort_unless($blog->is_published, 404);
        if ($blog->published_at && $blog->published_at->isFuture()) {
            abort(404);
        }

        // If category slug in URL doesn't match blog's actual category, redirect 301 to official canonical URL
        if ($blog->category && (int) $blog->category_id !== (int) $category->id) {
            return redirect()->to($blog->publicUrl(), 301);
        }

        $blog->load(['category', 'author', 'tags', 'seoSetting']);
        $canonicalUrl = $blog->canonical_url ?: $this->absoluteUrl(route('blog.category.show', [
            'category' => $blog->category?->slug ?: 'news',
            'blog' => $blog->slug,
        ], false));

        $description = $blog->meta_description ?: ($blog->excerpt ?: (string) str($blog->content)->stripTags()->limit(160));
        $rawImage = $blog->featured_image ?: $blog->image;
        if (!$rawImage && !empty($blog->gallery_images) && is_array($blog->gallery_images) && count($blog->gallery_images) > 0) {
            $rawImage = $blog->gallery_images[0];
        }
        if (!$rawImage && !empty($blog->content)) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $blog->content, $imgMatch)) {
                $rawImage = $imgMatch[1];
            }
        }
        $image = $this->absoluteAsset($rawImage);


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

            'canonicalUrl' => $blog->canonical_url
                ?: $canonicalUrl,

            'ogType' => 'article',

            'ogImage' => $image,

            'twitterImage' => $image,


            'articlePublishedTime' => optional($blog->published_at)->toAtomString(),

            'articleModifiedTime' => optional($blog->updated_at)->toAtomString(),

            'articleAuthor' => $blog->author?->name ?? 'MILLENNIUM NEWSROOM Desk',

            'articleSchema' => $this->articleSchema($blog, $canonicalUrl, $description, $image),

        ]);
    }

    private function absoluteAsset(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        }

        return url(asset($cleanPath));
    }

    private function absoluteUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    private function articleSchema(Blog $blog, string $canonicalUrl, string $description, ?string $image): array
    {
        $authorName = $blog->author?->name ?? 'MILLENNIUM NEWSROOM Desk';
        $siteUrl = rtrim((string) config('app.url'), '/');
        $siteName = config('app.name', 'MILLENNIUM NEWSROOM');

        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter([
                [
                    '@type' => 'WebPage',
                    '@id' => $canonicalUrl,
                    'url' => $canonicalUrl,
                    'name' => $blog->title,
                    'description' => $description,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'primaryImageOfPage' => $image ? ['@id' => $canonicalUrl.'#primaryimage'] : null,
                ],
                $image ? [
                    '@type' => 'ImageObject',
                    '@id' => $canonicalUrl.'#primaryimage',
                    'inLanguage' => 'en-US',
                    'url' => $image,
                ] : null,
                [
                    '@type' => ['NewsArticle', 'Article'],
                    '@id' => $canonicalUrl.'#article',
                    'isPartOf' => ['@id' => $canonicalUrl],
                    'mainEntityOfPage' => ['@id' => $canonicalUrl],
                    'headline' => $blog->title,
                    'description' => $description,
                    'image' => $image ? ['@id' => $canonicalUrl.'#primaryimage'] : [],
                    'datePublished' => optional($blog->published_at)->toAtomString(),
                    'dateModified' => optional($blog->updated_at)->toAtomString(),
                    'articleSection' => $blog->category?->name,
                    'keywords' => $blog->tags->pluck('name')->implode(', '),
                    'wordCount' => str_word_count(strip_tags($blog->content)),
                    'author' => ['@id' => $canonicalUrl.'#author'],
                    'publisher' => ['@id' => $siteUrl.'#organization'],
                    'isAccessibleForFree' => true,
                ],
                [
                    '@type' => 'Person',
                    '@id' => $canonicalUrl.'#author',
                    'name' => $authorName,
                    'description' => $blog->author?->bio,
                    'image' => $this->absoluteAsset($blog->author?->image),
                    'url' => $blog->author ? $this->absoluteUrl('/author/'.$blog->author->slug) : null,
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $canonicalUrl.'#breadcrumb',
                    'itemListElement' => array_values(array_filter([
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Home',
                            'item' => $siteUrl,
                        ],
                        $blog->category ? [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => $blog->category->name,
                            'item' => $this->absoluteUrl('/category/'.$blog->category->slug),
                        ] : null,
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $blog->title,
                            'item' => $canonicalUrl,
                        ],
                    ])),
                ],
            ])),
        ];
    }
}
