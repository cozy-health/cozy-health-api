<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Laravel counts every `throttle:n,m` route of one person together, so ordinary
 * use could use up the small allowance of an unrelated action. Count each apart.
 */
class ThrottlePerRoute extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $route = $request->route();

        return sha1(parent::resolveRequestSignature($request).'|'.$request->method().'|'.($route?->uri() ?? ''));
    }
}
