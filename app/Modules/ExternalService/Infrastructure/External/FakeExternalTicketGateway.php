<?php

namespace App\Modules\ExternalService\Infrastructure\External;

use App\Modules\ExternalService\Application\DTOs\ExternalTicketPayload;
use App\Modules\ExternalService\Application\DTOs\ExternalTicketResponse;
use App\Modules\ExternalService\Domain\Contracts\ExternalTicketGatewayInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class FakeExternalTicketGateway implements ExternalTicketGatewayInterface
{
    public function send(ExternalTicketPayload $payload, string $idempotencyKey): ExternalTicketResponse
    {
        try {
            $response = Http::connectTimeout((int) config('external_service.connect_timeout'))
                ->timeout((int) config('external_service.timeout'))
                ->acceptJson()
                ->withHeaders([
                    'Idempotency-Key' => $idempotencyKey,
                    'X-Fake-External-Mode' => (string) config('external_service.fake_mode'),
                ])
                ->post((string) config('external_service.url'), $payload->toArray());
        } catch (ConnectionException $exception) {
            return ExternalTicketResponse::transportFailure($this->sanitize($exception->getMessage()));
        } catch (Throwable $exception) {
            return ExternalTicketResponse::transportFailure($this->sanitize($exception->getMessage()));
        }

        $body = $response->json();
        $normalizedBody = is_array($body) ? $body : ['raw' => $response->body()];

        if ($response->successful()) {
            return ExternalTicketResponse::success(
                $response->status(),
                $normalizedBody,
                isset($normalizedBody['reference']) ? (string) $normalizedBody['reference'] : null,
            );
        }

        return ExternalTicketResponse::httpFailure(
            $response->status(),
            $normalizedBody,
            'External service returned HTTP '.$response->status().'.',
        );
    }

    private function sanitize(string $message): string
    {
        return preg_replace('/(token|authorization|password|secret)=([^&\s]+)/i', '$1=[redacted]', $message) ?? $message;
    }
}
