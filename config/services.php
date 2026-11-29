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

    // Form messages from the Visit store page → the shop's WhatsApp (see App\Support\WhatsApp).
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'template' => env('WHATSAPP_TEMPLATE'),          // e.g. new_inquiry with 5 variables: topic, name, phone, laptop, message
        'template_lang' => env('WHATSAPP_TEMPLATE_LANG', 'en'),
        'version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'to' => env('WHATSAPP_NOTIFY_TO'),               // defaults to the WhatsApp number in Store settings
    ],

    'callmebot' => [
        'apikey' => env('CALLMEBOT_APIKEY'),
    ],

];
