@extends('frontend.layout')

@section('content')
<section class="portal-home">
    @php
        $sliderPosts = ($heroPosts ?? collect())->isNotEmpty()
            ? $heroPosts
            : $featuredPosts->concat($topHeadlines)->concat($latestBlogs)->unique('id')->sortByDesc('published_at')->values()->take(5);
        $mosaicItems = ($mosaicPosts ?? collect())->isNotEmpty() ? $mosaicPosts : $latestBlogs->take(5);
        $feedItems = ($feedCards ?? collect())->isNotEmpty()
            ? $feedCards
            : $latestBlogs->reject(fn ($p) => $mosaicItems->contains('id', $p->id))->take(4);
        $picksItems = ($editorPicks ?? collect())->isNotEmpty() ? $editorPicks->take(4) : $topHeadlines->take(4);
        $popularItems = ($popularPosts ?? collect())->isNotEmpty() ? $popularPosts->take(3) : $mostRead->take(3);
        $sectionEnabled = fn (string $key) => $homepageSections->get($key)?->is_active ?? true;
    @endphp

    @if($sectionEnabled('hero') && $sliderPosts->isNotEmpty())
    <div class="hero-slider" data-slider>
        @foreach($sliderPosts->take(5) as $post)
            @php
                $heroImageUrl = $post->getDisplayImageUrl();
            @endphp
            <article class="hero-slide @if($loop->first) active @endif" data-article-url="{{ $post->publicUrl() }}">
                @if($heroImageUrl)
                    @if($loop->first)
                        @push('head')
                            <link rel="preload" as="image" href="{{ $heroImageUrl }}">
                        @endpush
                    @endif
                    <img
                        src="{{ $heroImageUrl }}"
                        alt="{{ $post->featured_image_alt ?: $post->title }}"
                        width="1200"
                        height="500"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                        decoding="async"
                    >
                @else
                    <div class="hero-slide-placeholder">
                        <span>{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</span>
                    </div>
                @endif
                <div class="hero-slide-copy">
                    <span class="badge gold">{{ $post->category?->name ?? 'Featured' }}</span>
                    @if($loop->first)
                        <h1><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h1>
                    @else
                        <h2 class="hero-title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h2>
                    @endif
                    @if($post->excerpt)
                        <p>{{ \Illuminate\Support\Str::limit($post->excerpt, 145) }}</p>
                    @endif
                    <div class="banner-meta hero-meta">
                        <small>{{ optional($post->published_at)->format('M d, Y') }}</small>
                        <small class="hero-meta-read">&bull; {{ $post->reading_time ?: 3 }} min read</small>
                    </div>
                </div>
            </article>
        @endforeach

        <button class="slider-btn prev" type="button" data-slide-prev aria-label="Previous story">&lsaquo;</button>
        <button class="slider-btn next" type="button" data-slide-next aria-label="Next story">&rsaquo;</button>
    </div>
    @endif

    <div class="news-shell home-shell home-shell--tight">
        <x-ad-slot :ads="$ads" placement="header_ad" label="Header responsive ad" />

        <!-- Fresh News Feed & Trending Sidebar -->
        <section class="spotlight-grid reveal">
            <div class="top-headlines-panel">
                <div class="section-head section-head--spaced">
                    <div>
                        <p class="eyebrow">Top Stories</p>
                        <h2 class="section-title">Fresh News Feed</h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="section-link">View all &rarr;</a>
                </div>

                @if($mosaicItems->isNotEmpty())
                <div class="headline-mosaic">
                    @foreach($mosaicItems as $post)
                        @php
                            $mosaicImg = $loop->first ? ($post->getDisplayImageUrl() ?: $post->getThumbnailUrl()) : $post->getThumbnailUrl();
                        @endphp
                        <article class="mosaic-card @if($loop->first) large @endif">
                            @if($mosaicImg)
                                <img src="{{ $mosaicImg }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="800" height="450" loading="lazy" decoding="async">
                            @else
                                <div class="mosaic-placeholder" aria-hidden="true">{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</div>
                            @endif
                            <div class="mosaic-card__overlay">
                                <span class="mosaic-card__badge">{{ $post->category?->name ?? 'News' }}</span>
                                <h3 class="mosaic-card__title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                            </div>
                        </article>
                    @endforeach
                </div>
                @endif

                @if($feedItems->isNotEmpty())
                <div class="fresh-feed-cards-grid">
                    @foreach($feedItems as $post)
                        @php
                            $cardThumb = $post->getThumbnailUrl();
                        @endphp
                        <article class="fresh-feed-card">
                            <div>
                                @if($cardThumb)
                                    <a href="{{ $post->publicUrl() }}" class="fresh-feed-card__thumb">
                                        <img src="{{ $cardThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" loading="lazy" decoding="async">
                                    </a>
                                @endif
                                <span class="card-cat">{{ strtoupper($post->category?->name ?: 'News') }}</span>
                                <h3><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                                <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 115) }}</p>
                            </div>
                            <div class="card-meta">
                                <span>{{ optional($post->published_at)->format('M d, Y') }}</span>
                                <span>&bull; {{ $post->reading_time ?: 3 }} min read</span>
                            </div>
                        </article>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Trending & Briefing Sidebar -->
            <aside class="sidebar active-sidebar home-sidebar">
                <h2 class="sidebar-title">Trending Now</h2>
                <div class="sidebar-trend-list">
                    @foreach($mostRead->take(5) as $post)
                        <a class="trend sidebar-trend-item" href="{{ $post->publicUrl() }}">
                            <strong class="sidebar-trend-rank">{{ $loop->iteration }}</strong>
                            <span class="sidebar-trend-body">
                                <span class="sidebar-trend-title">{{ $post->title }}</span>
                                <small class="sidebar-trend-meta">{{ $post->category?->name ?? 'News' }} &bull; {{ $post->reading_time ?: 3 }} min read</small>
                            </span>
                        </a>
                    @endforeach
                </div>

                <div class="sidebar-ad-block">
                    <x-ad-slot :ads="$ads" placement="sidebar_ad" label="Sidebar ad" />
                </div>

                <div id="newsletter-box" class="newsletter glass newsletter-box">
                    <h3 class="newsletter-box__title">Stay Updated</h3>
                    <p class="muted newsletter-box__desc">Get the latest news and analysis delivered directly to your inbox.</p>

                    @if(session('newsletter_status'))
                        <div class="newsletter-alert newsletter-alert--success" role="status">
                            {{ session('newsletter_status') }}
                        </div>
                    @endif
                    @error('email')
                        <div class="newsletter-alert newsletter-alert--error" role="alert">
                            {{ $message }}
                        </div>
                    @enderror

                    <form action="{{ route('newsletter.subscribe') }}" method="POST" class="newsletter-form">
                        @csrf
                        <label class="sr-only" for="home-newsletter-email">Email address</label>
                        <input id="home-newsletter-email" name="email" type="email" value="{{ old('email') }}" placeholder="Your email address" required class="newsletter-input">
                        <button type="submit" class="btn primary newsletter-submit">Subscribe</button>
                    </form>
                </div>
            </aside>
        </section>

        <!-- Latest News Feed with Progressive Load More -->
        @if(($latestFeedPosts ?? collect())->isNotEmpty())
        <section id="latest-news-section" class="reveal home-section home-section--bordered">
            <div class="section-head section-head--spaced">
                <div>
                    <p class="eyebrow">Newsroom Dispatch</p>
                    <h2 class="section-title">Latest News</h2>
                </div>
                <a href="{{ route('blog.index') }}" class="section-link">All Latest &rarr;</a>
            </div>
            <div id="latest-news-grid" class="latest-news-grid">
                @foreach($latestFeedPosts as $post)
                    @php
                        $latestThumb = $post->getThumbnailUrl();
                    @endphp
                    <article class="card latest-news-card" data-post-id="{{ $post->id }}">
                        <a href="{{ $post->publicUrl() }}" class="latest-news-card__media @unless($latestThumb) pick-card__media--placeholder @endunless">
                            @if($latestThumb)
                                <img src="{{ $latestThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" loading="lazy" decoding="async">
                            @else
                                <span>{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</span>
                            @endif
                        </a>
                        <div class="latest-news-card__body">
                            <span class="pick-card__cat">{{ $post->category?->name ?? 'News' }}</span>
                            <h3 class="latest-news-card__title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                            <p class="latest-news-card__excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 110) }}</p>
                            <small class="pick-card__date">{{ optional($post->published_at)->format('M d, Y') }} &bull; {{ $post->reading_time ?: 3 }} min read</small>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="latest-news-actions">
                @if(!empty($hasMoreLatest))
                    <button type="button"
                            id="loadMoreLatestBtn"
                            class="btn primary load-more-btn"
                            data-endpoint="{{ route('home.latest-feed') }}"
                            data-next-page="2"
                            data-exclude="{{ implode(',', $latestExcludeIds ?? []) }}">
                        Load More Stories
                    </button>
                @endif
                <a href="{{ route('blog.index') }}?page=2" class="section-link load-more-archive-link">Browse Full Archive &rarr;</a>
            </div>
        </section>
        @endif

        <!-- Editor's Picks -->
        @if($picksItems->isNotEmpty())
        <section class="reveal home-section">
            <div class="section-head section-head--spaced">
                <div>
                    <p class="eyebrow">Featured</p>
                    <h2 class="section-title">Editor's Picks</h2>
                </div>
                <a href="{{ route('blog.index') }}" class="section-link">More stories &rarr;</a>
            </div>
            <div class="card-grid responsive-grid-4 picks-grid">
                @foreach($picksItems as $post)
                    @php
                        $pickImg = $post->getThumbnailUrl();
                    @endphp
                    <article class="card pick-card">
                        <a href="{{ $post->publicUrl() }}" class="pick-card__media @unless($pickImg) pick-card__media--placeholder @endunless">
                            @if($pickImg)
                                <img src="{{ $pickImg }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" class="pick-card__img" loading="lazy" decoding="async">
                            @else
                                <span>{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</span>
                            @endif
                        </a>
                        <div class="pick-card__body">
                            <span class="pick-card__cat">{{ $post->category?->name ?? 'News' }}</span>
                            <h3 class="pick-card__title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                            <p class="pick-card__excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 88) }}</p>
                            <small class="pick-card__date">{{ optional($post->published_at)->format('M d, Y') }}</small>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Trending News Showcase -->
        @if(($trendingPosts ?? collect())->isNotEmpty())
        <section class="reveal home-section home-section--bordered">
            <div class="section-head section-head--spaced">
                <div>
                    <p class="eyebrow">Most Read</p>
                    <h2 class="section-title">Trending News</h2>
                </div>
                <a href="{{ route('blog.index') }}" class="section-link">Explore Trending &rarr;</a>
            </div>
            <div class="trending-showcase-grid">
                @foreach($trendingPosts->take(6) as $post)
                    @php
                        $trendThumb = $post->getThumbnailUrl();
                    @endphp
                    <article class="card trending-showcase-card">
                        <a href="{{ $post->publicUrl() }}" class="trending-showcase-card__media @unless($trendThumb) pick-card__media--placeholder @endunless">
                            @if($trendThumb)
                                <img src="{{ $trendThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" loading="lazy" decoding="async">
                            @else
                                <span>{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</span>
                            @endif
                        </a>
                        <div class="trending-showcase-card__body">
                            <span class="pick-card__cat">{{ $post->category?->name ?? 'News' }}</span>
                            <h3 class="trending-showcase-card__title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                            <small class="pick-card__date">{{ optional($post->published_at)->format('M d, Y') }} &bull; {{ $post->reading_time ?: 3 }} min read</small>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Flagship Category Spotlights -->
        @foreach(($spotlightCategories ?? collect()) as $spotCat)
            @if($spotCat->blogs->isNotEmpty())
            @php
                $spotLead = $spotCat->blogs->first();
                $spotRest = $spotCat->blogs->slice(1, 4);
                $spotLeadThumb = $spotLead?->getDisplayImageUrl() ?: $spotLead?->getThumbnailUrl();
            @endphp
            <section class="reveal home-section home-section--bordered category-spotlight-band">
                <div class="section-head section-head--spaced">
                    <div>
                        <p class="eyebrow">{{ $spotCat->parent ? $spotCat->parent->name . ' Section' : 'Section Focus' }}</p>
                        <h2 class="section-title">{{ $spotCat->name }}</h2>
                    </div>
                    <a href="{{ route('category.show', $spotCat->slug) }}" class="section-link">View All {{ $spotCat->name }} &rarr;</a>
                </div>
                <div class="category-spotlight-layout">
                    @if($spotLead)
                    <article class="card spotlight-lead-card">
                        <a href="{{ $spotLead->publicUrl() }}" class="spotlight-lead-card__media @unless($spotLeadThumb) pick-card__media--placeholder @endunless">
                            @if($spotLeadThumb)
                                <img src="{{ $spotLeadThumb }}" alt="{{ $spotLead->featured_image_alt ?: $spotLead->title }}" width="800" height="450" loading="lazy" decoding="async">
                            @else
                                <span>{{ strtoupper(substr($spotCat->name, 0, 2)) }}</span>
                            @endif
                        </a>
                        <div class="spotlight-lead-card__body">
                            <span class="pick-card__cat">{{ $spotCat->name }}</span>
                            <h3 class="spotlight-lead-card__title"><a href="{{ $spotLead->publicUrl() }}">{{ $spotLead->title }}</a></h3>
                            <p class="spotlight-lead-card__excerpt">{{ \Illuminate\Support\Str::limit($spotLead->excerpt ?: strip_tags((string) $spotLead->content), 160) }}</p>
                            <small class="pick-card__date">{{ optional($spotLead->published_at)->format('M d, Y') }} &bull; {{ $spotLead->reading_time ?: 3 }} min read</small>
                        </div>
                    </article>
                    @endif
                    @if($spotRest->isNotEmpty())
                    <div class="spotlight-companions-list">
                        @foreach($spotRest as $post)
                            @php
                                $compThumb = $post->getThumbnailUrl();
                            @endphp
                            <article class="card spotlight-companion-card">
                                @if($compThumb)
                                    <a href="{{ $post->publicUrl() }}" class="spotlight-companion-card__thumb">
                                        <img src="{{ $compThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="160" height="100" loading="lazy" decoding="async">
                                    </a>
                                @endif
                                <div class="spotlight-companion-card__copy">
                                    <h4><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h4>
                                    <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 90) }}</p>
                                    <small class="pick-card__date">{{ optional($post->published_at)->format('M d, Y') }} &bull; {{ $post->reading_time ?: 3 }} min read</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @endif
                </div>
            </section>
            @endif
        @endforeach

        <!-- All Remaining Sections / Latest by Category -->
        @php
            $showcaseCats = ($otherCategories ?? collect())->isNotEmpty() ? $otherCategories : $categories;
        @endphp
        @if($showcaseCats->isNotEmpty())
        <section class="reveal home-section home-section--bordered">
            <div class="section-head section-head--lg">
                <div>
                    <p class="eyebrow">Discover</p>
                    <h2 class="section-title">Latest by Category</h2>
                </div>
                <a href="{{ route('categories.index') }}" class="section-link">All sections &rarr;</a>
            </div>

            <div class="category-showcase-grid cols-{{ min($showcaseCats->count(), 6) }}">
                @foreach($showcaseCats as $category)
                    @if($category->blogs->isNotEmpty())
                    <div class="category-showcase-card">
                        <div class="category-showcase-card__inner">
                            <div class="category-showcase-card__head">
                                <h3 class="category-showcase-card__title">{{ $category->name }}</h3>
                                <a href="{{ route('category.show', $category->slug) }}" class="category-showcase-card__more">View All</a>
                            </div>

                            <div class="category-showcase-list">
                                @foreach($category->blogs->take(4) as $post)
                                    @php
                                        $catThumb = $post->getThumbnailUrl();
                                    @endphp
                                    <div class="category-showcase-item">
                                        @if($catThumb)
                                            <a href="{{ $post->publicUrl() }}" class="category-showcase-item__thumb">
                                                <img src="{{ $catThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="90" height="70" loading="lazy" decoding="async">
                                            </a>
                                        @endif
                                        <div class="category-showcase-item__copy">
                                            <h4><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h4>
                                            <small>{{ optional($post->published_at)->format('M d, Y') }}</small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
        </section>
        @endif

        <!-- Popular This Week -->
        @if($popularItems->isNotEmpty())
        <section class="reveal home-section">
            <div class="section-head section-head--spaced">
                <div>
                    <p class="eyebrow">Weekly Top</p>
                    <h2 class="section-title">Popular This Week</h2>
                </div>
            </div>
            <div class="popular-grid">
                @foreach($popularItems as $post)
                    @php
                        $popThumb = $post->getThumbnailUrl();
                    @endphp
                    <article class="fresh-card popular-card">
                        <a class="story-thumb popular-card__thumb @unless($popThumb) placeholder @endunless" href="{{ $post->publicUrl() }}">
                            @if($popThumb)
                                <img src="{{ $popThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" loading="lazy" decoding="async">
                            @else
                                <span>{{ strtoupper(substr($post->category?->name ?? 'MN', 0, 2)) }}</span>
                            @endif
                            <b>{{ $post->category?->name ?? 'News' }}</b>
                        </a>
                        <div class="fresh-copy popular-card__copy">
                            <span class="popular-card__meta">{{ optional($post->published_at)->format('M d, Y') }} &bull; {{ $post->reading_time ?: 3 }} min</span>
                            <h3 class="popular-card__title"><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                            <p class="popular-card__excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 105) }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Explore Sections Quick Strip -->
        @if(($popularCategories ?? collect())->isNotEmpty())
        <section class="reveal home-section home-section--bordered">
            <div class="section-head section-head--spaced">
                <div>
                    <p class="eyebrow">Browse Sections</p>
                    <h2 class="section-title">Explore Coverage</h2>
                </div>
                <a href="{{ route('categories.index') }}" class="section-link">Directory &rarr;</a>
            </div>
            <div class="explore-cats-grid">
                @foreach($popularCategories as $cat)
                    <a href="{{ route('category.show', $cat->slug) }}" class="explore-cat-pill">
                        <span class="explore-cat-pill__name">{{ $cat->name }}</span>
                        <span class="explore-cat-pill__count">{{ $cat->blogs_count }} {{ \Illuminate\Support\Str::plural('story', $cat->blogs_count) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</section>
@push('scripts')
<script>
(() => {
    const sliderContainer = document.querySelector('[data-slider]');
    if (!sliderContainer) return;

    const slides = [...sliderContainer.querySelectorAll('.hero-slide')];
    const prevBtn = sliderContainer.querySelector('[data-slide-prev]');
    const nextBtn = sliderContainer.querySelector('[data-slide-next]');

    if (slides.length <= 1) {
        if (prevBtn) prevBtn.style.display = 'none';
        if (nextBtn) nextBtn.style.display = 'none';
        return;
    }

    if (prevBtn) prevBtn.style.display = 'flex';
    if (nextBtn) nextBtn.style.display = 'flex';

    let index = 0;
    let slideInterval = null;

    const show = next => {
        slides[index]?.classList.remove('active');
        index = (next + slides.length) % slides.length;
        slides[index]?.classList.add('active');
    };

    slides.forEach(slide => {
        slide.addEventListener('click', e => {
            if (!e.target.closest('a') && !e.target.closest('button')) {
                const url = slide.getAttribute('data-article-url');
                if (url) window.location.href = url;
            }
        });
    });

    nextBtn?.addEventListener('click', e => {
        e.stopPropagation();
        show(index + 1);
    });

    prevBtn?.addEventListener('click', e => {
        e.stopPropagation();
        show(index - 1);
    });

    const startAutoPlay = () => {
        if (!slideInterval && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            slideInterval = setInterval(() => show(index + 1), 6000);
        }
    };

    const stopAutoPlay = () => {
        if (slideInterval) {
            clearInterval(slideInterval);
            slideInterval = null;
        }
    };

    sliderContainer.addEventListener('mouseenter', stopAutoPlay);
    sliderContainer.addEventListener('mouseleave', startAutoPlay);

    let touchStartX = 0;
    sliderContainer.addEventListener('touchstart', e => {
        touchStartX = e.changedTouches[0].clientX;
    }, { passive: true });

    sliderContainer.addEventListener('touchend', e => {
        const touchEndX = e.changedTouches[0].clientX;
        const threshold = 55;
        if (touchEndX < touchStartX - threshold) show(index + 1);
        else if (touchEndX > touchStartX + threshold) show(index - 1);
    }, { passive: true });

    document.addEventListener('keydown', e => {
        const rect = sliderContainer.getBoundingClientRect();
        if (rect.top >= window.innerHeight || rect.bottom < 0) return;
        if (e.key === 'ArrowRight') show(index + 1);
        else if (e.key === 'ArrowLeft') show(index - 1);
    });

    startAutoPlay();

    document.querySelectorAll('.reveal').forEach(el => el.classList.add('visible'));

    const loadMoreBtn = document.getElementById('loadMoreLatestBtn');
    const latestGrid = document.getElementById('latest-news-grid');
    if (loadMoreBtn && latestGrid) {
        const escapeHtml = (str) => String(str || '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));

        loadMoreBtn.addEventListener('click', async () => {
            if (loadMoreBtn.disabled) return;
            const endpoint = loadMoreBtn.dataset.endpoint;
            const nextPage = loadMoreBtn.dataset.nextPage || '2';
            const exclude = loadMoreBtn.dataset.exclude || '';
            const originalLabel = loadMoreBtn.textContent;
            loadMoreBtn.disabled = true;
            loadMoreBtn.textContent = 'Loading...';

            try {
                const url = `${endpoint}?page=${encodeURIComponent(nextPage)}&exclude=${encodeURIComponent(exclude)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Request failed');
                const payload = await res.json();
                const items = Array.isArray(payload.items) ? payload.items : [];
                const seenIds = new Set(exclude.split(',').map(v => v.trim()).filter(Boolean));

                items.forEach(item => {
                    const idStr = String(item.id);
                    if (seenIds.has(idStr) || latestGrid.querySelector(`[data-post-id="${idStr}"]`)) return;
                    seenIds.add(idStr);

                    const article = document.createElement('article');
                    article.className = 'card latest-news-card';
                    article.dataset.postId = idStr;

                    const mediaHtml = item.thumbnail
                        ? `<a href="${escapeHtml(item.url)}" class="latest-news-card__media"><img src="${escapeHtml(item.thumbnail)}" alt="${escapeHtml(item.alt)}" width="400" height="225" loading="lazy" decoding="async"></a>`
                        : `<a href="${escapeHtml(item.url)}" class="latest-news-card__media pick-card__media--placeholder"><span>${escapeHtml(item.initials)}</span></a>`;

                    article.innerHTML = `${mediaHtml}<div class="latest-news-card__body"><span class="pick-card__cat">${escapeHtml(item.categoryName)}</span><h3 class="latest-news-card__title"><a href="${escapeHtml(item.url)}">${escapeHtml(item.title)}</a></h3><p class="latest-news-card__excerpt">${escapeHtml(item.excerpt)}</p><small class="pick-card__date">${escapeHtml(item.date)} &bull; ${Number(item.readingTime || 3)} min read</small></div>`;
                    latestGrid.appendChild(article);
                });

                loadMoreBtn.dataset.exclude = Array.from(seenIds).join(',');
                loadMoreBtn.dataset.nextPage = String(payload.nextPage || (Number(nextPage) + 1));

                if (!payload.hasMore || items.length === 0) {
                    loadMoreBtn.remove();
                } else {
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.textContent = originalLabel;
                }
            } catch {
                loadMoreBtn.disabled = false;
                loadMoreBtn.textContent = originalLabel;
            }
        });
    }
})();
</script>
@endpush
@endsection
