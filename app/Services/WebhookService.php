<?php

namespace App\Services;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;

class WebhookService
{
    public function dispatch(string $event, array $payload): int
    {
        $hooks = Webhook::where('is_active', true)->get()
            ->filter(function (Webhook $hook) use ($event) {
                $events = $hook->events ?? [];
                return in_array('*', $events, true) || in_array($event, $events, true);
            });

        $delivered = 0;
        $body = json_encode(['event' => $event, 'timestamp' => now()->toIso8601String(), 'data' => $payload]);

        foreach ($hooks as $hook) {
            $sig = hash_hmac('sha256', (string) $body, (string) $hook->secret);
            try {
                Http::timeout(5)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Docsys-Event' => $event,
                        'X-Docsys-Signature' => $sig,
                    ])
                    ->withBody((string) $body, 'application/json')
                    ->post($hook->url);
                $delivered++;
            } catch (\Throwable) {
                // Swallow delivery error to avoid blocking core DMS flows.
            }
        }

        return $delivered;
    }
}
