<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Google OAuth (customer portal sign-in). The redirect URI is built per locale at runtime
    | (/{locale}/dash/auth/google/callback); every locale's URL must be whitelisted in Google Cloud Console.
    */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    /*
    | SOFTEL CRM customer portal API (server-to-server only; never exposed to browsers).
    */
    'crm' => [
        'base_url' => env('CRM_API_URL'),
        'key' => env('CRM_API_KEY'),
        'timeout' => (int) env('CRM_API_TIMEOUT', 10),
        // Public marketing catalogue (no key). Defaults to the portal URL with /api/public/v1.
        'public_url' => env('CRM_PUBLIC_API_URL'),
        'media_url' => env('CRM_MEDIA_URL'),
        'public_cache_ttl' => (int) env('CRM_PUBLIC_CACHE_TTL', 3600),
        // News is time-sensitive (maintenance notices): cache it far shorter than the catalogue.
        'news_cache_ttl' => (int) env('CRM_NEWS_CACHE_TTL', 120),
    ],

    // Public download link for the Parent App (فضاء الولي) Android APK. Empty = "coming soon".
    'parentapp' => [
        'apk_url' => env('PARENT_APP_APK_URL'),
    ],

];
