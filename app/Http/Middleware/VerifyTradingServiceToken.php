<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyTradingServiceToken
{
    public function handle(Request $request, Closure $next)
    {
        $expected = env('TRADING_PLATFORM_CRM_BEARER_TOKEN');
        $authorization = $request->header('Authorization');

        if (!$expected || !$authorization || !hash_equals('Bearer '.$expected, $authorization)) {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Invalid trading service credentials',
                ],
            ], 401);
        }

        return $next($request);
    }
}
