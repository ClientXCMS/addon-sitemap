<?php

/*
 * Sitemap addon: only a real sitemap can be stored and served.
 */

use App\Addons\SiteMap\Rules\ValidXML;
use App\Addons\SiteMap\SiteMapServiceProvider;
use App\Extensions\ExtensionManager;
use App\Models\Admin\Setting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitemapContentTest extends TestCase
{
    use RefreshDatabase;

    private const SAVE = '/admin/settings/extensions/sitemap/save';

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        ExtensionManager::writeExtensionJson([
            'addons' => [[
                'uuid' => 'sitemap',
                'version' => '1.1',
                'type' => 'addon',
                'installed' => true,
                'enabled' => true,
                'api' => ['providers' => [['provider' => SiteMapServiceProvider::class]]],
            ]],
        ]);
        $app['settings']->addCard('personalization', 'admin.settings.personalization.title', 'admin.settings.personalization.description', 3);
        $app['extension']->autoload($app);
        $app['router']->getRoutes()->refreshNameLookups();

        return $app;
    }

    protected function tearDown(): void
    {
        ExtensionManager::writeExtensionJson([]);
        parent::tearDown();
    }

    private const URLSET = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://shop.test/</loc><lastmod>2026-01-01</lastmod><priority>0.8</priority></url></urlset>';

    private const HREFLANG = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"><url><loc>https://shop.test/en</loc><xhtml:link rel="alternate" hreflang="fr" href="https://shop.test/fr"/><image:image><image:loc>https://shop.test/a.png</image:loc></image:image><video:video><video:title>t</video:title></video:video><news:news><news:title>n</news:title></news:news></url></urlset>';

    private const INDEX = '<?xml version="1.0"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://shop.test/sitemap-1.xml</loc></sitemap></sitemapindex>';

    public static function sitemaps(): array
    {
        return ['urlset' => [self::URLSET], 'hreflang, image, video and news' => [self::HREFLANG], 'index' => [self::INDEX]];
    }

    public static function documentsThatRunScripts(): array
    {
        $script = '<script>fetch("/admin/staffs/create")</script>';

        return [
            'xhtml page' => ['<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml"><body>'.$script.'</body></html>'],
            'xhtml inside a sitemap' => ['<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://a.test/</loc><html xmlns="http://www.w3.org/1999/xhtml"><body>'.$script.'</body></html></url></urlset>'],
            'xhtml script in a sitemap' => ['<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:h="http://www.w3.org/1999/xhtml"><url><loc>https://a.test/</loc><h:script>alert(1)</h:script></url></urlset>'],
            'svg' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'stylesheet' => ['<?xml version="1.0"?><?xml-stylesheet type="text/xsl" href="https://evil.test/x.xsl"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>'],
            'xslt' => ['<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"><xsl:template match="/"><x/></xsl:template></xsl:stylesheet>'],
            'no namespace' => ['<urlset><url><loc>https://a.test/</loc></url></urlset>'],
            'doctype' => ['<!DOCTYPE urlset [<!ENTITY x "y">]><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>&x;</loc></url></urlset>'],
            'not xml' => ['<urlset><url>'],
            'plain text' => ['hello'],
        ];
    }

    #[DataProvider('documentsThatRunScripts')]
    public function test_a_document_that_a_browser_would_run_or_transform_is_refused(string $xml): void
    {
        $this->assertFalse(ValidXML::isSafeSitemap($xml));
        $this->performAdminAction('POST', self::SAVE, ['content' => $xml], ['admin.manage_personalization'])->assertInvalid('content');
        $this->assertNull(Setting::where('name', 'sitemap_content')->value('value'));
    }

    #[DataProvider('sitemaps')]
    public function test_a_real_sitemap_is_saved_and_served(string $xml): void
    {
        $this->performAdminAction('POST', self::SAVE, ['content' => $xml], ['admin.manage_personalization'])->assertValid()->assertSessionHas('success');

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertSame($xml, $response->getContent());
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString("default-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_a_document_stored_before_the_check_is_not_served(): void
    {
        $script = '<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml"><body><script>alert(1)</script></body></html>';
        Setting::updateSettings(['sitemap_content' => $script]);

        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringNotContainsString('script', $response->getContent());
        $this->assertTrue(ValidXML::isSafeSitemap($response->getContent()));
        $this->assertStringContainsString("default-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_the_generated_sitemap_is_valid_and_an_empty_content_regenerates_it(): void
    {
        $this->performAdminAction('POST', self::SAVE, ['content' => null], ['admin.manage_personalization'])->assertValid();

        $this->assertTrue(ValidXML::isSafeSitemap($this->get('/sitemap.xml')->assertOk()->getContent()));
    }
}
