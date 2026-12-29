<?php

// This config file keeps the settings for this part of the app.

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'charity_magic_links' => [
        'allowed_domains' => array_values(array_filter(array_map(
            static fn (string $domain): string => mb_strtolower(trim($domain)),
            explode(',', (string) env('CHARITY_ALLOWED_EMAIL_DOMAINS', '')),
        ))),
    ],

    'charity' => [
        'participants_url' => 'https://82393.afasinsite.nl/hrm-a-z/lief-en-leed',
        'show_cms_contributions' => env('CHARITY_SHOW_CMS_CONTRIBUTIONS', false),
        'auto_approve_service_milestones' => env('CHARITY_AUTO_APPROVE_SERVICE_MILESTONES', false),
    ],

    'mailjet' => [
        'key' => env('MAILJET_APIKEY'),
        'secret' => env('MAILJET_APISECRET'),
    ],
];
