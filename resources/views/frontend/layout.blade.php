<!doctype html>
<html lang="en">

<head>
    <!-- Google Consent Mode (v2) Default Settings -->
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        
        try {
            const savedConsent = JSON.parse(localStorage.getItem('millennium_cookie_consent'));
            if (savedConsent) {
                gtag('consent', 'default', {
                    'ad_storage': savedConsent.marketing ? 'granted' : 'denied',
                    'ad_user_data': savedConsent.marketing ? 'granted' : 'denied',
                    'ad_personalization': savedConsent.marketing ? 'granted' : 'denied',
                    'analytics_storage': savedConsent.analytics ? 'granted' : 'denied'
                });
            } else {
                gtag('consent', 'default', {
                    'ad_storage': 'denied',
                    'ad_user_data': 'denied',
                    'ad_personalization': 'denied',
                    'analytics_storage': 'denied'
                });
            }
        } catch(e) {
            gtag('consent', 'default', {
                'ad_storage': 'denied',
                'ad_user_data': 'denied',
                'ad_personalization': 'denied',
                'analytics_storage': 'denied'
            });
        }
    </script>

    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-NTXXK63L');</script>
    <!-- End Google Tag Manager -->

    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S4DEZ1T335"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'G-S4DEZ1T335');
    </script>

    @php
        $appUrl = rtrim(config('app.url'), '/');
        $rawShareImage = $ogImage ?? ($logo ? asset($logo) : null);
        if ($rawShareImage) {
            if (str_starts_with($rawShareImage, 'http://') || str_starts_with($rawShareImage, 'https://')) {
                $shareImage = $rawShareImage;
            } else {
                $cleanShare = ltrim($rawShareImage, '/');
                if (str_starts_with($cleanShare, 'public/')) {
                    $cleanShare = substr($cleanShare, 7);
                }
                $shareImage = url(asset($cleanShare));
            }
        } else {
            $shareImage = null;
        }

        if ($shareImage && (app()->environment('production') || str_starts_with((string) config('app.url'), 'https://'))) {
            $shareImage = preg_replace('#^http://#i', 'https://', $shareImage);
        }
        $shareImageSecure = $shareImage;
        
        $shareImageMime = 'image/jpeg';
        if ($shareImage) {
            $parsedPath = parse_url($shareImage, PHP_URL_PATH) ?? '';
            $ext = strtolower(pathinfo($parsedPath, PATHINFO_EXTENSION));
            if ($ext === 'webp') {
                $shareImageMime = 'image/webp';
            } elseif ($ext === 'png') {
                $shareImageMime = 'image/png';
            } elseif ($ext === 'gif') {
                $shareImageMime = 'image/gif';
            } elseif ($ext === 'svg') {
                $shareImageMime = 'image/svg+xml';
            }
        }

        $canonical = $canonicalUrl ?? $appUrl.'/'.ltrim(request()->path(), '/');
        
        $logoExt = $logo ? pathinfo($logo, PATHINFO_EXTENSION) : null;
        $logoMime = 'image/png';
        if ($logoExt === 'jpg' || $logoExt === 'jpeg') {
            $logoMime = 'image/jpeg';
        } elseif ($logoExt === 'webp') {
            $logoMime = 'image/webp';
        } elseif ($logoExt === 'svg') {
            $logoMime = 'image/svg+xml';
        } elseif ($logoExt === 'ico') {
            $logoMime = 'image/x-icon';
        }

        $rawTwitter = $twitterImage ?? $shareImage;
        if ($rawTwitter) {
            if (str_starts_with($rawTwitter, 'http://') || str_starts_with($rawTwitter, 'https://')) {
                $finalTwitterImg = $rawTwitter;
            } else {
                $cleanTw = ltrim($rawTwitter, '/');
                if (str_starts_with($cleanTw, 'public/')) {
                    $cleanTw = substr($cleanTw, 7);
                }
                $finalTwitterImg = url(asset($cleanTw));
            }
            if (app()->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
                $finalTwitterImg = preg_replace('#^http://#i', 'https://', $finalTwitterImg);
            }
        } else {
            $finalTwitterImg = null;
        }
    @endphp

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <title>{{ $metaTitle ?? $siteTitle }}</title>

    <meta name="description" content="{{ $metaDescription ?? $tagline }}">

    <meta name="robots" content="{{ $robotsMeta ?? 'index,follow' }}">

    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:title" content="{{ $ogTitle ?? $metaTitle ?? $siteTitle }}">

    <meta property="og:description" content="{{ $ogDescription ?? $metaDescription ?? $tagline }}">

    <meta property="og:url" content="{{ $canonical }}">

    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="en_IN">
    @isset($articlePublishedTime)<meta property="article:published_time" content="{{ $articlePublishedTime }}">@endisset
    @isset($articleModifiedTime)<meta property="article:modified_time" content="{{ $articleModifiedTime }}">@endisset
    @isset($articleAuthor)<meta property="article:author" content="{{ $articleAuthor }}">@endisset

    <meta name="twitter:title" content="{{ $twitterTitle ?? $metaTitle ?? $siteTitle }}">

    <meta name="twitter:description" content="{{ $twitterDescription ?? $metaDescription ?? $tagline }}">

    <meta name="twitter:card" content="summary_large_image">

    @if($shareImage)
        <meta property="og:image" content="{{ $shareImage }}">
        <meta property="og:image:secure_url" content="{{ $shareImageSecure }}">
        <meta property="og:image:type" content="{{ $shareImageMime }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $metaTitle ?? $siteTitle }}">
    @endif

    @if($finalTwitterImg)
        <meta name="twitter:image" content="{{ $finalTwitterImg }}">
    @endif

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $assetVersion }}">

    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ $assetVersion }}">

    <link rel="stylesheet" href="{{ asset('css/footer.css') }}?v={{ $assetVersion }}">

    <style>
        :root{
            --primary:{{ $primaryColor }};
            --secondary:{{ $secondaryColor }};
        }
    </style>

    @if(isset($seoSchemaData))
    <script type="application/ld+json">
    {!! json_encode($seoSchemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @endif
    @stack('head')
    @if($adsenseClientId = \App\Models\Setting::getValue('adsense_client_id', 'ca-pub-4398486915982313'))
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsenseClientId }}" crossorigin="anonymous"></script>
    @endif
    {!! \App\Models\Setting::getValue('google_analytics_code', '') !!}
    {!! \App\Models\Setting::getValue('google_tag_manager_code', '') !!}
    {!! \App\Models\Setting::getValue('microsoft_clarity_code', '') !!}
    {!! \App\Models\Setting::getValue('facebook_pixel_code', '') !!}
    {!! \App\Models\Setting::getValue('custom_header_code', '') !!}
    <meta name="google-site-verification" content="VxnnInXR42Safm3W-DIKiunWz4sQr5oGcW2SNJHdrMs" />
</head>

<body class="news-body">
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NTXXK63L"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <div class="reading-progress" id="readingProgress"></div>

    <div class="utility-bar">
        <div class="utility-bar__inner">
            <div class="utility-bar__links">
                <a href="{{ route('page.show', 'about-us') }}">About Us</a>
                <a href="{{ route('page.show', 'contact') }}">Contact</a>
                <a href="{{ route('sitemap.page') }}">Sitemap</a>
            </div>
            <div class="utility-bar__actions">
                <a href="{{ route('search') }}">Search</a>
                <button class="mode-toggle" type="button" data-theme-toggle aria-pressed="false">Dark</button>
                <a href="{{ route('login') }}">Login</a>
            </div>
        </div>
    </div>

    <header class="site-header news-header">

        <a class="brand" href="{{ route('home') }}">

            @if($logo)

                <img 
                    src="{{ asset($logo) }}"
                    alt="{{ $siteName }} logo"
                    width="44"
                    height="44">

            @else

                <span class="leaf-logo" aria-hidden="true">M</span>

            @endif

            <span>{{ $siteName }}</span>

        </a>

        <button class="nav-toggle" type="button" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="siteNav">
            Menu
        </button>

        @php
            $headerCategories = collect();
            if (!app()->environment('testing')) {
                try {
                    $headerCategories = \Illuminate\Support\Facades\Cache::remember('header.nav.categories', 120, function () {
                        if (!\Illuminate\Support\Facades\Schema::hasTable('categories')) {
                            return collect();
                        }
                        return \App\Models\Category::where('is_active', true)
                            ->whereHas('blogs', fn ($q) => $q->published())
                            ->withCount(['blogs' => fn ($q) => $q->published()])
                            ->orderByDesc('blogs_count')
                            ->orderBy('sort_order')
                            ->take(6)
                            ->get();
                    });
                } catch (\Throwable) {
                    $headerCategories = collect();
                }
            }
        @endphp

        <nav id="siteNav" class="site-nav mega-nav" aria-label="Primary navigation">
            <a href="{{ route('blog.index') }}" class="nav-link {{ request()->routeIs('blog.index') ? 'active' : '' }}">Latest</a>
            @if($headerCategories->isNotEmpty())
                @foreach($headerCategories as $navCat)
                    <a href="{{ route('category.show', $navCat->slug) }}" class="nav-link {{ request()->is('category/' . $navCat->slug . '*') ? 'active' : '' }}">{{ $navCat->name }}</a>
                @endforeach
            @else
                <a href="{{ route('page.show', 'about-us') }}" class="nav-link {{ request()->is('page/about-us*') ? 'active' : '' }}">About Us</a>
                <a href="{{ route('page.show', 'contact') }}" class="nav-link {{ request()->is('page/contact*') ? 'active' : '' }}">Contact</a>
            @endif
            <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.index') ? 'active' : '' }}">All Categories</a>
        </nav>

    </header>

    @isset($breakingPosts)

        @if($breakingPosts->isNotEmpty())

            <div class="ticker" role="region" aria-label="Breaking news">

                <strong class="ticker-badge">Breaking</strong>

                <div class="ticker-window">
                    <div class="ticker-track">

                        @foreach($breakingPosts->concat($breakingPosts) as $post)
                            <a href="{{ $post->publicUrl() }}">
                                {{ $post->title }}
                            </a>
                            <span aria-hidden="true">&bull;</span>
                        @endforeach

                    </div>
                </div>

            </div>

        @endif

    @endisset

    <main>
        @yield('content')
    </main>

    @php
        $footerCategories = collect();
        if (!app()->environment('testing')) {
            try {
                $footerCategories = \Illuminate\Support\Facades\Cache::remember('footer.categories.frontend', 120, function () {
                    if (!\Illuminate\Support\Facades\Schema::hasTable('categories')) {
                        return collect();
                    }
                    return \App\Models\Category::where('is_active', true)
                        ->whereHas('blogs', fn ($q) => $q->published())
                        ->withCount(['blogs' => fn ($q) => $q->published()])
                        ->orderByDesc('blogs_count')
                        ->take(8)
                        ->get();
                });
            } catch (\Throwable) {
                $footerCategories = collect();
            }
        }
        $copyrightText = str_ireplace('(c)', '©', (string) ($footerSetting->copyright_text ?: '© '.date('Y').' '.$siteName.'. All rights reserved.'));
    @endphp

    <footer class="footer site-footer news-footer">
        <div class="footer-inner">
            <div class="footer-col footer-col--brand">
                <a href="{{ route('home') }}" class="footer-brand-link">
                    @if($logo)
                        <img src="{{ asset($logo) }}" alt="{{ $siteName }} logo" class="footer-brand-logo" width="36" height="36" loading="lazy">
                    @else
                        <span class="footer-brand-mark" aria-hidden="true">M</span>
                    @endif
                    <span class="footer-brand-name">{{ $footerSetting->company_name ?? $siteName }}</span>
                </a>
                <p class="footer-tagline">
                    Independent digital journalism covering India, business, markets, technology, healthcare, politics and sports.
                </p>
                @if(!empty($footerSetting->social_links))
                    <div class="footer-socials" aria-label="Official social media profiles">
                        @foreach($footerSetting->social_links as $social)
                            @php
                                $socialParts = array_pad(explode('|', $social, 2), 2, '#');
                                $label = trim($socialParts[0]);
                                $url = trim($socialParts[1]);
                            @endphp
                            @if($url && $url !== '#')
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="footer-social-link">{{ $label }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Categories</h2>
                <div class="footer-cat-grid">
                    @foreach($footerCategories as $footerCategory)
                        <a href="{{ route('category.show', $footerCategory->slug) }}">{{ $footerCategory->name }}</a>
                    @endforeach
                </div>
                <a href="{{ route('categories.index') }}" class="footer-all-link">All Categories &rarr;</a>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Newsroom</h2>
                <div class="footer-links">
                    <a href="{{ route('page.show', 'about-us') }}">About Us</a>
                    <a href="{{ route('page.show', 'contact') }}">Contact Us</a>
                    <a href="{{ route('page.show', 'editorial-policy') }}">Editorial Policy</a>
                    <a href="{{ route('page.show', 'fact-checking-policy') }}">Fact Checking Policy</a>
                    <a href="{{ route('page.show', 'corrections-policy') }}">Corrections Policy</a>
                    <a href="{{ route('sitemap.page') }}">Sitemap</a>
                </div>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Connect</h2>
                <div class="footer-links">
                    @if($footerSetting->email)
                        <a href="mailto:{{ $footerSetting->email }}">{{ $footerSetting->email }}</a>
                    @endif
                    @if($footerSetting->phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerSetting->phone) }}">{{ $footerSetting->phone }}</a>
                    @endif
                    @if($footerSetting->address)
                        <span class="footer-contact-item">{{ $footerSetting->address }}</span>
                    @endif
                    <a href="{{ route('home') }}#newsletter-box" class="footer-briefing-cta">Daily Briefings &rarr;</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-inner">
                <small class="footer-copyright">{{ $copyrightText }}</small>
                <nav class="footer-legal-nav" aria-label="Legal and policy links">
                    <a href="{{ route('page.show', 'privacy-policy') }}">Privacy Policy</a>
                    <a href="{{ route('page.show', 'terms') }}">Terms &amp; Conditions</a>
                    <a href="{{ route('page.show', 'disclaimer') }}">Disclaimer</a>
                    <a href="{{ route('page.show', 'cookie-policy') }}">Cookie Policy</a>
                    <button type="button" class="footer-legal-btn" onclick="openCookieConsentSettings()">Cookie Preferences</button>
                </nav>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/app.js') }}?v={{ $assetVersion }}" defer></script>

    <script>
    (() => {
        const key = 'millennium-theme';
        const toggleButtons = document.querySelectorAll('[data-theme-toggle]');

        const apply = theme => {
            document.documentElement.dataset.theme = theme;
            const isDark = theme === 'dark';
            toggleButtons.forEach(btn => {
                btn.textContent = isDark ? 'Light' : 'Dark';
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            });
        };

        apply(localStorage.getItem(key) || 'light');

        toggleButtons.forEach(btn => btn.addEventListener('click', () => {
            const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem(key, next);
            apply(next);
        }));

        let ticking = false;

        window.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                const bar = document.getElementById('readingProgress');
                if (bar) {
                    const max = document.documentElement.scrollHeight - innerHeight;
                    bar.style.width = max > 0 ? (scrollY / max * 100) + '%' : '0%';
                }
                ticking = false;
            });
        }, { passive: true });
    })();
    </script>

    <!-- Cookie Consent Popup -->
    <div id="cookieConsentBanner" class="cookie-banner" role="dialog" aria-label="Cookie preferences" hidden>
        <p class="cookie-banner__title">Cookie Preferences</p>
        <p class="cookie-banner__desc">
            We use cookies to personalize content, analyze our traffic, and serve targeted ads. Read our <a href="{{ route('page.show', 'cookie-policy') }}">Cookie Policy</a> for details.
        </p>

        <!-- Accordion Settings -->
        <div id="cookieConsentSettings" class="cookie-banner__settings" hidden>
            <div class="cookie-banner__row">
                <label class="cookie-banner__label">
                    <input type="checkbox" id="cookieNecessary" checked disabled> Necessary
                </label>
                <span class="cookie-banner__hint">Required for site to function</span>
            </div>
            <div class="cookie-banner__row">
                <label class="cookie-banner__label cookie-banner__label--interactive">
                    <input type="checkbox" id="cookieAnalytics" checked> Analytics
                </label>
                <span class="cookie-banner__hint">Google Analytics (traffic audit)</span>
            </div>
            <div class="cookie-banner__row">
                <label class="cookie-banner__label cookie-banner__label--interactive">
                    <input type="checkbox" id="cookieMarketing" checked> Marketing &amp; Ads
                </label>
                <span class="cookie-banner__hint">Google AdSense &amp; partners</span>
            </div>
        </div>

        <div class="cookie-banner__actions">
            <button type="button" id="btnCookieSettings" class="cookie-btn cookie-btn--outline">Cookie Settings</button>
            <button type="button" id="btnRejectCookies" class="cookie-btn cookie-btn--muted">Reject Non-Essential</button>
            <button type="button" id="btnAcceptAllCookies" class="cookie-btn cookie-btn--primary">Accept All</button>
        </div>
    </div>

    <script>
        const CONSENT_KEY = 'millennium_cookie_consent';

        function updateConsentUI(consent) {
            const analyticsEl = document.getElementById('cookieAnalytics');
            const marketingEl = document.getElementById('cookieMarketing');
            if (analyticsEl) analyticsEl.checked = !!consent.analytics;
            if (marketingEl) marketingEl.checked = !!consent.marketing;
        }

        function triggerGoogleConsentUpdate(analytics, marketing) {
            try {
                if (typeof window.gtag === 'function') {
                    window.gtag('consent', 'update', {
                        'ad_storage': marketing ? 'granted' : 'denied',
                        'ad_user_data': marketing ? 'granted' : 'denied',
                        'ad_personalization': marketing ? 'granted' : 'denied',
                        'analytics_storage': analytics ? 'granted' : 'denied'
                    });
                }
            } catch (e) {
                console.error("Failed to update Google Consent Mode:", e);
            }
        }

        function saveConsentChoice(analytics, marketing) {
            const consent = { necessary: true, analytics, marketing };
            localStorage.setItem(CONSENT_KEY, JSON.stringify(consent));
            triggerGoogleConsentUpdate(analytics, marketing);
            const banner = document.getElementById('cookieConsentBanner');
            if (banner) {
                banner.hidden = true;
                banner.style.display = 'none';
            }
        }

        function openCookieConsentSettings() {
            const banner = document.getElementById('cookieConsentBanner');
            const settings = document.getElementById('cookieConsentSettings');
            const btnSettings = document.getElementById('btnCookieSettings');

            let savedConsent = { necessary: true, analytics: true, marketing: true };
            try {
                const stored = localStorage.getItem(CONSENT_KEY);
                if (stored) {
                    savedConsent = JSON.parse(stored);
                }
            } catch (e) {}

            updateConsentUI(savedConsent);

            if (banner) {
                banner.hidden = false;
                banner.style.display = 'block';
            }
            if (settings) {
                settings.hidden = false;
                settings.style.display = 'block';
            }
            if (btnSettings) btnSettings.textContent = 'Save Settings';
        }

        window.addEventListener('DOMContentLoaded', () => {
            const banner = document.getElementById('cookieConsentBanner');
            const settings = document.getElementById('cookieConsentSettings');
            const btnSettings = document.getElementById('btnCookieSettings');
            const btnReject = document.getElementById('btnRejectCookies');
            const btnAccept = document.getElementById('btnAcceptAllCookies');

            let consent = null;
            try {
                const stored = localStorage.getItem(CONSENT_KEY);
                if (stored) {
                    consent = JSON.parse(stored);
                }
            } catch (e) {}

            if (!consent && banner) {
                banner.hidden = false;
                banner.style.display = 'block';
            } else if (consent) {
                triggerGoogleConsentUpdate(consent.analytics, consent.marketing);
            }

            btnAccept?.addEventListener('click', () => saveConsentChoice(true, true));
            btnReject?.addEventListener('click', () => saveConsentChoice(false, false));

            btnSettings?.addEventListener('click', () => {
                if (settings && settings.hidden) {
                    settings.hidden = false;
                    settings.style.display = 'block';
                    btnSettings.textContent = 'Save Settings';
                } else {
                    const analytics = document.getElementById('cookieAnalytics')?.checked ?? true;
                    const marketing = document.getElementById('cookieMarketing')?.checked ?? true;
                    saveConsentChoice(analytics, marketing);
                }
            });
        });
    </script>

    @stack('scripts')

    <!-- Progressive Advertisement Observer (rootMargin: 300px 0px) -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if ('IntersectionObserver' in window) {
            const adObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const wrapper = entry.target;
                        obs.unobserve(wrapper);

                        const template = wrapper.querySelector('template');
                        if (template) {
                            const clone = template.content.cloneNode(true);
                            wrapper.replaceChildren(clone);
                        }

                        const adId = wrapper.dataset.adId;
                        if (adId) {
                            fetch(`/ads/track-view/${adId}`)
                                .catch(err => console.error('Ad tracking failed:', err));
                        }
                    }
                });
            }, { rootMargin: '300px 0px', threshold: 0.01 });

            document.querySelectorAll('.portal-ad-wrapper').forEach(el => {
                adObserver.observe(el);
            });
        }
    });
    </script>

</body>
</html>
