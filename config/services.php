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

    'dialogflow' => [
        'project_id' => env('GOOGLE_CLOUD_PROJECT_ID'),
        'location' => env('GOOGLE_DIALOGFLOW_LOCATION', 'global'),
        'agent_id' => env('GOOGLE_DIALOGFLOW_AGENT_ID'),
        'language_code' => env('GOOGLE_DIALOGFLOW_LANGUAGE_CODE', 'en'),
        // Path to a service-account JSON key, used directly if set. Otherwise
        // ADC resolves via GOOGLE_APPLICATION_CREDENTIALS or the metadata server.
        'credentials_path' => env('GOOGLE_APPLICATION_CREDENTIALS'),

        // Optional second agent. When set, the chat switches to this agent for
        // sessions whose `mode` is "interview" (e.g. post-registration chat).
        // Falls back to the primary agent above if any of these is empty.
        'interview' => [
            'project_id' => env('GOOGLE_DIALOGFLOW_INTERVIEW_PROJECT_ID') ?: env('GOOGLE_CLOUD_PROJECT_ID'),
            'location' => env('GOOGLE_DIALOGFLOW_INTERVIEW_LOCATION') ?: env('GOOGLE_DIALOGFLOW_LOCATION', 'global'),
            'agent_id' => env('GOOGLE_DIALOGFLOW_INTERVIEW_AGENT_ID'),
            'language_code' => env('GOOGLE_DIALOGFLOW_INTERVIEW_LANGUAGE_CODE') ?: env('GOOGLE_DIALOGFLOW_LANGUAGE_CODE', 'en'),
            'credentials_path' => env('GOOGLE_DIALOGFLOW_INTERVIEW_CREDENTIALS_PATH') ?: env('GOOGLE_APPLICATION_CREDENTIALS'),
        ],
    ],

    // Reserved for a future Gemini integration; nothing in the app reads these yet.
    'gemini' => [
        'api_key' => env('GOOGLE_GEMINI_API_KEY'),
        'model' => env('GOOGLE_GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => (int) env('GOOGLE_GEMINI_TIMEOUT_SECONDS', 90),
    ],

];
