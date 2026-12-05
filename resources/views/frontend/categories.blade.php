@extends('frontend.layout')

@section('content')
<section class="page-hero page-hero--soft">
    <nav class="breadcrumb breadcrumb--spaced" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>Categories</span>
    </nav>
    <p class="eyebrow">MILLENNIUM NEWSROOM</p>
    <h1>All News Categories</h1>
    <p>Explore our complete directory of business, markets, technology, policy, lifestyle and public affairs reporting.</p>
</section>

<section class="news-shell">
    <div class="categories-directory-grid">
        @foreach($categories as $cat)
            <div class="card category-dir-card">
                <div class="category-dir-card__head">
                    <span class="badge gold">{{ $cat->name }}</span>
                    <span class="category-dir-card__count">{{ $cat->blogs_count }} {{ \Illuminate\Support\Str::plural('article', $cat->blogs_count) }}</span>
                </div>
                <h2 class="category-dir-card__title">
                    <a href="{{ route('category.show', $cat->slug) }}">{{ $cat->name }}</a>
                </h2>
                <p class="category-dir-card__desc">
                    {{ $cat->meta_description ?: 'Latest '.$cat->name.' news, breaking updates, in-depth reports and expert analysis.' }}
                </p>
                <div class="category-dir-card__foot">
                    <a href="{{ route('category.show', $cat->slug) }}" class="section-link">
                        Browse {{ $cat->name }} &rarr;
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    @if($recentNews->isNotEmpty())
        <div class="home-section home-section--bordered">
            <h2 class="section-title section-title--mb">Latest Across All Categories</h2>
            <div class="responsive-grid-auto">
                @foreach($recentNews as $post)
                    @php
                        $recentThumb = $post->getThumbnailUrl();
                    @endphp
                    <article class="card fallback-card">
                        @if($recentThumb)
                            <a href="{{ $post->publicUrl() }}" class="fallback-card__media">
                                <img src="{{ $recentThumb }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="400" height="225" loading="lazy" decoding="async">
                            </a>
                        @endif
                        <div class="fallback-card__body">
                            <span class="fallback-card__cat">{{ $post->category?->name }}</span>
                            <h3 class="fallback-card__title">
                                <a href="{{ $post->publicUrl() }}">{{ $post->title }}</a>
                            </h3>
                            <small class="pick-card__date">{{ optional($post->published_at)->format('M d, Y') }}</small>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection
