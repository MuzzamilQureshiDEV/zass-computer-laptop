<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a WhatsApp message to the shop's own number.
 *
 * Uses whichever service has its keys set (see DEPLOY.md):
 *   1. WhatsApp Cloud API (Meta) — WHATSAPP_TOKEN + WHATSAPP_PHONE_NUMBER_ID
 *   2. CallMeBot                — CALLMEBOT_APIKEY
 * Returns the service used, or null if none is set up or sending failed.
 */
class WhatsApp
{
    public static function configured(): bool
    {
        return (bool) (config('services.whatsapp.token') && config('services.whatsapp.phone_number_id'))
            || (bool) config('services.callmebot.apikey');
    }

    /** @param  array<string,string>  $fields  label => value, shown as lines (and as template variables, in order) */
    public static function notifyShop(string $title, array $fields): ?string
    {
        $to = preg_replace('/\D/', '', (string) (config('services.whatsapp.to') ?: Settings::get('whatsapp')));
        $text = "*{$title}*\n\n".collect($fields)->map(fn ($v, $k) => "*{$k}:* {$v}")->implode("\n");

        try {
            if (config('services.whatsapp.token') && config('services.whatsapp.phone_number_id')) {
                return self::cloud($to, $text, array_values($fields)) ? 'whatsapp_cloud' : null;
            }
            if ($key = config('services.callmebot.apikey')) {
                $res = Http::timeout(10)->get('https://api.callmebot.com/whatsapp.php', ['phone' => '+'.$to, 'text' => $text, 'apikey' => $key]);

                return $res->successful() && ! str_contains(strtolower($res->body()), 'error') ? 'callmebot' : self::fail('callmebot', $res->body());
            }
        } catch (\Throwable $e) {
            return self::fail('exception', $e->getMessage());
        }

        return null;
    }

    private static function cloud(string $to, string $text, array $values): bool
    {
        $url = 'https://graph.facebook.com/'.config('services.whatsapp.version').'/'.config('services.whatsapp.phone_number_id').'/messages';
        $template = config('services.whatsapp.template');

        // Messages the business starts need an approved template; plain text only works within
        // 24 hours of the shop number last messaging the business number.
        $payload = $template
            ? ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template', 'template' => [
                'name' => $template,
                'language' => ['code' => config('services.whatsapp.template_lang')],
                'components' => [['type' => 'body', 'parameters' => array_map(
                    // Template variables can't contain new lines, tabs or long runs of spaces.
                    fn ($v) => ['type' => 'text', 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', (string) $v)) ?: '—', 0, 900)],
                    $values,
                )]],
            ]]
            : ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => $text]];

        $res = Http::timeout(10)->withToken(config('services.whatsapp.token'))->post($url, $payload);

        return $res->successful() ?: (bool) self::fail('whatsapp_cloud', $res->body());
    }

    private static function fail(string $via, string $why): null
    {
        Log::warning("WhatsApp notify via {$via} failed: ".mb_substr($why, 0, 500));

        return null;
    }
}
