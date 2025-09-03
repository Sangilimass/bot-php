<?php
// File: src/Laravel/app/Services/AffiliateLinkBuilder.php
namespace App\Services;

class AffiliateLinkBuilder
{
    public function __construct(
        private readonly string $affiliateTag
    ) {}

    public function build(string $url): string
    {
        $parsed = parse_url($url);
        $query = [];

        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $query);
        }

        $query['tag'] = $this->affiliateTag;

        $newUrl = ($parsed['scheme'] ?? 'https') . '://' . 
                 ($parsed['host'] ?? '') . 
                 ($parsed['path'] ?? '');

        $newQuery = http_build_query($query);
        if ($newQuery) {
            $newUrl .= '?' . $newQuery;
        }

        return $newUrl;
    }
}