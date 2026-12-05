@extends('frontend.layout')

@section('content')

<section class="page-hero">
    <p class="eyebrow">MILLENNIUM NEWSROOM</p>

    <h1>Latest News</h1>

    <p>
        Business, markets, politics, technology, lifestyle and opinion coverage in one newsroom.
    </p>
</section>

<section class="news-shell">

    <div class="card-grid">

        @foreach($blogs as $blog)
            @php
                $blogThumb = $blog->getThumbnailUrl();
            @endphp
            <article class="card">

                @if($blogThumb)

                    <img 
                        class="thumb"
                        src="{{ $blogThumb }}"
                        alt="{{ $blog->featured_image_alt ?: $blog->title }}"
                        width="400"
                        height="225"
                        loading="lazy"
                        decoding="async">

                @endif

                <span>{{ $blog->category?->name }}</span>

                <h2>
                    <a href="{{ $blog->publicUrl() }}">
                        {{ $blog->title }}
                    </a>
                </h2>

                <p>{{ $blog->excerpt }}</p>

            </article>

        @endforeach

    </div>

    {{ $blogs->links() }}

</section>

@endsection
