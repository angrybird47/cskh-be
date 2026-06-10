<?php

namespace App\Support;

use App\Support\Constants\ApiErrorCode;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(array $data = [], int $status = 200): JsonResponse
    {
        return response()->json($data, $status);
    }

    public static function message(string $message, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'message' => $message,
        ], $extra), $status);
    }

    public static function error(string $message, string $code, int $status): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
        ], $status);
    }

    public static function validation(
        array $errors,
        string $message = 'Dữ liệu không hợp lệ.',
        int $status = 422
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'code' => ApiErrorCode::VALIDATION_ERROR,
            'errors' => $errors,
        ], $status);
    }
}
