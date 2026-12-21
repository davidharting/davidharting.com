<?php

use Spatie\MarkdownResponse\Actions\GeneratesCacheKey;

return [
    'cache' => [
        // Keys ignore the viewer, so a cached admin page would be served to guests.
        'enabled' => false,
        'store' => env('MARKDOWN_RESPONSE_CACHE_STORE'),
        'ttl' => (int) env('MARKDOWN_RESPONSE_CACHE_TTL', 3600),
        'key_generator' => GeneratesCacheKey::class,
        'ignored_query_parameters' => [
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
            'gclid',
            'fbclid',
        ],
    ],
];
