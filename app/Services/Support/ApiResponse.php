<?php

namespace App\Services\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public const OMIT = "\0__API_RESPONSE_OMIT__\0";

    public static function success(
        string $message = 'Berhasil.',
        mixed $data = self::OMIT,
        mixed $meta = self::OMIT,
        int $status = 200
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== self::OMIT) {
            $payload['data'] = $data;
        }

        if ($meta !== self::OMIT) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * @param array<int, array{field: string, message: string}> $errors
     */
    public static function error(
        int $status = 500,
        string $message = 'Terjadi kesalahan pada server.',
        array $errors = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $payload['errors'] = array_values($errors);
        }

        return response()->json($payload, $status);
    }
}
