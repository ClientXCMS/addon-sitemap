<?php

use App\Addons\SiteMap\Rules\ValidXML;
use App\Addons\SiteMap\SitemapService;

Route::get('/sitemap.xml', function () {
    $content = setting('sitemap_content');
    // A document stored before the content was checked is replaced by the generated one.
    if ($content == null || ! ValidXML::isSafeSitemap($content)) {
        $content = SitemapService::generate();
    }

    return response($content, 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'; sandbox",
    ]);
})->name('sitemap');
