<?php

namespace App\Addons\SiteMap;

use App\Addons\SiteMap\Controllers\SitemapController;
use App\Extensions\BaseAddonServiceProvider;
use App\Models\Admin\Permission;

class SiteMapServiceProvider extends BaseAddonServiceProvider
{
    protected string $uuid = 'sitemap';

    protected function adminPermission(): string
    {
        return Permission::MANAGE_PERSONALIZATION;
    }

    public function boot()
    {
        $setting = $this->app['settings'];
        $setting->addCardItem('personalization', 'sitemap', 'sitemap::admin.title', 'sitemap::admin.description', 'bi bi-compass', [SitemapController::class, 'settings'], Permission::MANAGE_PERSONALIZATION);
        $this->loadViews();
        $this->loadTranslations();

        \Route::middleware(['web', 'admin'])
            ->prefix(admin_prefix('settings/extensions'))
            ->name('admin.'.$this->uuid.'.')
            ->group(function () {
                require addon_path($this->uuid, 'routes/admin.php');
            });
        \Route::middleware('web')
            ->name('sitemap')
            ->group(function () {
                require addon_path($this->uuid, 'routes/web.php');
            });
    }
}
