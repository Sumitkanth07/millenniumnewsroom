@extends('frontend.layout')
@section('content')
<x-ad-slot placement="category_top" label="Category Top Ad" />
<section class="page-hero">
    <nav class="breadcrumb breadcrumb--spaced" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('categories.index') }}">Categories</a>
        @if($category->parent)
            <span aria-hidden="true">/</span>
            <a href="{{ route('category.show', $category->parent->slug) }}">{{ $category->parent->name }}</a>
        @endif
        <span aria-hidden="true">/</span>
        <span>{{ $category->name }}</span>
    </nav>
    <p class="eyebrow">{{ $category->parent ? $category->parent->name . ' · Subcategory' : 'Category' }}</p>
    <h1>{{ $category->name }}</h1>
    <p>{{ $category->meta_description ?: 'Latest '.$category->name.' news, reporting and analysis from MILLENNIUM NEWSROOM.' }}</p>
    @if(!empty($subcategories) && $subcategories->isNotEmpty())
        <div class="category-subnav" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;" aria-label="Subcategories">
            @foreach($subcategories as $sub)
                <a href="{{ route('category.show', $sub->slug) }}" style="display:inline-block;padding:5px 12px;border:1px solid var(--line, #d6ccb8);border-radius:4px;font-size:12px;font-weight:700;text-decoration:none;color:inherit;">{{ $sub->name }}</a>
            @endforeach
        </div>
    @endif
</section>
<section class="news-shell content-grid">
    <div class="article-list">
        @forelse($posts as $post)
            @php
                $thumbUrl = $post->getThumbnailUrl();
            @endphp
            <article class="list-card @unless($thumbUrl) list-card--no-media @endunless">
                @if($thumbUrl)
                    <a href="{{ $post->publicUrl() }}" class="list-card__media">
                        <img src="{{ $thumbUrl }}" alt="{{ $post->featured_image_alt ?: $post->title }}" width="800" height="450" loading="lazy" decoding="async">
                    </a>
                @endif
                <div class="list-card__body">
                    <span>{{ optional($post->published_at)->format('M d, Y') }} &bull; {{ $post->reading_time ?: 3 }} min read</span>
                    <h3><a href="{{ $post->publicUrl() }}">{{ $post->title }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 150) }}</p>
                </div>
            </article>

            @if($loop->iteration % 6 === 0)
                <x-ad-slot placement="category_middle" label="Category Middle Ad" />
            @endif
        @empty
            <div class="card empty-state empty-state--panel">
                <h2 class="empty-state__title">No stories published in {{ $category->name }} yet.</h2>
                <p class="empty-state__desc">Explore other newsroom coverage below while new {{ $category->name }} reports are prepared.</p>
            </div>

            @if(!empty($fallbackData))
                @php
                    $sections = [
                        'Latest News' => $fallbackData['latestNews'] ?? collect(),
                        'Trending Stories' => $fallbackData['trendingStories'] ?? collect(),
                        'Editor\'s Picks' => $fallbackData['editorPicks'] ?? collect(),
                    ];
                @endphp

                @foreach($sections as $sectionTitle => $sectionPosts)
                    @if($sectionPosts->isNotEmpty())
                        <div class="fallback-section">
                            <h2 class="fallback-section__title">{{ $sectionTitle }}</h2>
                            <div class="responsive-grid-auto">
                                @foreach($sectionPosts as $fallbackPost)
                                    @php
                                        $fallbackThumb = $fallbackPost->getThumbnailUrl();
                                    @endphp
                                    <article class="card fallback-card">
                                        @if($fallbackThumb)
                                            <a href="{{ $fallbackPost->publicUrl() }}" class="fallback-card__media">
                                                <img src="{{ $fallbackThumb }}" alt="{{ $fallbackPost->featured_image_alt ?: $fallbackPost->title }}" width="400" height="225" loading="lazy" decoding="async">
                                            </a>
                                        @endif
                                        <div class="fallback-card__body">
                                            <span class="fallback-card__cat">{{ $fallbackPost->category?->name }}</span>
                                            <h3 class="fallback-card__title"><a href="{{ $fallbackPost->publicUrl() }}">{{ $fallbackPost->title }}</a></h3>
                                            <p class="fallback-card__excerpt">{{ \Illuminate\Support\Str::limit($fallbackPost->excerpt ?: strip_tags((string) $fallbackPost->content), 85) }}</p>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif
        @endforelse

        <x-ad-slot placement="category_bottom" label="Category Bottom Ad" />
        <div class="pagination-wrap">
            {{ $posts->links() }}
        </div>
    </div>
    <aside class="sidebar">
        <x-ad-slot placement="sidebar_top" label="Sidebar Top Ad" />
        <h2>Trending</h2>
        @foreach($trendingPosts as $post)
            <a class="trend" href="{{ $post->publicUrl() }}"><strong>{{ $loop->iteration }}</strong><span>{{ $post->title }}</span></a>
        @endforeach
        <x-ad-slot placement="sidebar_bottom" label="Sidebar Bottom Sticky Ad" :sticky="true" />
    </aside>
</section>
@endsection
