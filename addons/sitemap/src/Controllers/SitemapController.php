<?php

namespace App\Addons\SiteMap\Controllers;

use App\Addons\SiteMap\Rules\ValidXML;
use App\Addons\SiteMap\SitemapService;
use App\Http\Controllers\Controller;
use App\Models\Admin\Permission;
use App\Models\Admin\Setting;
use Illuminate\Http\Request;

class SitemapController extends Controller
{
    public function settings()
    {
        staff_aborts_permission(Permission::MANAGE_PERSONALIZATION);

        $content = setting('sitemap_content', SitemapService::generate());

        return view('sitemap_admin::settings', compact('content'));
    }

    public function save(Request $request)
    {
        staff_aborts_permission(Permission::MANAGE_PERSONALIZATION);

        $validated = $request->validate([
            'content' => ['nullable', 'string', new ValidXML],
            'regenerate' => ['nullable'],
        ]);
        if (array_key_exists('regenerate', $validated)) {
            $validated['content'] = SitemapService::generate();
        }
        Setting::updateSettings([
            'sitemap_content' => $validated['content'],
        ]);

        return back()->with('success', __('sitemap::admin.success'));
    }
}
