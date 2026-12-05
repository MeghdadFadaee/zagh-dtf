<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class AndroidSmsGateway
{
    public function configured(): bool
    {
        return filled(config('services.android_sms_gateway.url')) && filled(config('services.android_sms_gateway.key'));
    }

    public function healthStatus(): int
    {
        return $this->request()->get('/api/v1/health')->status();
    }

    /** @return array{state: string, gateway_id: ?string} */
    public function send(string $recipient, string $message): array
    {
        if (! $this->configured()) {
            return ['state' => 'unconfigured', 'gateway_id' => null];
        }

        try {
            $response = $this->request()->post('/api/v1/sms/send', ['to' => $recipient, 'message' => $message]);
        } catch (ConnectionException) {
            return ['state' => 'uncertain', 'gateway_id' => null];
        }

        if ($response->status() !== 202) {
            return ['state' => $response->serverError() ? 'uncertain' : 'failed', 'gateway_id' => null];
        }

        $id = $response->json('data.id') ?? $response->json('id') ?? $response->json('data.message_id') ?? $response->json('message_id');

        return ['state' => 'accepted', 'gateway_id' => is_scalar($id) ? (string) $id : null];
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('services.android_sms_gateway.url'))
            ->withToken(config('services.android_sms_gateway.key'))
            ->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(7);
    }
}
