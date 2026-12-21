<?php

use Spatie\MarkdownResponse\Actions\DetectsMarkdownRequest;
use Spatie\MarkdownResponse\Actions\GeneratesCacheKey;
use Spatie\MarkdownResponse\Postprocessors\CollapseBlankLinesPostprocessor;
use Spatie\MarkdownResponse\Postprocessors\RemoveHtmlTagsPostprocessor;
use Spatie\MarkdownResponse\Preprocessors\RemoveScriptsAndStylesPreprocessor;

return [
    'enabled' => env('MARKDOWN_RESPONSE_ENABLED', true),
    'driver' => env('MARKDOWN_RESPONSE_DRIVER', 'league'),
    'detection' => [
        'detector' => DetectsMarkdownRequest::class,
        'detect_via_accept_header' => true,
        'detect_via_md_suffix' => true,
        'detect_via_user_agents' => [
            'ClaudeBot',
            'Claude-Web',
            'Anthropic',
            'PerplexityBot',
            'Bytespider',
            'Google-Extended',
        ],
    ],
    'preprocessors' => [
        RemoveScriptsAndStylesPreprocessor::class,
    ],
    'postprocessors' => [
        RemoveHtmlTagsPostprocessor::class,
        CollapseBlankLinesPostprocessor::class,
    ],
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
    'content_signals' => [
        'ai-train' => 'disallow',
        'ai-input' => 'allow',
        'search' => 'allow',
    ],
    'driver_options' => [
        'league' => [
            'options' => [
                'strip_tags' => true,
                'hard_break' => true,
            ],
        ],
        'cloudflare' => [
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
            'api_token' => env('CLOUDFLARE_API_TOKEN'),
        ],
    ],
];
