<?php

namespace App\Providers;

use App\Models\NavigationItem;
use App\Models\FooterSetting;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production') && ! in_array(request()->getHost(), ['127.0.0.1', 'localhost'], true)) {
            URL::forceScheme('https');
        }

        View::composer('*', function ($view) {
            static $requestCache = [];
            $req = request();
            $reqKey = $req ? spl_object_id($req) : 0;

            if (!isset($requestCache[$reqKey])) {
                // Keep bounded in long-lived test/CLI processes
                if (count($requestCache) > 20) {
                    $requestCache = [];
                }

                try {
                    $tableFlags = Cache::remember('app.schema.flags', 300, fn () => [
                        'settings' => Schema::hasTable('settings'),
                        'navigation' => Schema::hasTable('navigation_items'),
                        'footer' => Schema::hasTable('footer_settings'),
                        'ads' => Schema::hasTable('ad_placements'),
                        'seo' => Schema::hasTable('seo_settings'),
                    ]);

                    $hasSettings = $tableFlags['settings'] ?? false;
                    $hasNavigation = $tableFlags['navigation'] ?? false;
                    $hasFooter = $tableFlags['footer'] ?? false;
                    $hasAds = $tableFlags['ads'] ?? false;
                    $hasSeo = $tableFlags['seo'] ?? false;
                } catch (Throwable) {
                    $hasSettings = false;
                    $hasNavigation = false;
                    $hasFooter = false;
                    $hasAds = false;
                    $hasSeo = false;
                }

                $baseShared = [
                    'siteName' => $this->brand($hasSettings ? Setting::getValue('site_name', 'MILLENNIUM NEWSROOM') : 'MILLENNIUM NEWSROOM'),
                    'siteTitle' => $this->brand($hasSettings ? Setting::getValue('site_title', 'MILLENNIUM NEWSROOM | Professional News Portal') : 'MILLENNIUM NEWSROOM | Professional News Portal'),
                    'tagline' => $hasSettings ? Setting::getValue('tagline', 'Business, markets and technology journalism') : 'Business, markets and technology journalism',
                    'primaryColor' => $hasSettings ? Setting::getValue('primary_color', '#1f1a12') : '#1f1a12',
                    'secondaryColor' => $hasSettings ? Setting::getValue('secondary_color', '#c79a2b') : '#c79a2b',
                    'logo' => $hasSettings ? Setting::getValue('logo') : null,
                    'assetVersion' => $this->assetVersion(),
                    'navigationItems' => $hasNavigation ? $this->navigationItems() : collect(),
                    'footerSetting' => $hasFooter ? Cache::remember('footer.setting.current', 120, fn () => FooterSetting::current()) : new FooterSetting([
                        'company_name' => 'MILLENNIUM NEWSROOM',
                        'email' => 'info@millenniumnewsroom.com',
                        'phone' => '+91 9876543210',
                        'address' => 'New Delhi, India',
                        'copyright_text' => '© '.date('Y').' MILLENNIUM NEWSROOM. All rights reserved.',
                    ]),
                    'ads' => $hasAds ? Cache::remember('ads.active.placements', 120, fn () => \App\Models\AdPlacement::where('is_active', true)->get()->keyBy('key')) : collect(),
                ];

                // Resolve SEO settings dynamically once per request
                $seo = null;
                try {
                    if (Schema::hasTable('seo_settings')) {
                        $route = $req ? $req->route() : null;
                        $params = $route ? $route->parameters() : [];

                        // Check if this request is for a Blog article
                        $blogModel = null;
                        foreach ($params as $param) {
                            if ($param instanceof \App\Models\Blog) {
                                $blogModel = $param;
                                break;
                            }
                        }

                        if ($blogModel) {
                            // For Blog articles, ONLY use the Blog's own seoSetting if present.
                            // Do NOT fall back to Path or Category SEO settings for individual articles.
                            $seo = $blogModel->seoSetting;
                        } else {
                            $path = '/' . trim($req->path(), '/');
                            // Check path first
                            $seo = \App\Models\SeoSetting::where('seoable_type', 'Path:' . $path)
                                ->where('seoable_id', 0)
                                ->first();

                            // If not found, check bound parameters
                            if (!$seo && $route) {
                                foreach (array_reverse($params) as $param) {
                                    if ($param instanceof \Illuminate\Database\Eloquent\Model && method_exists($param, 'seoSetting')) {
                                        if ($param->seoSetting) {
                                            $seo = $param->seoSetting;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $seo = null;
                }

                $requestCache[$reqKey] = [
                    'baseShared' => $baseShared,
                    'seo' => $seo,
                ];
            }

            $shared = $requestCache[$reqKey]['baseShared'];
            $seo = $requestCache[$reqKey]['seo'];
            $seoService = app(\App\Services\SeoMetadataService::class);
            $viewVariables = $view->getData();
            $blogModel = ($viewVariables['blog'] ?? null) instanceof \App\Models\Blog ? $viewVariables['blog'] : null;

            if ($seo) {
                if ($seo->meta_title) {
                    $shared['metaTitle'] = $seo->meta_title;
                }
                if ($seo->meta_description) {
                    $shared['metaDescription'] = $seo->meta_description;
                }
                if ($seo->og_title) {
                    $shared['ogTitle'] = $seo->og_title;
                }
                if ($seo->og_description) {
                    $shared['ogDescription'] = $seo->og_description;
                }

                $shareImage = $seo->og_image;
                if ($shareImage) {
                    $localPath = ltrim(parse_url($shareImage, PHP_URL_PATH) ?? '', '/');
                    $localPathClean = preg_replace('#^public/#i', '', $localPath);
                    $exists = is_file(public_path($localPath)) || is_file(public_path($localPathClean));

                    if ($exists || str_starts_with($shareImage, 'http://') || str_starts_with($shareImage, 'https://')) {
                        $shared['ogImage'] = $seoService->absoluteAsset($shareImage);
                    }
                }

                if (is_array($seo->schema_data)) {
                    if (! empty($seo->schema_data['twitter_title'])) {
                        $shared['twitterTitle'] = $seo->schema_data['twitter_title'];
                    }
                    if (! empty($seo->schema_data['twitter_description'])) {
                        $shared['twitterDescription'] = $seo->schema_data['twitter_description'];
                    }
                    if (! empty($seo->schema_data['twitter_image'])) {
                        $twImg = $seo->schema_data['twitter_image'];
                        $twPath = ltrim(parse_url($twImg, PHP_URL_PATH) ?? '', '/');
                        $twPathClean = preg_replace('#^public/#i', '', $twPath);
                        $twExists = is_file(public_path($twPath)) || is_file(public_path($twPathClean));

                        if ($twExists || str_starts_with($twImg, 'http://') || str_starts_with($twImg, 'https://')) {
                            $shared['twitterImage'] = $seoService->absoluteAsset($twImg);
                        }
                    }
                }

                $shared['seoSchema'] = $seo;
            }

            $fallbackTitle = '';
            $fallbackDescription = '';

            if ($blogModel) {
                $fallbackTitle = $blogModel->title;
                $fallbackDescription = $blogModel->excerpt ?: (string) str($blogModel->content)->stripTags()->limit(155);

                if (empty($shared['ogImage'])) {
                    if (! empty($viewVariables['ogImage'])) {
                        $shared['ogImage'] = $seoService->absoluteAsset($viewVariables['ogImage']);
                    } else {
                        $blogImg = $blogModel->getDisplayImageUrl();
                        if ($blogImg) {
                            $shared['ogImage'] = $seoService->absoluteAsset($blogImg);
                        }
                    }
                }

                if (empty($shared['twitterImage'])) {
                    if (! empty($viewVariables['twitterImage'])) {
                        $shared['twitterImage'] = $seoService->absoluteAsset($viewVariables['twitterImage']);
                    } elseif (! empty($shared['ogImage'])) {
                        $shared['twitterImage'] = $shared['ogImage'];
                    }
                }

                if (empty($shared['ogTitle'])) {
                    $shared['ogTitle'] = $viewVariables['ogTitle'] ?? ($blogModel->meta_title ?: $blogModel->title);
                }

                if (empty($shared['ogDescription'])) {
                    $shared['ogDescription'] = $viewVariables['ogDescription'] ?? ($blogModel->meta_description ?: $fallbackDescription);
                }
            } elseif (isset($viewVariables['page']) && $viewVariables['page'] instanceof \App\Models\Page) {
                $page = $viewVariables['page'];
                $fallbackTitle = $page->title;
                $fallbackDescription = (string) str($page->content)->stripTags()->limit(155);
            } elseif (isset($viewVariables['category']) && $viewVariables['category'] instanceof \App\Models\Category) {
                $category = $viewVariables['category'];
                $fallbackTitle = $category->name;
                $fallbackDescription = $category->description ?: $category->meta_description;
            } elseif (isset($viewVariables['author']) && $viewVariables['author'] instanceof \App\Models\Author) {
                $author = $viewVariables['author'];
                $fallbackTitle = $author->name . ' | Author Profile';
                $fallbackDescription = $author->bio;
            }

            $title = $viewVariables['metaTitle'] ?? $shared['metaTitle'] ?? null;
            if (empty($title)) {
                $title = $fallbackTitle ? ($fallbackTitle . ' | ' . $shared['siteName']) : $shared['siteTitle'];
            }
            $shared['metaTitle'] = $title;

            $desc = $viewVariables['metaDescription'] ?? $shared['metaDescription'] ?? null;
            if (empty($desc)) {
                $desc = $fallbackDescription ?: $shared['tagline'];
            }
            $shared['metaDescription'] = (string) str($desc)->stripTags()->limit(155);

            $canonical = $req
                ? $seoService->canonicalUrl($req, $seo, $blogModel, $viewVariables['canonicalUrl'] ?? null)
                : $seoService->absoluteUrl('/');
            $shared['canonicalUrl'] = $canonical;
            $shared['canonical'] = $canonical;

            $shared['robotsMeta'] = $req
                ? $seoService->robotsMeta($req, $seo, $blogModel, $viewVariables['robotsMeta'] ?? null)
                : 'index,follow,max-image-preview:large';

            if (! empty($viewVariables['ogImage']) && empty($shared['ogImage'])) {
                $shared['ogImage'] = $seoService->absoluteAsset($viewVariables['ogImage']);
            }
            if (! empty($viewVariables['twitterImage']) && empty($shared['twitterImage'])) {
                $shared['twitterImage'] = $seoService->absoluteAsset($viewVariables['twitterImage']);
            }

            if (! isset($shared['ogTitle'])) {
                $shared['ogTitle'] = $shared['metaTitle'];
            }
            if (! isset($shared['ogDescription'])) {
                $shared['ogDescription'] = $shared['metaDescription'];
            }
            if (! isset($shared['twitterTitle'])) {
                $shared['twitterTitle'] = $shared['ogTitle'] ?: $shared['metaTitle'];
            }
            if (! isset($shared['twitterDescription'])) {
                $shared['twitterDescription'] = $shared['ogDescription'] ?: $shared['metaDescription'];
            }

            $shared['seoSchemaData'] = $seoService->buildSchemaGraph([
                'siteName' => $shared['siteName'],
                'tagline' => $shared['tagline'],
                'canonicalUrl' => $canonical,
                'metaTitle' => $shared['metaTitle'],
                'metaDescription' => $shared['metaDescription'],
                'logo' => $shared['logo'],
                'footerSetting' => $shared['footerSetting'] ?? null,
                'seo' => $seo,
                'viewVariables' => $viewVariables,
                'routeName' => $req?->route()?->getName(),
            ]);

            $view->with($shared);
        });
    }

    private function assetVersion(): string
    {
        $files = ['css/app.css', 'css/news.css', 'css/footer.css', 'js/app.js'];

        $latest = collect($files)
            ->map(fn ($file) => public_path($file))
            ->filter(fn ($path) => is_file($path))
            ->map(fn ($path) => filemtime($path))
            ->max();

        return (string) ($latest ?: time());
    }

    private function brand(?string $value): string
    {
        return preg_replace('/MILLENI?UM\s*NEWSROOM/i', 'MILLENNIUM NEWSROOM', (string) $value);
    }

    private function navigationItems()
    {
        $categoryUrls = [
            'News' => '/category/news',
            'CXO View' => '/category/cxo-view',
            'Technology' => '/category/technology',
            'Companies' => '/category/companies',
            'Politics' => '/category/politics',
            'Opinion' => '/category/opinion',
            'Sports' => '/category/sports',
            'Lifestyle' => '/category/lifestyle',
        ];

        return Cache::remember('navigation.items', 3600, function () use ($categoryUrls) {
            return NavigationItem::where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(function ($item) use ($categoryUrls) {
                    if (isset($categoryUrls[$item->label])) {
                        $item->url = $categoryUrls[$item->label];
                    }

                    return $item;
                });
        });
    }
}
