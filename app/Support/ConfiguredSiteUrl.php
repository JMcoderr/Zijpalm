<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use LogicException;

class ConfiguredSiteUrl
{
    public static function generator(): UrlGenerator
    {
        $origin = config('app.url');
        $parts = is_string($origin) ? parse_url($origin) : false;

        if (! $parts || empty($parts['host']) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new LogicException('APP_URL must be an absolute site URL for external links.');
        }

        // Email and payment links must never inherit the origin of the incoming request.
        $urls = clone app(UrlGenerator::class);
        $urls->setRequest(Request::create($origin));
        $urls->useOrigin($origin);
        $urls->forceScheme($parts['scheme']);

        return $urls;
    }
}
