{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
@php($seoService = app(\App\Services\SeoMetadataService::class))
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
@foreach($blogs as $blog)
    <url>
        <loc>{{ htmlspecialchars($seoService->absoluteUrl('/' . ($blog->category?->slug ?: 'news') . '/' . $blog->slug), ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</loc>
        <news:news>
            <news:publication><news:name>MILLENNIUM NEWSROOM</news:name><news:language>en</news:language></news:publication>
            <news:publication_date>{{ optional($blog->published_at ?: $blog->created_at)->toAtomString() }}</news:publication_date>
            <news:title>{{ htmlspecialchars($blog->title, ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</news:title>
            @if($blog->category?->name)<news:keywords>{{ htmlspecialchars($blog->category->name, ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</news:keywords>@endif
        </news:news>
        <lastmod>{{ optional($blog->updated_at ?: $blog->published_at)->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
