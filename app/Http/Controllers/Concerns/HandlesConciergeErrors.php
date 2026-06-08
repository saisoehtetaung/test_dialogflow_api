<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

trait HandlesConciergeErrors
{
    protected function conciergeErrorResponse(RuntimeException $e): JsonResponse
    {
        $message = $e->getMessage();
        $status = str_contains($message, 'not configured') || str_contains($message, 'access token')
            ? 500
            : (str_contains($message, 'no text response') ? 422 : 502);

        if (str_contains(strtolower($message), 'timed out')) {
            $status = 504;
        }

        return response()->json(['message' => $e->getMessage()], $status);
    }

    protected function unexpectedErrorResponse(Throwable $e): JsonResponse
    {
        report($e);

        return response()->json([
            'message' => config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
        ], 500);
    }
}
