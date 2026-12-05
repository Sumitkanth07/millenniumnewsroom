<?php

namespace App\Services;

use App\Models\Author;
use App\Models\Blog;
use App\Models\Category;
use App\Models\FooterSetting;
use App\Models\Page;
use App\Models\SeoSetting;
use Illuminate\Http\Request;

class SeoMetadataService
{
    private const TRACKING_PARAMS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'utm_id',
        'fbclid',
        'gclid',
        'dclid',
        'msclkid',
        'mc_cid',
        'mc_eid',
        'ref',
        'ref_src',
        'source',
        'amp',
    ];

    public function baseUrl(): string
    {
        $configured = trim((string) config('app.url'));
        if ($configured === '') {
            $configured = 'https://millenniumnewsroom.com';
        }

        $parsed = parse_url($configured);
        $host = strtolower((string) ($parsed['host'] ?? 'millenniumnewsroom.com'));
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $scheme = $this->isLocalHost($host) ? ($parsed['scheme'] ?? 'http') : 'https';

        return rtrim($scheme . '://' . $host . $port . ($parsed['path'] ?? ''), '/');
    }

    public function absoluteUrl(string $path = '/', array $query = []): string
    {
        $base = $this->baseUrl();
        $trimmedPath = trim($path);

        if ($trimmedPath === '' || $trimmedPath === '/') {
            $url = $base . '/';
        } elseif (str_starts_with($trimmedPath, 'http://') || str_starts_with($trimmedPath, 'https://')) {
            $url = $this->normalizeExternalOrOverrideUrl($trimmedPath) ?? ($base . '/');
        } else {
            $cleanPath = '/' . ltrim($trimmedPath, '/');
            $cleanPath = rtrim($cleanPath, '/');
            $url = $cleanPath === '' ? ($base . '/') : ($base . $cleanPath);
        }

        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        return $url;
    }

    public function absoluteAsset(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $this->normalizeAssetHost($trimmed);
        }

        $clean = ltrim($trimmed, '/');
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }

        return $this->baseUrl() . '/' . ltrim($clean, '/');
    }

    public function canonicalUrl(
        Request $request,
        ?SeoSetting $seo = null,
        ?Blog $blog = null,
        ?string $explicitCanonical = null
    ): string {
        $routeName = $request->route()?->getName();

        // Search pages always canonicalize to clean /search and strip query params
        if ($routeName === 'search') {
            return $this->absoluteUrl('/search');
        }

        // Individual articles must NEVER inherit homepage/category canonical overrides
        if ($blog instanceof Blog) {
            $override = $this->normalizeExternalOrOverrideUrl($blog->canonical_url)
                ?? $this->normalizeExternalOrOverrideUrl($seo?->canonical_url);

            if ($override !== null) {
                return $override;
            }

            return $this->absoluteUrl('/' . ($blog->category?->slug ?: 'news') . '/' . $blog->slug);
        }

        $override = $this->normalizeExternalOrOverrideUrl($explicitCanonical)
            ?? $this->normalizeExternalOrOverrideUrl($seo?->canonical_url);

        if ($override !== null && $routeName !== 'blog.category.show') {
            $page = $this->positivePageNumber($request);
            if ($page !== null && ! str_contains($override, '?')) {
                return $override . '?page=' . $page;
            }

            return $override;
        }

        $path = '/' . ltrim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        $query = [];
        $page = $this->positivePageNumber($request);
        if ($page !== null && in_array($routeName, ['category.show', 'blog.index', 'author.show'], true)) {
            $query['page'] = $page;
        }

        return $this->absoluteUrl($path, $query);
    }

    public function robotsMeta(
        Request $request,
        ?SeoSetting $seo = null,
        ?Blog $blog = null,
        ?string $explicitRobots = null
    ): string {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if (
            $routeName === 'login'
            || str_starts_with($routeName, 'admin.')
            || $request->is('admin', 'admin/*', 'login')
        ) {
            return 'noindex,nofollow';
        }

        if ($routeName === 'search') {
            $hasQuery = trim((string) $request->query('q')) !== ''
                || trim((string) $request->query('category')) !== ''
                || trim((string) $request->query('sort')) !== '';

            if ($hasQuery) {
                return 'noindex,follow';
            }
        }

        if ($blog instanceof Blog) {
            if (! $blog->isPubliclyVisible()) {
                return 'noindex,nofollow';
            }

            $robots = trim((string) ($blog->robots_meta ?: ($seo?->robots_meta ?: ($explicitRobots ?: 'index,follow,max-image-preview:large'))));

            return $robots === 'index,follow' ? 'index,follow,max-image-preview:large' : $robots;
        }

        $robots = trim((string) ($explicitRobots ?: ($seo?->robots_meta ?: 'index,follow,max-image-preview:large')));
        if ($robots === '' || $robots === 'index,follow') {
            return 'index,follow,max-image-preview:large';
        }

        return $robots;
    }

    public function buildSchemaGraph(array $context): array
    {
        $baseUrl = $this->baseUrl();
        $siteName = (string) ($context['siteName'] ?? 'MILLENNIUM NEWSROOM');
        $tagline = (string) ($context['tagline'] ?? 'Business, markets and technology journalism');
        $canonicalUrl = (string) ($context['canonicalUrl'] ?? ($baseUrl . '/'));
        $metaTitle = (string) ($context['metaTitle'] ?? $siteName);
        $metaDescription = (string) ($context['metaDescription'] ?? $tagline);
        $logo = $context['logo'] ?? null;
        $footerSetting = $context['footerSetting'] ?? null;
        $seo = $context['seo'] ?? null;
        $viewVariables = $context['viewVariables'] ?? [];
        $routeName = (string) ($context['routeName'] ?? '');

        $logoUrl = $this->resolveExistingLogoUrl($logo, $baseUrl);

        $sameAs = [];
        $contactEmail = null;
        if ($footerSetting instanceof FooterSetting) {
            foreach (['facebook_url', 'twitter_url', 'instagram_url', 'linkedin_url', 'youtube_url'] as $field) {
                $val = trim((string) ($footerSetting->{$field} ?? ''));
                if ($val !== '' && $val !== '#' && (str_starts_with($val, 'https://') || str_starts_with($val, 'http://'))) {
                    $sameAs[] = $val;
                }
            }
            $email = trim((string) ($footerSetting->email ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $contactEmail = $email;
            }
        }

        $organization = array_filter([
            '@type' => ['Organization', 'NewsMediaOrganization'],
            '@id' => $baseUrl . '/#organization',
            'name' => $siteName,
            'url' => $baseUrl . '/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
            ],
            'description' => $tagline,
            'email' => $contactEmail,
            'sameAs' => $sameAs !== [] ? array_values(array_unique($sameAs)) : null,
            'publishingPrinciples' => $baseUrl . '/page/editorial-policy',
            'correctionsPolicy' => $baseUrl . '/page/corrections-policy',
            'ethicsPolicy' => $baseUrl . '/page/editorial-policy',
            'diversityPolicy' => $baseUrl . '/page/fact-checking-policy',
        ], fn ($value) => $value !== null && $value !== []);

        $website = [
            '@type' => 'WebSite',
            '@id' => $baseUrl . '/#website',
            'url' => $baseUrl . '/',
            'name' => $siteName,
            'publisher' => ['@id' => $baseUrl . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl . '/search?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $graph = [$organization, $website];
        $handledPrimary = false;

        if (($viewVariables['blog'] ?? null) instanceof Blog) {
            $handledPrimary = true;
            $blog = $viewVariables['blog'];
            $image = $this->absoluteAsset($blog->getDisplayImageUrl()) ?: $logoUrl;
            $articleType = in_array($seo?->schema_type, ['Article', 'NewsArticle', 'BlogPosting'], true)
                ? $seo->schema_type
                : ['NewsArticle', 'Article'];

            $graph[] = array_filter([
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
                'url' => $canonicalUrl,
                'name' => $metaTitle,
                'description' => $metaDescription,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'primaryImageOfPage' => $image ? ['@id' => $canonicalUrl . '#primaryimage'] : null,
            ], fn ($v) => $v !== null);

            if ($image) {
                $graph[] = [
                    '@type' => 'ImageObject',
                    '@id' => $canonicalUrl . '#primaryimage',
                    'inLanguage' => 'en-US',
                    'url' => $image,
                ];
            }

            $authorNodeId = $blog->author
                ? ($baseUrl . '/author/' . $blog->author->slug . '#author')
                : ($baseUrl . '/#organization');

            $articleNode = array_filter([
                '@type' => $articleType,
                '@id' => $canonicalUrl . '#article',
                'isPartOf' => ['@id' => $canonicalUrl],
                'mainEntityOfPage' => ['@id' => $canonicalUrl],
                'headline' => $blog->title,
                'description' => $metaDescription,
                'image' => $image ? ['@id' => $canonicalUrl . '#primaryimage'] : null,
                'datePublished' => optional($blog->published_at ?: $blog->created_at)->toAtomString(),
                'dateModified' => optional($blog->updated_at ?: $blog->published_at)->toAtomString(),
                'articleSection' => $blog->category?->name,
                'keywords' => $blog->relationLoaded('tags') && $blog->tags->isNotEmpty()
                    ? $blog->tags->pluck('name')->implode(', ')
                    : ($blog->meta_keywords ?: null),
                'wordCount' => max(1, str_word_count(strip_tags((string) $blog->content))),
                'inLanguage' => 'en',
                'author' => ['@id' => $authorNodeId],
                'publisher' => ['@id' => $baseUrl . '/#organization'],
                'isAccessibleForFree' => true,
            ], fn ($v) => $v !== null && $v !== '');

            $graph[] = $articleNode;

            if ($blog->author) {
                $graph[] = array_filter([
                    '@type' => 'Person',
                    '@id' => $authorNodeId,
                    'name' => $blog->author->name,
                    'description' => $blog->author->bio ?: null,
                    'jobTitle' => $blog->author->designation ?: null,
                    'image' => $this->absoluteAsset($blog->author->image),
                    'url' => $this->absoluteUrl('/author/' . $blog->author->slug),
                    'worksFor' => ['@id' => $baseUrl . '/#organization'],
                ], fn ($v) => $v !== null && $v !== '');
            }

            $breadcrumbs = [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
            ];
            if ($blog->category) {
                if ($blog->category->relationLoaded('parent') ? $blog->category->parent : $blog->category->parent()->first()) {
                    $parent = $blog->category->parent;
                    $breadcrumbs[] = [
                        '@type' => 'ListItem',
                        'position' => count($breadcrumbs) + 1,
                        'name' => $parent->name,
                        'item' => $this->absoluteUrl('/category/' . $parent->slug),
                    ];
                }
                $breadcrumbs[] = [
                    '@type' => 'ListItem',
                    'position' => count($breadcrumbs) + 1,
                    'name' => $blog->category->name,
                    'item' => $this->absoluteUrl('/category/' . $blog->category->slug),
                ];
            }
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbs) + 1,
                'name' => $blog->title,
                'item' => $canonicalUrl,
            ];

            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => $breadcrumbs,
            ];
        } elseif (($viewVariables['category'] ?? null) instanceof Category) {
            $handledPrimary = true;
            $category = $viewVariables['category'];
            $postsList = $viewVariables['posts'] ?? null;

            $itemListElement = [];
            if ($postsList) {
                foreach ($postsList as $index => $post) {
                    $itemListElement[] = [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'url' => $this->absoluteUrl('/' . ($post->category?->slug ?: $category->slug) . '/' . $post->slug),
                        'name' => $post->title,
                    ];
                }
            }

            $graph[] = array_filter([
                '@type' => 'CollectionPage',
                '@id' => $canonicalUrl . '#collectionpage',
                'url' => $canonicalUrl,
                'name' => $metaTitle,
                'description' => $metaDescription,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'publisher' => ['@id' => $baseUrl . '/#organization'],
                'mainEntity' => $itemListElement !== [] ? [
                    '@type' => 'ItemList',
                    'itemListElement' => $itemListElement,
                ] : null,
            ], fn ($v) => $v !== null);

            $breadcrumbs = [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Categories', 'item' => $this->absoluteUrl('/categories')],
            ];
            if ($category->parent) {
                $breadcrumbs[] = [
                    '@type' => 'ListItem',
                    'position' => count($breadcrumbs) + 1,
                    'name' => $category->parent->name,
                    'item' => $this->absoluteUrl('/category/' . $category->parent->slug),
                ];
            }
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbs) + 1,
                'name' => $category->name,
                'item' => $canonicalUrl,
            ];

            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => $breadcrumbs,
            ];
        } elseif ($routeName === 'categories.index') {
            $handledPrimary = true;
            $graph[] = [
                '@type' => 'CollectionPage',
                '@id' => $canonicalUrl . '#collectionpage',
                'url' => $canonicalUrl,
                'name' => $metaTitle,
                'description' => $metaDescription,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'publisher' => ['@id' => $baseUrl . '/#organization'],
            ];
            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Categories', 'item' => $canonicalUrl],
                ],
            ];
        } elseif (($viewVariables['author'] ?? null) instanceof Author) {
            $handledPrimary = true;
            $author = $viewVariables['author'];
            $authorSameAs = collect($author->social_links ?? [])
                ->map(function ($social) {
                    $parts = explode('|', (string) $social, 2);

                    return trim((string) ($parts[1] ?? $parts[0] ?? ''));
                })
                ->filter(fn ($url) => $url !== '' && $url !== '#' && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')))
                ->values()
                ->all();

            $graph[] = [
                '@type' => 'ProfilePage',
                '@id' => $canonicalUrl . '#profilepage',
                'url' => $canonicalUrl,
                'name' => $metaTitle,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'mainEntity' => ['@id' => $canonicalUrl . '#author'],
            ];

            $graph[] = array_filter([
                '@type' => 'Person',
                '@id' => $canonicalUrl . '#author',
                'name' => $author->name,
                'description' => $author->bio ?: null,
                'image' => $this->absoluteAsset($author->image),
                'jobTitle' => $author->designation ?: null,
                'url' => $canonicalUrl,
                'worksFor' => ['@id' => $baseUrl . '/#organization'],
                'sameAs' => $authorSameAs !== [] ? $authorSameAs : null,
            ], fn ($v) => $v !== null && $v !== '');

            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $author->name, 'item' => $canonicalUrl],
                ],
            ];
        } elseif (($viewVariables['page'] ?? null) instanceof Page) {
            $handledPrimary = true;
            $page = $viewVariables['page'];
            $pageType = match ($page->slug) {
                'about-us' => 'AboutPage',
                'contact' => 'ContactPage',
                default => 'WebPage',
            };

            $graph[] = [
                '@type' => $pageType,
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => $metaTitle,
                'description' => $metaDescription,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'dateModified' => optional($page->updated_at)->toAtomString(),
            ];

            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => $canonicalUrl],
                ],
            ];
        } elseif ($routeName === 'home') {
            $handledPrimary = true;
            $graph[] = [
                '@type' => 'WebPage',
                '@id' => $baseUrl . '/#webpage',
                'url' => $baseUrl . '/',
                'name' => $metaTitle,
                'description' => $metaDescription,
                'isPartOf' => ['@id' => $baseUrl . '/#website'],
                'about' => ['@id' => $baseUrl . '/#organization'],
            ];
        }

        // Apply custom JSON-LD if explicitly configured without duplicating Organization/WebSite/primary page schema
        if ($seo instanceof SeoSetting && $seo->schema_type && $seo->schema_type !== 'None') {
            if ($seo->schema_type === 'Custom' || $seo->schema_type === 'Custom JSON-LD') {
                $customRaw = is_array($seo->schema_data) ? ($seo->schema_data['custom_schema'] ?? '') : (string) $seo->schema_data;
                if ($customRaw !== '') {
                    $customRaw = preg_replace('/\{\{[^}]*\}\}/', '', $customRaw);
                    $customRaw = preg_replace('/\{!![^!]*!!\}/', '', $customRaw);
                    $decoded = json_decode($customRaw, true);
                    if (is_array($decoded)) {
                        unset($decoded['@context']);
                        $graph[] = $decoded;
                    }
                }
            } elseif ($seo->schema_type === 'Organization' || $seo->schema_type === 'NewsMediaOrganization') {
                if ($seo->meta_title) {
                    $graph[0]['name'] = $seo->meta_title;
                }
                if ($seo->meta_description) {
                    $graph[0]['description'] = $seo->meta_description;
                }
            } elseif ($seo->schema_type === 'WebSite') {
                if ($seo->meta_title) {
                    $graph[1]['name'] = $seo->meta_title;
                }
            } elseif (! $handledPrimary && ! in_array($seo->schema_type, ['WebPage', 'CollectionPage', 'NewsArticle', 'Article', 'ProfilePage'], true)) {
                $graph[] = [
                    '@type' => $seo->schema_type,
                    'name' => $seo->meta_title ?? $metaTitle,
                    'description' => $seo->meta_description ?? $metaDescription,
                    'url' => $canonicalUrl,
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values($graph),
        ];
    }

    public function normalizeCanonicalOverride(?string $url): ?string
    {
        return $this->normalizeExternalOrOverrideUrl($url);
    }

    private function normalizeExternalOrOverrideUrl(?string $raw): ?string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return null;
        }

        if (! str_starts_with($trimmed, 'http://') && ! str_starts_with($trimmed, 'https://')) {
            $path = '/' . ltrim($trimmed, '/');
            $path = rtrim($path, '/');

            return $path === '' ? ($this->baseUrl() . '/') : ($this->baseUrl() . $path);
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        $host = strtolower((string) $parsed['host']);
        $base = $this->baseUrl();
        $baseHost = strtolower((string) (parse_url($base, PHP_URL_HOST) ?? 'millenniumnewsroom.com'));

        $path = (string) ($parsed['path'] ?? '/');
        if ($path !== '/') {
            $path = '/' . ltrim($path, '/');
            $path = rtrim($path, '/');
            if ($path === '') {
                $path = '/';
            }
        }

        $cleanQuery = $this->stripTrackingQuery($parsed['query'] ?? '');
        $suffix = $cleanQuery !== '' ? ('?' . $cleanQuery) : '';

        // Replace stale localhost / 127.0.0.1 / mismatched protocol against preferred app.url host
        if ($this->isLocalHost($host) && ! $this->isLocalHost($baseHost)) {
            return $base . $path . $suffix;
        }

        if ($host === $baseHost || $host === 'www.' . $baseHost || 'www.' . $host === $baseHost) {
            return $base . $path . $suffix;
        }

        $scheme = $this->isLocalHost($host) ? ($parsed['scheme'] ?? 'http') : 'https';
        $port = isset($parsed['port']) && $this->isLocalHost($host) ? (':' . $parsed['port']) : '';

        return $scheme . '://' . $host . $port . $path . $suffix;
    }

    private function normalizeAssetHost(string $url): string
    {
        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return $url;
        }

        $host = strtolower((string) $parsed['host']);
        $base = $this->baseUrl();
        $baseHost = strtolower((string) (parse_url($base, PHP_URL_HOST) ?? 'millenniumnewsroom.com'));
        $path = (string) ($parsed['path'] ?? '');

        if ($this->isLocalHost($host) && ! $this->isLocalHost($baseHost)) {
            return $base . '/' . ltrim($path, '/');
        }

        if ($host === $baseHost) {
            return $base . '/' . ltrim($path, '/');
        }

        return $url;
    }

    private function resolveExistingLogoUrl(?string $logo, string $baseUrl): string
    {
        if ($logo) {
            $clean = ltrim($logo, '/');
            if (is_file(public_path($clean))) {
                return $baseUrl . '/' . $clean;
            }
        }

        foreach (['uploads/millennium_logo.png', 'android-chrome-512x512.png', 'favicon-48x48.png', 'favicon.ico'] as $candidate) {
            if (is_file(public_path($candidate))) {
                return $baseUrl . '/' . $candidate;
            }
        }

        return $baseUrl . '/favicon.ico';
    }

    private function stripTrackingQuery(string $queryString): string
    {
        if ($queryString === '') {
            return '';
        }

        parse_str($queryString, $params);
        foreach (array_keys($params) as $key) {
            $lower = strtolower((string) $key);
            if (str_starts_with($lower, 'utm_') || in_array($lower, self::TRACKING_PARAMS, true)) {
                unset($params[$key]);
            }
        }

        return http_build_query($params);
    }

    private function positivePageNumber(Request $request): ?int
    {
        $page = $request->query('page');
        if ($page === null || ! is_numeric($page)) {
            return null;
        }

        $intPage = (int) $page;

        return $intPage > 1 ? $intPage : null;
    }

    private function isLocalHost(string $host): bool
    {
        return in_array(strtolower($host), ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }
}
