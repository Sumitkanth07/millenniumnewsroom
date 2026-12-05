{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($entries as $entry)
    <url><loc>{{ htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</loc>@if(!empty($entry['lastmod']))<lastmod>{{ htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</lastmod>@endif<changefreq>{{ $entry['changefreq'] }}</changefreq><priority>{{ $entry['priority'] }}</priority></url>
@endforeach
</urlset>
