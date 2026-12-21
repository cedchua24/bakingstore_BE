<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAccountingIntegrationKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = trim((string) config('services.accounting.integration_key'));
        $providedKey = trim((string) $request->header('X-Accounting-Integration-Key'));

        if ($configuredKey === '' || $providedKey === '' || ! hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'message' => 'The Accounting integration credentials are invalid.',
            ], 401);
        }

        return $next($request);
    }
}
