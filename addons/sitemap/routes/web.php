<?php

use App\Addons\SiteMap\SitemapService;

Route::get('/sitemap.xml', function () {
    $content = setting('sitemap_content');
    if ($content == null) {
        $content = SitemapService::generate();
    }

    return response($content, 200, ['Content-Type' => 'application/xml']);
})->name('sitemap');
