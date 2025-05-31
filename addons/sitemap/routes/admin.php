<?php

Route::post('/sitemap/save', [\App\Addons\SiteMap\Controllers\SitemapController::class, 'save'])
    ->name('save');
