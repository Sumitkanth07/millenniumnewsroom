@extends('frontend.layout')

@section('content')
<section class="page-hero page-hero--soft">
    <nav class="breadcrumb breadcrumb--spaced" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>Authors</span>
        <span aria-hidden="true">/</span>
        <span>{{ $author->name }}</span>
    </nav>
    <div class="author-hero">
        @if($author->image)
            <img src="{{ asset($author->image) }}" alt="{{ $author->name }}" width="120" height="120" class="author-hero__avatar">
        @else
            <div class="author-hero__avatar author-hero__avatar--placeholder" aria-hidden="true">{{ substr($author->name, 0, 1) }}</div>
        @endif
        <div>
            <span class="eyebrow">{{ $author->designation ?: 'Editorial Contributor' }}</span>
            <h1 class="author-hero__name">{{ $author->name }}</h1>
            <p class="author-hero__bio">{{ $author->bio ?: 'Editorial contributor covering business, markets, technology and culture.' }}</p>
            @if(!empty($author->social_links))
                <div class="author-hero__socials">
                    @foreach($author->social_links as $social)
                        @php
                            $socialParts = array_pad(explode('|', $social, 2), 2, '#');
                            $label = trim($socialParts[0]);
                            $url = trim($socialParts[1]);
                        @endphp
                        @if($url && $url !== '#')
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="section-link">{{ $label }} &rarr;</a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

<section class="news-shell">
    <div class="article-list">
        <h2 class="fallback-section__title">Articles by {{ $author->name }}</h2>
        @forelse($posts as $post)
            @php($thumbUrl = $post->getThumbnailUrl())
            <article class="list-card @unless($thumbUrl) list-card--no-media @endunless">
                @if($thumbUrl)
                    <a href="{{ $post->publicUrl() }}" class="list-card__media">
                        <img src="{{ $thumbUrl }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="800" height="450" loading="lazy" decoding="async">
                    </a>
                @endif
                <div class="list-card__body">
                    <span>{{ optional($post->published_at)->format('M d, Y') }}</span>
                    <h3><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 145) }}</p>
                </div>
            </article>
        @empty
            <div class="card empty-state empty-state--panel">
                <h2 class="empty-state__title">No articles found</h2>
                <p class="empty-state__desc">Articles by {{ $author->name }} will appear here soon. Explore latest news below.</p>
            </div>
            @if(isset($fallbackPosts) && $fallbackPosts->isNotEmpty())
                <div class="fallback-section">
                    <h2 class="fallback-section__title">Latest Newsroom Stories</h2>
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
        <div class="pagination-wrap">
            {{ $posts->links() }}
        </div>
    </div>
</section>
@endsection
