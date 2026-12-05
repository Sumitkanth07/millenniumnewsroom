<?php

namespace App\Http\Controllers;

use App\Models\AdPlacement;
use App\Models\Blog;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FrontendController extends Controller
{
    public function home()
    {
        try {
            $hasBlogs = Schema::hasTable('blogs');
        } catch (\Throwable) {
            $hasBlogs = false;
        }

        if (! $hasBlogs) {
            return view('frontend.home', [
                'leadStory' => null,
                'heroPosts' => collect(),
                'mosaicPosts' => collect(),
                'feedCards' => collect(),
                'latestFeedPosts' => collect(),
                'latestExcludeIds' => [],
                'hasMoreLatest' => false,
                'breakingPosts' => collect(),
                'topHeadlines' => collect(),
                'latestBlogs' => collect(),
                'trendingPosts' => collect(),
                'featuredPosts' => collect(),
                'editorPicks' => collect(),
                'mostRead' => collect(),
                'popularPosts' => collect(),
                'popularCategories' => collect(),
                'recommendedPosts' => collect(),
                'popularTags' => collect(),
                'categories' => collect(),
                'spotlightCategories' => collect(),
                'otherCategories' => collect(),
                'ads' => collect(),
                'homepageSections' => collect(),
                'metaTitle' => 'MILLENNIUM NEWSROOM | Professional News Portal',
                'metaDescription' => 'MILLENNIUM NEWSROOM delivers business, markets, technology, healthcare, politics, sports and public affairs journalism.',
            ]);
        }

        $payload = Cache::remember('frontend.home.payload', 90, function () {
            $published = Blog::query()->published()->with(['category', 'author']);

            $leadStory = (clone $published)->latest('published_at')->first();

            $topHeadlines = (clone $published)->latest('published_at')->take(8)->get();
            $latestBlogs = (clone $published)->latest('published_at')->take(24)->get();

            $breakingPosts = (clone $published)->where('is_breaking', true)->latest('published_at')->take(6)->get();
            if ($breakingPosts->count() < 6) {
                $used = $breakingPosts->pluck('id')->toArray();
                $breakingPosts = $breakingPosts->concat(Blog::fetchWithFallback(6 - $breakingPosts->count(), $used));
            }

            $trendingPosts = (clone $published)
                ->where(fn ($q) => $q->where('is_trending', true)->orWhere('views_count', '>', 0))
                ->orderByDesc('is_trending')
                ->orderByDesc('views_count')
                ->latest('published_at')
                ->take(6)
                ->get();
            if ($trendingPosts->count() < 6) {
                $used = $trendingPosts->pluck('id')->toArray();
                $trendingPosts = $trendingPosts->concat(Blog::fetchWithFallback(6 - $trendingPosts->count(), $used));
            }

            $featuredPosts = (clone $published)->where('is_featured', true)->latest('published_at')->take(5)->get();
            if ($featuredPosts->count() < 5) {
                $used = $featuredPosts->pluck('id')->toArray();
                $featuredPosts = $featuredPosts->concat(Blog::fetchWithFallback(5 - $featuredPosts->count(), $used));
            }

            // Hero Slider: up to 6 featured/latest stories
            $heroPosts = $featuredPosts->concat($topHeadlines)->unique('id')->sortByDesc('published_at')->values()->take(6);
            $heroIds = $heroPosts->pluck('id')->all();

            // Fresh News Feed Mosaic (5 posts): prioritize stories not already shown in Hero Slider
            $mosaicPosts = $latestBlogs->reject(fn ($p) => in_array($p->id, $heroIds, true))->values()->take(5);
            if ($mosaicPosts->count() < 5) {
                $extra = Blog::fetchWithFallback(5 - $mosaicPosts->count(), $mosaicPosts->pluck('id')->all());
                $mosaicPosts = $mosaicPosts->concat($extra)->unique('id')->values()->take(5);
            }
            $mosaicIds = $mosaicPosts->pluck('id')->all();

            // Fresh News Feed Cards (4 real posts from diverse categories -> 9 total Fresh News Feed items)
            $usedPrimaryIds = array_unique(array_merge($heroIds, $mosaicIds));
            $feedPool = $latestBlogs->reject(fn ($p) => in_array($p->id, $usedPrimaryIds, true))->values();
            if ($feedPool->count() < 4) {
                $feedPool = $latestBlogs->reject(fn ($p) => in_array($p->id, $mosaicIds, true))->values();
            }
            $feedCards = collect();
            $pickedCategories = [];
            foreach ($feedPool as $candidate) {
                $catId = $candidate->category_id ?? 0;
                if (! in_array($catId, $pickedCategories, true)) {
                    $feedCards->push($candidate);
                    $pickedCategories[] = $catId;
                }
                if ($feedCards->count() >= 4) {
                    break;
                }
            }
            if ($feedCards->count() < 4) {
                $alreadyFeedIds = $feedCards->pluck('id')->all();
                foreach ($feedPool as $candidate) {
                    if (! in_array($candidate->id, $alreadyFeedIds, true)) {
                        $feedCards->push($candidate);
                        $alreadyFeedIds[] = $candidate->id;
                    }
                    if ($feedCards->count() >= 4) {
                        break;
                    }
                }
            }
            $feedCardIds = $feedCards->pluck('id')->all();

            // Dedicated Latest News Feed (initial 8 published chronological articles, supports Load More without repeating)
            $latestFeedPosts = $latestBlogs->take(8)->values();
            $latestExcludeIds = $latestFeedPosts->pluck('id')->all();
            $hasMoreLatest = (clone $published)->whereNotIn('id', $latestExcludeIds)->exists();

            // Editor's Picks (4 featured/high-value stories distinct from mosaic where possible)
            $editorPicks = (clone $published)
                ->where('is_featured', true)
                ->whereNotIn('id', $mosaicIds)
                ->orderByDesc('views_count')
                ->latest('published_at')
                ->take(4)
                ->get();
            if ($editorPicks->count() < 4) {
                $exclude = array_unique(array_merge($mosaicIds, $editorPicks->pluck('id')->all()));
                $editorPicks = $editorPicks->concat(Blog::fetchWithFallback(4 - $editorPicks->count(), $exclude));
            }
            if ($editorPicks->count() < 4) {
                $editorPicks = $editorPicks->concat(Blog::fetchWithFallback(4 - $editorPicks->count(), $editorPicks->pluck('id')->all()));
            }

            $mostRead = (clone $published)->orderByDesc('views_count')->latest('published_at')->take(6)->get();
            if ($mostRead->count() < 6) {
                $used = $mostRead->pluck('id')->toArray();
                $mostRead = $mostRead->concat(Blog::fetchWithFallback(6 - $mostRead->count(), $used));
            }

            // Popular This Week: 3 stories distinct from the top mosaic/feed where possible
            $popularExclude = array_unique(array_merge($mosaicIds, $feedCardIds));
            $popularPosts = (clone $published)
                ->whereNotIn('id', $popularExclude)
                ->orderByDesc('views_count')
                ->latest('published_at')
                ->take(3)
                ->get();
            if ($popularPosts->count() < 3) {
                $popularPosts = $popularPosts->concat($mostRead->reject(fn ($p) => $popularPosts->contains('id', $p->id)))->take(3);
            }

            $recommendedPosts = (clone $published)->latest('published_at')->take(4)->get();
            if ($recommendedPosts->count() < 4) {
                $used = $recommendedPosts->pluck('id')->toArray();
                $recommendedPosts = $recommendedPosts->concat(Blog::fetchWithFallback(4 - $recommendedPosts->count(), $used));
            }

            // Latest by Category: strictly each active category/subcategory's own real published posts (never cross-contaminated!)
            $activeCategories = Category::with(['parent'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('order')
                ->orderBy('name')
                ->get();

            $categoryPostsByCategoryId = Blog::published()
                ->with(['category', 'author'])
                ->latest('published_at')
                ->take(400)
                ->get([
                    'id',
                    'category_id',
                    'author_id',
                    'title',
                    'slug',
                    'excerpt',
                    'image',
                    'featured_image',
                    'featured_image_alt',
                    'reading_time',
                    'published_at',
                ])
                ->groupBy('category_id');

            $categories = $activeCategories->map(function (Category $category) use ($categoryPostsByCategoryId) {
                $directPosts = $categoryPostsByCategoryId->get($category->id, collect());
                $category->setRelation('blogs', $directPosts->take(5)->values());
                $category->blogs_count = $directPosts->count();

                return $category;
            })->filter(fn (Category $category) => $category->blogs->isNotEmpty())
              ->sortByDesc(fn (Category $category) => $category->blogs->max('published_at')?->timestamp ?? 0)
              ->values();

            // Flagship major spotlights (up to 4 populated key editorial categories) + remaining dynamic category showcase
            $flagshipSlugs = ['business', 'technology', 'india', 'world'];
            $spotlightCategories = collect();
            foreach ($flagshipSlugs as $slug) {
                $match = $categories->firstWhere('slug', $slug);
                if ($match) {
                    $spotlightCategories->push($match);
                }
            }
            if ($spotlightCategories->count() < 4) {
                foreach ($categories as $candidate) {
                    if (! $spotlightCategories->contains('id', $candidate->id) && $candidate->blogs->count() >= 3) {
                        $spotlightCategories->push($candidate);
                    }
                    if ($spotlightCategories->count() >= 4) {
                        break;
                    }
                }
            }
            $spotlightIds = $spotlightCategories->pluck('id')->all();
            $otherCategories = $categories->reject(fn (Category $cat) => in_array($cat->id, $spotlightIds, true))->values();

            $popularCategories = $categories->sortByDesc('blogs_count')->values();

            return [
                'leadStory' => $leadStory,
                'heroPosts' => $heroPosts,
                'mosaicPosts' => $mosaicPosts,
                'feedCards' => $feedCards,
                'latestFeedPosts' => $latestFeedPosts,
                'latestExcludeIds' => $latestExcludeIds,
                'hasMoreLatest' => $hasMoreLatest,
                'breakingPosts' => $breakingPosts,
                'topHeadlines' => $topHeadlines,
                'latestBlogs' => $latestBlogs,
                'trendingPosts' => $trendingPosts,
                'featuredPosts' => $featuredPosts,
                'editorPicks' => $editorPicks,
                'mostRead' => $mostRead,
                'popularPosts' => $popularPosts,
                'recommendedPosts' => $recommendedPosts,
                'popularTags' => Tag::withCount('blogs')->orderByDesc('blogs_count')->take(12)->get(),
                'popularCategories' => $popularCategories,
                'categories' => $categories,
                'spotlightCategories' => $spotlightCategories,
                'otherCategories' => $otherCategories,
                'ads' => AdPlacement::where('is_active', true)->get()->keyBy('key'),
                'metaTitle' => str_ireplace('MILLENNIUM NEWSROOM', 'MILLENNIUM NEWSROOM', Setting::getValue('site_title', 'MILLENNIUM NEWSROOM | Professional News Portal')),
                'metaDescription' => str_ireplace('MILLENNIUM NEWSROOM', 'MILLENNIUM NEWSROOM', Setting::getValue('meta_description', 'MILLENNIUM NEWSROOM delivers fast, independent coverage of business, markets, technology, healthcare, politics, sports and opinion.')),
            ];
        });

        $leadImage = $payload['leadStory']?->getDisplayImageUrl();
        $payload['ogImage'] = $leadImage ? $this->absoluteUrl($leadImage) : null;
        $payload['homepageSections'] = Schema::hasTable('homepage_sections')
            ? HomepageSection::orderBy('sort_order')->get()->keyBy('key')
            : collect();

        if (($payload['homepageSections']['breaking_news']->is_active ?? true) === false) {
            $payload['breakingPosts'] = collect();
        }

        return view('frontend.home', $payload);
    }

    public function latestFeedMore(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 8;

        $excludeIds = collect(explode(',', (string) $request->query('exclude', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $query = Blog::with(['category', 'author'])
            ->published()
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->latest('published_at');

        // Because excluded IDs remove previously shown articles across loads, fetch from offset 0
        $rows = $query->take($perPage + 1)->get([
            'id',
            'category_id',
            'author_id',
            'title',
            'slug',
            'excerpt',
            'content',
            'image',
            'featured_image',
            'featured_image_alt',
            'reading_time',
            'published_at',
        ]);

        $hasMore = $rows->count() > $perPage;
        $items = $rows->take($perPage)->map(function (Blog $post) {
            return [
                'id' => $post->id,
                'title' => $post->title,
                'url' => $post->publicUrl(),
                'excerpt' => (string) \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 115),
                'thumbnail' => $post->getThumbnailUrl(),
                'alt' => $post->featured_image_alt ?: $post->title,
                'categoryName' => $post->category?->name ?? 'News',
                'categoryUrl' => $post->category ? route('category.show', $post->category->slug) : route('blog.index'),
                'date' => optional($post->published_at)->format('M d, Y') ?? '',
                'readingTime' => (int) ($post->reading_time ?: 3),
                'initials' => strtoupper(substr($post->category?->name ?? 'MN', 0, 2)),
            ];
        })->values()->all();

        return response()->json([
            'items' => $items,
            'hasMore' => $hasMore,
            'nextPage' => $page + 1,
        ]);
    }

    public function search(Request $request)
    {
        $query = trim((string) $request->query('q'));
        $category = $request->query('category');
        $sort = $request->query('sort', 'latest');

        $posts = Blog::with(['category', 'author'])->published()
            ->when($query, fn ($builder) => $builder->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$query}%")
                ->orWhere('excerpt', 'like', "%{$query}%")
                ->orWhere('content', 'like', "%{$query}%")))
            ->when($category, fn ($builder) => $builder->whereHas('category', fn ($inner) => $inner->where('slug', $category)))
            ->when($sort === 'popular', fn ($builder) => $builder->orderByDesc('views_count'), fn ($builder) => $builder->latest('published_at'))
            ->paginate(10)
            ->withQueryString();

        $fallbackPosts = $posts->isEmpty() ? Blog::fetchWithFallback(6) : collect();

        return view('frontend.search', [
            'posts' => $posts,
            'fallbackPosts' => $fallbackPosts,
            'query' => $query,
            'selectedCategory' => $category,
            'sort' => $sort,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'metaTitle' => 'Search News | MILLENNIUM NEWSROOM',
            'metaDescription' => 'Search latest news, markets, companies, politics, technology and opinion stories on MILLENNIUM NEWSROOM.',
        ]);
    }

    public function category(Category $category)
    {
        abort_unless((bool) $category->is_active, 404);

        $category->load([
            'seoSetting',
            'parent',
            'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name'),
        ]);

        $subcategories = $category->children;
        $categoryIds = collect([$category->id])->merge($subcategories->pluck('id'))->unique()->values()->all();

        $posts = Blog::with(['category', 'author'])
            ->published()
            ->whereIn('category_id', $categoryIds)
            ->latest('published_at')
            ->paginate(12);

        $fallbackData = [];
        if ($posts->isEmpty()) {
            $used = [];
            $latestNews = Blog::fetchWithFallback(4, $used);
            $used = array_merge($used, $latestNews->pluck('id')->all());

            $trendingStories = Blog::fetchWithFallback(4, $used);
            $used = array_merge($used, $trendingStories->pluck('id')->all());

            $editorPicks = Blog::fetchWithFallback(4, $used);
            $used = array_merge($used, $editorPicks->pluck('id')->all());

            $recentArticles = Blog::fetchWithFallback(4, $used);

            $fallbackData = [
                'latestNews' => $latestNews,
                'trendingStories' => $trendingStories,
                'editorPicks' => $editorPicks,
                'recentArticles' => $recentArticles,
            ];
        }

        return view('frontend.category', [
            'category' => $category,
            'subcategories' => $subcategories,
            'featured' => $posts->first(),
            'posts' => $posts,
            'fallbackData' => $fallbackData,
            'trendingPosts' => Blog::with('category')->published()->orderByDesc('views_count')->take(5)->get(),
            'metaTitle' => str_ireplace('MILLENNIUM NEWSROOM', 'MILLENNIUM NEWSROOM', $category->meta_title ?: $category->name.' News | MILLENNIUM NEWSROOM'),
            'metaDescription' => str_ireplace('MILLENNIUM NEWSROOM', 'MILLENNIUM NEWSROOM', $category->meta_description ?: 'Latest '.$category->name.' stories and analysis from MILLENNIUM NEWSROOM.'),
        ]);
    }

    public function allCategories()
    {
        $categories = Category::with(['parent', 'children' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['blogs' => fn ($q) => $q->published()])
            ->where('is_active', true)
            ->orderByDesc('blogs_count')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('frontend.categories', [
            'categories' => $categories,
            'recentNews' => Blog::fetchWithFallback(6),
            'metaTitle' => 'All Categories | MILLENNIUM NEWSROOM',
            'metaDescription' => 'Explore all news categories, topics, markets, policy, business, technology and opinion sections on MILLENNIUM NEWSROOM.',
        ]);
    }

    public function htmlSitemap()
    {
        return view('frontend.html-sitemap', [
            'categories' => Category::withCount('blogs')->where('is_active', true)->orderBy('name')->get(),
            'pages' => Page::where('is_published', true)->orderBy('title')->get(),
            'latestPosts' => Blog::with('category')->published()->latest('published_at')->take(20)->get(),
            'popularPosts' => Blog::with('category')->published()->orderByDesc('views_count')->take(10)->get(),
            'archives' => Blog::published()
                ->selectRaw("DATE_FORMAT(published_at, '%Y-%m') as month")
                ->groupBy('month')
                ->orderByDesc('month')
                ->take(12)
                ->pluck('month'),
            'metaTitle' => 'Sitemap | MILLENNIUM NEWSROOM',
            'metaDescription' => 'Browse categories, pages, posts and archives on MILLENNIUM NEWSROOM.',
        ]);
    }

    public function page(Page $page)
    {
        abort_unless($page->is_published, 404);
        $page->load('seoSetting');

        return view('frontend.page', [
            'page' => $page,
            'metaTitle' => str_ireplace('MILLENNIUM NEWSROOM', 'MILLENNIUM NEWSROOM', $page->meta_title ?: $page->title.' | MILLENNIUM NEWSROOM'),
            'metaDescription' => $page->meta_description,
        ]);
    }

    public function author(\App\Models\Author $author)
    {
        abort_unless($author->is_active, 404);
        $author->load('seoSetting');

        $posts = $author->blogs()
            ->with(['category', 'author'])
            ->published()
            ->latest('published_at')
            ->paginate(12);

        $fallbackPosts = $posts->isEmpty() ? Blog::fetchWithFallback(6) : collect();

        return view('frontend.author', [
            'author' => $author,
            'posts' => $posts,
            'fallbackPosts' => $fallbackPosts,
            'metaTitle' => $author->name . ' | Author Profile | MILLENNIUM NEWSROOM',
            'metaDescription' => $author->bio ?: 'Read articles published by ' . $author->name . ' on MILLENNIUM NEWSROOM.',
        ]);
    }

    public function sitemap(): Response
    {
        $entries = $this->collectSitemapEntries();
        $xml = view('frontend.sitemap', ['entries' => $entries])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function newsSitemap(): Response
    {
        $blogs = Blog::with(['category', 'seoSetting'])
            ->published()
            ->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDays(2))
            ->latest('published_at')
            ->take(1000)
            ->get(['id', 'category_id', 'slug', 'title', 'robots_meta', 'published_at', 'updated_at'])
            ->filter(fn (Blog $blog) => $this->isIndexable($blog, $blog->seoSetting));

        $xml = view('frontend.news-sitemap', ['blogs' => $blogs])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $rules = trim((string) Setting::getValue(
            'robots_txt',
            "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /login"
        ));

        // Remove any stale/duplicate Sitemap directives saved in admin rules before appending authoritative ones
        $cleanLines = collect(preg_split('/\r\n|\r|\n/', $rules))
            ->reject(fn ($line) => preg_match('/^\s*Sitemap\s*:/i', (string) $line) === 1)
            ->implode("\n");

        $cleanLines = rtrim($cleanLines);
        $sitemaps = [
            'Sitemap: ' . $this->absoluteUrl('/sitemap.xml'),
            'Sitemap: ' . $this->absoluteUrl('/news-sitemap.xml'),
            'Sitemap: ' . $this->absoluteUrl('/sitemap.txt'),
        ];

        return response($cleanLines . "\n\n" . implode("\n", $sitemaps) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemapTxt(): Response
    {
        $urls = collect($this->collectSitemapEntries())
            ->pluck('loc')
            ->unique()
            ->values()
            ->all();

        return response(implode("\n", $urls) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function llms(): Response
    {
        $rules = Setting::getValue('llms_txt');
        if ($rules) {
            return response($rules, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $latestPosts = Blog::with('category')
            ->published()
            ->latest('published_at')
            ->take(20)
            ->get();

        $content = view('frontend.llms', compact('latestPosts'))->render();

        return response($content, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function collectSitemapEntries(): array
    {
        $seoService = app(\App\Services\SeoMetadataService::class);
        $redirectSources = Schema::hasTable('redirects')
            ? \App\Models\Redirect::where('is_active', true)->pluck('source')->map(fn ($s) => '/' . ltrim((string) $s, '/'))->all()
            : [];

        $entries = [];
        $seen = [];

        $push = function (string $path, ?string $lastmod, string $changefreq, string $priority) use (&$entries, &$seen, $redirectSources, $seoService): void {
            $normalizedPath = '/' . ltrim($path, '/');
            if ($normalizedPath !== '/' && in_array(rtrim($normalizedPath, '/'), $redirectSources, true)) {
                return;
            }
            $loc = $seoService->absoluteUrl($path);
            if (isset($seen[$loc])) {
                return;
            }
            $seen[$loc] = true;
            $entries[] = [
                'loc' => $loc,
                'lastmod' => $lastmod,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        };

        $latestPublished = Blog::published()->latest('updated_at')->first(['updated_at']);
        $push('/', optional($latestPublished?->updated_at)->toAtomString(), 'hourly', '1.0');
        $push('/categories', optional($latestPublished?->updated_at)->toAtomString(), 'daily', '0.8');
        $push('/blog', optional($latestPublished?->updated_at)->toAtomString(), 'hourly', '0.8');

        $calcSeo = Schema::hasTable('seo_settings')
            ? \App\Models\SeoSetting::where('seoable_type', 'Path:/savings-calculator')->where('seoable_id', 0)->first()
            : null;
        if ($this->isIndexable(null, $calcSeo)) {
            $push('/savings-calculator', null, 'monthly', '0.5');
        }

        $blogs = Blog::with(['category', 'seoSetting'])
            ->published()
            ->latest('updated_at')
            ->get(['id', 'category_id', 'slug', 'robots_meta', 'canonical_url', 'published_at', 'updated_at']);
        foreach ($blogs as $blog) {
            if (! $this->isIndexable($blog, $blog->seoSetting)) {
                continue;
            }
            $push(
                '/' . ($blog->category?->slug ?: 'news') . '/' . $blog->slug,
                optional($blog->updated_at ?: $blog->published_at)->toAtomString(),
                'daily',
                '0.9'
            );
        }

        if (Schema::hasTable('categories')) {
            $categories = Category::with('seoSetting')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'updated_at']);
            foreach ($categories as $category) {
                if (! $this->isIndexable(null, $category->seoSetting)) {
                    continue;
                }
                $push('/category/' . $category->slug, optional($category->updated_at)->toAtomString(), 'daily', '0.7');
            }
        }

        if (Schema::hasTable('pages')) {
            $pages = Page::with('seoSetting')
                ->where('is_published', true)
                ->orderBy('title')
                ->get(['id', 'slug', 'updated_at']);
            foreach ($pages as $page) {
                if (! $this->isIndexable(null, $page->seoSetting)) {
                    continue;
                }
                $push('/page/' . $page->slug, optional($page->updated_at)->toAtomString(), 'monthly', '0.5');
            }
        }

        if (Schema::hasTable('authors')) {
            $authors = \App\Models\Author::with('seoSetting')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'slug', 'updated_at']);
            foreach ($authors as $author) {
                if (! $this->isIndexable(null, $author->seoSetting)) {
                    continue;
                }
                $push('/author/' . $author->slug, optional($author->updated_at)->toAtomString(), 'weekly', '0.5');
            }
        }

        return $entries;
    }

    private function isIndexable(mixed $model, ?\App\Models\SeoSetting $seoSetting): bool
    {
        if ($seoSetting && $seoSetting->include_in_sitemap === false) {
            return false;
        }

        $robots = strtolower((string) ($model?->robots_meta ?: $seoSetting?->robots_meta ?: ''));

        return ! str_contains($robots, 'noindex');
    }

    private function absoluteUrl(string $path): string
    {
        return app(\App\Services\SeoMetadataService::class)->absoluteUrl($path);
    }
}
