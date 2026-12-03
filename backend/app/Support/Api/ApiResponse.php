<?php

declare(strict_types=1);

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'Request completed successfully.', int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data, ...$extra], $status);
    }

    public static function resource(JsonResource $resource, string $message, int $status = 200): JsonResponse
    {
        $request = request();
        $resolved = $resource->resolve($request);
        $raw = $resource->resource;

        if ($raw instanceof LengthAwarePaginator) {
            return self::success($resolved, $message, $status, [
                'meta' => [
                    'current_page' => $raw->currentPage(),
                    'last_page' => $raw->lastPage(),
                    'per_page' => $raw->perPage(),
                    'total' => $raw->total(),
                ],
                'links' => [
                    'first' => $raw->url(1),
                    'last' => $raw->url($raw->lastPage()),
                    'prev' => $raw->previousPageUrl(),
                    'next' => $raw->nextPageUrl(),
                ],
            ]);
        }

        return self::success($resolved, $message, $status);
    }

    public static function error(string $message, ApiErrorCode|string $code, int $status, array $errors = []): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message, 'code' => $code instanceof ApiErrorCode ? $code->value : $code];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }
}
