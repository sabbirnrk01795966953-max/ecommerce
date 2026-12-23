<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;

class OmsCatalogAudit
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $status = $e instanceof ValidationException ? 422
                : ($e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500);
            $this->write($request, $status, false);
            throw $e;
        }

        $status = $response->getStatusCode();
        $this->write($request, $status, $status >= 200 && $status < 300);
        return $response;
    }

    private function write(Request $request, int $status, bool $success): void
    {
        try {
            // Never store request bodies, signed URLs, HTTP headers, or credentials.
            $action = $request->method().' '.preg_replace('#/[A-Za-z0-9._%~-]+(?=/stock$|/unpublish$)#', '/{sku}', $request->path());
            $action = substr($action, 0, 80);
            $sku = (string) ($request->route('sku') ?? '');
            DB::table('oms_catalog_logs')->insert([
                'action' => $action,
                'sku' => $sku === '' ? null : substr($sku, 0, 255),
                'http_status' => $status,
                'success' => $success,
                'message' => $success ? 'Request completed' : match ($status) {
                    400 => 'Malformed request',
                    404 => 'Requested resource was not found',
                    409 => 'SKU, product link, or slug conflict',
                    422 => 'Validation or taxonomy rejected',
                    429 => 'Rate limit reached',
                    default => 'Request failed (HTTP '.$status.')',
                },
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($success && ! str_ends_with($request->path(), '/ping')) {
                Setting::setValue('oms_catalog_last_sync_at', now()->toIso8601String());
            }
            Setting::setValue('oms_catalog_connection_status', $success ? 'connected' : 'error');
        } catch (\Throwable) {
            // Audit outage should never interrupt an order or catalog request.
        }
    }
}
