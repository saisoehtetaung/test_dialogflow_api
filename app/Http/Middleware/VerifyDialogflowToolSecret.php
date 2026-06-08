<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyDialogflowToolSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('services.google_dialogflow.tool_secret');

        if (empty($expected)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dialogflow tool secret is not configured.',
            ], 503);
        }

        $provided = $request->header('X-Dialogflow-Tool-Secret');

        if (! is_string($provided) || ! hash_equals($expected, $provided)) {
            logger()->warning('Dialogflow tool unauthorized', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 401);
        }

        logger()->info('Dialogflow tool auth ok', [
            'method' => $request->method(),
            'path' => $request->path(),
            'query' => $request->query(),
        ]);

        return $next($request);
    }
}
