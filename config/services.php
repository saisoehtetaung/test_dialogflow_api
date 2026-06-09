<?php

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

    'google_gemini' => [
        'api_key' => env('GOOGLE_GEMINI_API_KEY'),
        'model' => env('GOOGLE_GEMINI_MODEL', 'gemini-1.5-flash'),
        'timeout_seconds' => (int) env('GOOGLE_GEMINI_TIMEOUT_SECONDS', 60),
    ],

    'google_dialogflow' => [
        'project_id' => env('GOOGLE_CLOUD_PROJECT_ID'),
        'quota_project' => env('GOOGLE_CLOUD_QUOTA_PROJECT', env('GOOGLE_CLOUD_PROJECT_ID')),
        'location' => env('GOOGLE_DIALOGFLOW_LOCATION', 'global'),
        'agent_id' => env('GOOGLE_DIALOGFLOW_AGENT_ID'),
        'language_code' => env('GOOGLE_DIALOGFLOW_LANGUAGE_CODE', 'en'),
        'tool_secret' => env('DIALOGFLOW_TOOL_SECRET'),
        'playbook_id' => env('GOOGLE_DIALOGFLOW_PLAYBOOK_ID'),
        'timeout_seconds' => (int) env('GOOGLE_DIALOGFLOW_TIMEOUT_SECONDS', 90),
    ],

];
