<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\SeoSetting;
use Tests\TestCase;

class SeoAuditTest extends TestCase
{
    public function test_homepage_metadata_and_single_og_image(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Single authoritative og:image and twitter:image
        preg_match_all('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $content, $ogMatches);
        preg_match_all('/<meta\s+name=["\']twitter:image["\']\s+content=["\']([^"\']+)["\']/i', $content, $twMatches);

        $this->assertLessThanOrEqual(1, count($ogMatches[1]), 'Homepage should have at most 1 og:image');
        $this->assertLessThanOrEqual(1, count($twMatches[1]), 'Homepage should have at most 1 twitter:image');

        // Check og:type is website and twitter:card is summary_large_image
        $this->assertStringContainsString('property="og:type" content="website"', $content);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $content);

        // Compact redesigned footer & working newsletter form check
        $this->assertStringContainsString('class="footer-inner"', $content);
        $this->assertStringContainsString('class="footer-bottom"', $content);
        $this->assertStringNotContainsString('action="#"', $content);
    }

    public function test_article_uses_own_featured_image_and_not_category_banner(): void
    {
        $category = Category::where('slug', 'business')->first() ?? Category::first();
        $blog = Blog::where('category_id', $category->id)->where('is_published', true)->whereNotNull('featured_image')->first();

        if (!$blog) {
            $this->markTestSkipped('No published blog with featured image available.');
        }

        // Simulate Category having an SEO banner
        $categorySeo = SeoSetting::updateOrCreate(
            ['seoable_type' => get_class($category), 'seoable_id' => $category->id],
            [
                'meta_title' => 'Category Banner Title',
                'og_title' => 'Category Banner OG Title',
                'og_image' => 'uploads/seo/category_banner_override.webp',
                'schema_data' => [
                    'twitter_image' => 'uploads/seo/category_banner_tw.webp',
                ],
            ]
        );

        try {
            $response = $this->get($blog->publicUrl());
            $response->assertStatus(200);

            $content = $response->getContent();

            // Must NOT contain category banner
            $this->assertStringNotContainsString('category_banner_override.webp', $content);
            $this->assertStringNotContainsString('category_banner_tw.webp', $content);

            // og:type must be article
            $this->assertStringContainsString('property="og:type" content="article"', $content);

            // Exactly 1 og:image and 1 twitter:image
            preg_match_all('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $content, $ogMatches);
            preg_match_all('/<meta\s+name=["\']twitter:image["\']\s+content=["\']([^"\']+)["\']/i', $content, $twMatches);

            $this->assertCount(1, $ogMatches[1], 'Article must have exactly 1 og:image tag');
            $this->assertCount(1, $twMatches[1], 'Article must have exactly 1 twitter:image tag');

            // Must contain article featured image in og:image
            $this->assertStringContainsString(basename($blog->featured_image), $ogMatches[1][0]);
            $this->assertStringContainsString(basename($blog->featured_image), $twMatches[1][0]);
        } finally {
            $categorySeo->delete();
        }
    }

    public function test_core_public_routes_return_200_and_no_broken_links(): void
    {
        $routes = ['/blog', '/categories', '/search', '/sitemap'];

        $category = Category::where('is_active', true)->first();
        if ($category) {
            $routes[] = '/category/' . $category->slug;
        }

        $page = Page::where('is_published', true)->first();
        if ($page) {
            $routes[] = '/page/' . $page->slug;
        }

        foreach ($routes as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200);
            $html = $res->getContent();
            $this->assertStringNotContainsString('images/default.jpg', $html, "Broken default.jpg found on {$uri}");
            $this->assertStringNotContainsString('newsroom@millenniumnewsroom.test', $html, "Legacy test email found on {$uri}");
        }
    }

    public function test_newsletter_subscription_and_management_views(): void
    {
        $email = 'seo.audit.test.' . time() . '@example.com';

        try {
            $post = $this->postJson('/newsletter/subscribe', ['email' => $email]);
            $post->assertStatus(200)->assertJson(['success' => true]);

            $sub = NewsletterSubscriber::where('email', $email)->first();
            $this->assertNotNull($sub);

            $prefs = $this->get('/newsletter/preferences/' . $sub->unsubscribe_token);
            $prefs->assertStatus(200);
            $this->assertStringNotContainsString('newsroom@millenniumnewsroom.test', $prefs->getContent());
            $this->assertStringContainsString('class="footer-inner"', $prefs->getContent());

            $unsub = $this->get('/newsletter/unsubscribe/' . $sub->unsubscribe_token);
            $unsub->assertStatus(200);
        } finally {
            NewsletterSubscriber::where('email', $email)->delete();
        }
    }

    public function test_sitemap_and_robots_endpoints(): void
    {
        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200);
        $this->assertStringContainsString('Sitemap:', $robots->getContent());
        $this->assertStringContainsString('/sitemap.xml', $robots->getContent());
        $this->assertStringContainsString('/news-sitemap.xml', $robots->getContent());

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $xml = simplexml_load_string($sitemap->getContent());
        $this->assertNotFalse($xml, 'sitemap.xml must be valid XML');

        $newsSitemap = $this->get('/news-sitemap.xml');
        $newsSitemap->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $newsSitemap->headers->get('Content-Type'));
        $newsXml = simplexml_load_string($newsSitemap->getContent());
        $this->assertNotFalse($newsXml, 'news-sitemap.xml must be valid XML');

        $llms = $this->get('/llms.txt');
        $llms->assertStatus(200);
    }
}
