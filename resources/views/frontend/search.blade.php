@extends('frontend.layout')
@section('content')
<section class="page-hero">
    <p class="eyebrow">Search</p>
    <h1>News Search</h1>
    <p>Search published reporting across categories, companies, markets and public affairs.</p>
</section>
<section class="news-shell search-container">
    <form class="search-form-card" method="GET" action="{{ route('search') }}">
        <div class="search-input-group">
            <div class="search-input-wrapper">
                <span class="search-input-icon" aria-hidden="true">&#128269;</span>
                <label class="sr-only" for="search-query-input">Search articles</label>
                <input id="search-query-input" name="q" value="{{ $query }}" placeholder="Search articles, companies, topics...">
            </div>
            <div class="search-select-wrapper">
                <label class="sr-only" for="search-category-select">Category</label>
                <select id="search-category-select" name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="search-select-wrapper">
                <label class="sr-only" for="search-sort-select">Sort by</label>
                <select id="search-sort-select" name="sort">
                    <option value="latest" @selected($sort === 'latest')>Latest</option>
                    <option value="popular" @selected($sort === 'popular')>Popular</option>
                </select>
            </div>
            <div class="search-btn-wrapper">
                <button class="search-submit-btn" type="submit">Search</button>
            </div>
        </div>
    </form>
    <div class="article-list">
        @forelse($posts as $post)
            @php($thumbUrl = $post->getThumbnailUrl())
            <article class="list-card @unless($thumbUrl) list-card--no-media @endunless">
                @if($thumbUrl)
                    <a href="{{ $post->publicUrl() }}" class="list-card__media">
                        <img src="{{ $thumbUrl }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="800" height="450" loading="lazy" decoding="async">
                    </a>
                @endif
                <div class="list-card__body">
                    <span>{{ $post->category?->name }} &bull; {{ optional($post->published_at)->format('M d, Y') }}</span>
                    <h3><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 145) }}</p>
                </div>
            </article>
        @empty
            <div class="card empty-state empty-state--panel">
                <h2 class="empty-state__title">No results found</h2>
                <p class="empty-state__desc">Try another keyword or category, or browse recommended stories below.</p>
            </div>
            @if(isset($fallbackPosts) && $fallbackPosts->isNotEmpty())
                <div class="fallback-section">
                    <h2 class="fallback-section__title">Recommended News</h2>
                    <div class="responsive-grid-auto">
                        @foreach($fallbackPosts as $fallbackPost)
                            @php($fbThumb = $fallbackPost->getThumbnailUrl())
                            <article class="card fallback-card">
                                @if($fbThumb)
                                    <a href="{{ $fallbackPost->publicUrl() }}" class="fallback-card__media">
                                        <img src="{{ $fbThumb }}" alt="{{ $fallbackPost->featured_image_alt ?: $fallbackPost->title }}" width="400" height="225" loading="lazy" decoding="async">
                                    </a>
                                @endif
                                <div class="fallback-card__body">
                                    <span class="fallback-card__cat">{{ $fallbackPost->category?->name }}</span>
                                    <h3 class="fallback-card__title"><a href="{{ $fallbackPost->publicUrl() }}">{{ $fallbackPost->title }}</a></h3>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforelse
    </div>
    <div class="pagination-wrap">
        {{ $posts->links() }}
    </div>
</section>
@endsection
