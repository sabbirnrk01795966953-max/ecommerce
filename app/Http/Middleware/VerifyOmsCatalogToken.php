<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\OmsCatalogCredentials;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyOmsCatalogToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->secure()) {
            return response()->json(['success' => false, 'message' => 'HTTPS is required.'], 403);
        }

        $enabledValue = Setting::getValue('oms_catalog_enabled');
        $enabled = $enabledValue === null
            ? app(OmsCatalogCredentials::class)->hasToken()
            : Setting::isEnabled('oms_catalog_enabled');

        if (! $enabled) {
            return response()->json(['success' => false, 'message' => 'OMS Catalog API is disabled.'], 503);
        }

        $expected = app(OmsCatalogCredentials::class)->token();
        $provided = (string) $request->header('X-OMS-Token', '');

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        return $next($request);
    }
}
