<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class SafeLogger
{
    /**
     * Log a message across fallback channels so log permission errors never abort execution.
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        $channels = ['daily', 'single', 'errorlog'];
        $channelErrors = [];

        foreach ($channels as $channel) {
            try {
                $payload = $channelErrors === []
                    ? $context
                    : array_merge($context, ['log_fallback_errors' => $channelErrors]);

                Log::channel($channel)->{$level}($message, $payload);

                return;
            } catch (\Throwable $e) {
                $channelErrors[$channel] = $e->getMessage();
            }
        }

        $payload = $channelErrors === []
            ? $context
            : array_merge($context, ['log_fallback_errors' => $channelErrors]);

        @error_log(sprintf(
            '[%s] %s %s',
            strtoupper($level),
            $message,
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}'
        ));
    }
}
