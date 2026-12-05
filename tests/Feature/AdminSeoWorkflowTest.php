<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Category;
use App\Models\User;
use App\Services\SeoMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminSeoWorkflowTest extends TestCase
{
    public function test_category_redirect_and_directory_and_cxo_view(): void
    {
        $redirect = $this->get('/category');
        $redirect->assertStatus(301);
        $this->assertStringEndsWith('/categories', (string) $redirect->headers->get('Location'));

        $directory = $this->get('/categories');
        $directory->assertStatus(200);
        $this->assertStringContainsString('CollectionPage', $directory->getContent());

        if (Category::where('slug', 'cxo-view')->where('is_active', true)->exists()) {
            $cxo = $this->get('/category/cxo-view');
            $cxo->assertStatus(200);
            $this->assertStringContainsString('CollectionPage', $cxo->getContent());
            $this->assertStringContainsString('BreadcrumbList', $cxo->getContent());
            $this->assertStringNotContainsString('NewsArticle', $cxo->getContent());
        }
    }

    public function test_canonical_strips_tracking_params_and_preserves_pagination_and_normalizes_localhost(): void
    {
        config(['app.url' => 'https://millenniumnewsroom.com']);
        $service = app(SeoMetadataService::class);

        $trackedReq = Request::create('/category/business?utm_source=x&fbclid=abc&gclid=xyz', 'GET');
        $this->assertSame(
            'https://millenniumnewsroom.com/category/business',
            $service->canonicalUrl($trackedReq)
        );

        $page2Req = Request::create('/category/business?page=2&utm_medium=social', 'GET');
        $route = app('router')->getRoutes()->match($page2Req);
        $page2Req->setRouteResolver(fn () => $route);
        $this->assertSame(
            'https://millenniumnewsroom.com/category/business?page=2',
            $service->canonicalUrl($page2Req)
        );

        $this->assertSame(
            'https://millenniumnewsroom.com/page/disclaimer',
            $service->normalizeCanonicalOverride('http://127.0.0.1:8000/page/disclaimer')
        );
    }

    public function test_admin_publish_schedule_draft_homepage_schema_and_sitemap_lifecycle(): void
    {
        config(['app.url' => 'https://millenniumnewsroom.com']);

        $admin = User::where('is_admin', true)->first();
        if (! $admin) {
            $this->markTestSkipped('No admin user found for admin CRUD test.');
        }

        $unique = (string) time();
        $parentCategory = null;
        $subCategory = null;
        $publishedBlog = null;
        $scheduledBlog = null;
        $draftBlog = null;

        try {
            // 1. Create Parent Category and Subcategory via Admin CategoryController
            $this->actingAs($admin)->post('/admin/categories', [
                'name' => 'Audit Parent ' . $unique,
                'description' => 'Parent audit category',
                'is_active' => 1,
                'sort_order' => 1,
            ])->assertRedirect();

            $parentCategory = Category::where('name', 'Audit Parent ' . $unique)->firstOrFail();

            $this->actingAs($admin)->post('/admin/categories', [
                'name' => 'Audit Sub ' . $unique,
                'parent_id' => $parentCategory->id,
                'description' => 'Child audit subcategory',
                'is_active' => 1,
                'sort_order' => 2,
            ])->assertRedirect();

            $subCategory = Category::where('name', 'Audit Sub ' . $unique)->firstOrFail();

            // 2. Publish article inside the new Subcategory with blank slug (auto-slug)
            $headline = 'Automated Audit Dispatch ' . $unique;
            $this->actingAs($admin)->post('/admin/blogs', [
                'title' => $headline,
                'content' => '<p>Automated verification article body content with factual newsroom summary.</p>',
                'excerpt' => 'Short automated newsroom summary.',
                'category_id' => $subCategory->id,
                'status' => 'published',
                'is_published' => 1,
            ])->assertRedirect();

            $publishedBlog = Blog::where('title', $headline)->firstOrFail();
            $this->assertTrue($publishedBlog->isPubliclyVisible());
            $this->assertNotEmpty($publishedBlog->slug);

            // 3. Create future Scheduled article & Draft article
            $this->actingAs($admin)->post('/admin/blogs', [
                'title' => 'Scheduled Future Dispatch ' . $unique,
                'content' => '<p>Future scheduled content should stay hidden.</p>',
                'category_id' => $subCategory->id,
                'status' => 'scheduled',
                'scheduled_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ])->assertRedirect();
            $scheduledBlog = Blog::where('title', 'Scheduled Future Dispatch ' . $unique)->firstOrFail();
            $this->assertFalse($scheduledBlog->isPubliclyVisible());

            $this->actingAs($admin)->post('/admin/blogs', [
                'title' => 'Draft Hidden Dispatch ' . $unique,
                'content' => '<p>Draft content should stay hidden.</p>',
                'category_id' => $subCategory->id,
                'status' => 'draft',
            ])->assertRedirect();
            $draftBlog = Blog::where('title', 'Draft Hidden Dispatch ' . $unique)->firstOrFail();
            $this->assertFalse($draftBlog->isPubliclyVisible());

            // 4. Homepage automatically shows the published post & new subcategory, hides draft & scheduled
            Cache::forget('frontend.home.payload');
            $homeHtml = $this->get('/')->assertStatus(200)->getContent();
            $this->assertStringContainsString($headline, $homeHtml);
            $this->assertStringNotContainsString('Scheduled Future Dispatch ' . $unique, $homeHtml);
            $this->assertStringNotContainsString('Draft Hidden Dispatch ' . $unique, $homeHtml);

            // 5. Parent category shows subcategory post + nested breadcrumb + CollectionPage schema without NewsArticle
            $parentHtml = $this->get('/category/' . $parentCategory->slug)->assertStatus(200)->getContent();
            $this->assertStringContainsString($headline, $parentHtml);
            $this->assertStringContainsString('CollectionPage', $parentHtml);
            $this->assertStringNotContainsString('NewsArticle', $parentHtml);

            // 6. Article page checks: single canonical, NewsArticle + BreadcrumbList (with parent category!), HTTPS canonical
            $articleHtml = $this->get($publishedBlog->publicUrl())->assertStatus(200)->getContent();
            preg_match_all('/<link\s+rel=["\']canonical["\']\s+href=["\']([^"\']+)["\']/i', $articleHtml, $canonMatches);
            $this->assertCount(1, $canonMatches[1], 'Article must output exactly 1 canonical tag');
            $this->assertSame('https://millenniumnewsroom.com/' . $subCategory->slug . '/' . $publishedBlog->slug, $canonMatches[1][0]);
            $this->assertStringContainsString('NewsArticle', $articleHtml);
            $this->assertStringContainsString('BreadcrumbList', $articleHtml);
            $this->assertStringContainsString($parentCategory->name, $articleHtml);

            // 7. Scheduled and draft URLs return 404 publicly
            $this->get($scheduledBlog->publicUrl())->assertStatus(404);
            $this->get($draftBlog->publicUrl())->assertStatus(404);

            // 8. Sitemap includes published article & categories, excludes draft & scheduled
            $sitemapXml = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
            $this->assertStringContainsString('/' . $subCategory->slug . '/' . $publishedBlog->slug, $sitemapXml);
            $this->assertStringContainsString('/category/' . $parentCategory->slug, $sitemapXml);
            $this->assertStringContainsString('/category/' . $subCategory->slug, $sitemapXml);
            $this->assertStringContainsString('/categories', $sitemapXml);
            $this->assertStringNotContainsString($scheduledBlog->slug, $sitemapXml);
            $this->assertStringNotContainsString($draftBlog->slug, $sitemapXml);

            // 9. Admin filter & search works
            $adminSearch = $this->actingAs($admin)->get('/admin/blogs?q=' . urlencode($headline) . '&status=published');
            $adminSearch->assertStatus(200);
            $this->assertStringContainsString($headline, $adminSearch->getContent());

            // 10. Homepage Load More endpoint returns valid unique items without duplicating exclude IDs
            $loadMore = $this->getJson('/home/latest-feed?page=2&exclude=' . $publishedBlog->id);
            $loadMore->assertStatus(200)->assertJsonStructure(['items', 'hasMore', 'nextPage']);
            $returnedIds = collect($loadMore->json('items'))->pluck('id')->all();
            $this->assertNotContains($publishedBlog->id, $returnedIds);
        } finally {
            if ($publishedBlog) {
                $publishedBlog->delete();
            }
            if ($scheduledBlog) {
                $scheduledBlog->delete();
            }
            if ($draftBlog) {
                $draftBlog->delete();
            }
            if ($subCategory) {
                $subCategory->delete();
            }
            if ($parentCategory) {
                $parentCategory->delete();
            }
            Cache::flush();
        }
    }
}
