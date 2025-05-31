<?php

namespace App\Addons\SiteMap;

class UrlSEO
{
    private string $url;

    private ?string $lastEdit = null;

    private string $frequency = 'none';

    private float $priority = 0.8;

    const WEEEKLY = 'weekly';

    const MONTHLY = 'monthly';

    const ALWAYS = 'always';

    const HOURLY = 'hourly';

    const DAILY = 'daily';

    const NEVER = 'never';

    const YEARLY = 'yearly';

    public function setPriority(float $priority): UrlSEO
    {
        $this->priority = $priority;

        return $this;
    }

    public function asXML(\SimpleXMLElement $element)
    {

        $url = $element->addChild('url');
        $url->addChild('loc', $this->url);
        if ($this->lastEdit != null) {
            $url->addChild('lastmod', $this->lastEdit);
        }
        if ($this->frequency != 'none') {
            $url->addChild('changefreq', $this->frequency);
        }
        $url->addChild('priority', $this->priority);
    }

    public function setUrl(string $url): UrlSEO
    {
        $this->url = $url;

        return $this;
    }

    /**
     * @param  string|\DateTime  $lastEdit
     */
    public function setLastEdit($lastEdit): UrlSEO
    {
        $this->lastEdit = is_string($lastEdit) ? $lastEdit : $lastEdit->format('Y-m-d');

        return $this;
    }

    public function setFrequency(string $frequency): UrlSEO
    {
        $this->frequency = $frequency;

        return $this;
    }
}
