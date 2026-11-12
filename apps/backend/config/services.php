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

    'preset' => [
        'api_token' => env('PRESET_API_TOKEN', '3e091874-b3e5-4344-a788-661159173518'),
        'api_secret' => env('PRESET_API_SECRET', '5086ff4be99987b786eb343f6ca7d52f6b075bfb7940bb2145fba4344fe115aa'),
        'team_id' => env('PRESET_TEAM_ID', 'b554c669'),
        'workspace_id' => env('PRESET_WORKSPACE_ID', 'e393148c'),
        'superset_domain' => env('PRESET_SUPERSET_DOMAIN', 'https://e393148c.us2a.app.preset.io'),
    ],

];
