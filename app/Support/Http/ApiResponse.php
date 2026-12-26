<?php

namespace App\Support\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Operation completed successfully.',
        int $status = Response::HTTP_OK,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => self::resolveData($data),
            'errors' => null,
        ], $status);
    }

    public static function created(
        mixed $data = null,
        string $message = 'Resource created successfully.'
    ): JsonResponse {
        return self::success(
            data: $data,
            message: $message,
            status: Response::HTTP_CREATED
        );
    }

    public static function accepted(
        mixed $data = null,
        string $message = 'Request accepted for processing.'
    ): JsonResponse {
        return self::success(
            data: $data,
            message: $message,
            status: Response::HTTP_ACCEPTED
        );
    }

    public static function error(
        string $message = 'Operation failed.',
        mixed $errors = null,
        int $status = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }

    public static function noContent(): Response
    {
        return response()->noContent();
    }

    private static function resolveData(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve(request());
        }

        return $data;
    }
}
