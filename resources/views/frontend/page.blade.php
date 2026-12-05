@extends('frontend.layout')
@section('content')
<article class="article">
    <nav class="breadcrumb breadcrumb--spaced" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span>{{ $page->title }}</span>
    </nav>

    @if($page->banner_image && is_file(public_path(ltrim($page->banner_image, '/'))))
        <img class="article-image" src="{{ asset($page->banner_image) }}" alt="{{ $page->title }}" loading="eager" decoding="async">
    @endif
    <h1>{{ $page->title }}</h1>
    <div class="content">{!! $page->content !!}</div>
</article>
@endsection
