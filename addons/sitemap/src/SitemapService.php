<?php

namespace App\Addons\SiteMap;

use App\Addons\Page\Models\Page;
use App\Models\Store\Group;

class SitemapService
{
    public static function generate()
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>');
        foreach (self::getItems() as $item) {
            $item->asXML($xml);
        }
        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;

        return $dom->saveXML();
    }

    private static function getItems()
    {
        $items = [];
        if (setting('theme_home_enabled')) {
            $items[] = (new UrlSEO)->setUrl(route('home'))
                ->setFrequency(UrlSEO::WEEEKLY)
                ->setLastEdit(date('Y-m-d'))
                ->setPriority(0.8);
        }
        $items[] = (new UrlSEO)->setUrl(route('front.store.index'))
            ->setFrequency(UrlSEO::WEEEKLY)
            ->setLastEdit(date('Y-m-d'))
            ->setPriority(0.8);

        return array_merge(self::getPages(), array_merge($items, self::getGroups()));
    }

    private static function getGroups()
    {
        $groups = [];
        /** @var Group $group */
        foreach (Group::getAvailable()->get() as $group) {
            $groups[] = (new UrlSEO)->setUrl($group->route())
                ->setFrequency(UrlSEO::MONTHLY)
                ->setLastEdit($group->updated_at ? $group->updated_at->format('Y-m-d') : date('Y-m-d'))
                ->setPriority(0.8);
        }

        return $groups;
    }

    public static function getPages()
    {
        if (app('extension')->extensionIsEnabled('page')) {
            /** @var Page[] $pages */
            $pages = Page::getAvailable()->get();
            $items = [];
            foreach ($pages as $page) {
                $items[] = (new UrlSEO)->setUrl(route('page.show', $page->slug))
                    ->setFrequency(UrlSEO::MONTHLY)
                    ->setLastEdit($page->updated_at ? $page->updated_at->format('Y-m-d') : date('Y-m-d'))
                    ->setPriority(0.5);
            }

            return $items;
        }
    }
}
