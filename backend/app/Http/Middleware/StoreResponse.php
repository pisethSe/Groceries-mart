<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Share Laravel form actions between web clients and the Next storefront.
class StoreResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (! $response instanceof RedirectResponse) {
            return $response;
        }
        $error = session()->pull('error');

        return response()->json([
            'message' => $error ?? session()->pull('success'),
            'redirect' => parse_url($response->getTargetUrl(), PHP_URL_PATH) ?: '/',
        ], $error ? 422 : 200);
    }
}
