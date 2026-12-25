<?php

namespace App\Modules\ExternalService\Application\Services;

final class PayloadSanitizer
{
    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>|null
     */
    public function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $sensitive = ['password', 'token', 'access_token', 'authorization', 'secret', 'api_key'];

        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $sensitive, true)) {
                $payload[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $payload[$key] = $this->sanitize($value);
            }
        }

        return $payload;
    }
}
