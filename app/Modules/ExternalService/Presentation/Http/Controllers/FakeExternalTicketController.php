<?php

namespace App\Modules\ExternalService\Presentation\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FakeExternalTicketController
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless((bool) config('external_service.fake_endpoint_enabled'), 404);

        $mode = strtolower((string) ($request->header('X-Fake-External-Mode') ?: config('external_service.fake_mode')));
        $idempotencyKey = (string) $request->header('Idempotency-Key', '');

        if ($mode === 'random') {
            $mode = random_int(0, 1) === 1 ? 'success' : 'http_500';
        }

        if ($idempotencyKey !== '') {
            $cached = Cache::get('fake-external:'.$idempotencyKey);

            if (is_array($cached)) {
                return response()->json($cached['body'], $cached['status']);
            }
        }

        if ($mode === 'timeout') {
            throw new ConnectionException('Connection timed out.');
        }

        if ($mode === 'connection') {
            throw new ConnectionException('Connection refused.');
        }

        if ($mode === 'http_500' || $mode === 'failure') {
            return response()->json([
                'success' => false,
                'message' => 'Simulated external service failure.',
            ], 500);
        }

        $body = [
            'success' => true,
            'reference' => 'EXT-'.Str::upper(Str::random(10)),
            'ticket_id' => $request->integer('ticket_id'),
        ];

        if ($idempotencyKey !== '') {
            Cache::put('fake-external:'.$idempotencyKey, ['status' => 200, 'body' => $body], now()->addDay());
        }

        return response()->json($body);
    }
}
