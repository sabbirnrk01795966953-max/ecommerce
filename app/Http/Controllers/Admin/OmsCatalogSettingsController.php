<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\OmsCatalogCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class OmsCatalogSettingsController extends Controller
{
    public function index(OmsCatalogCredentials $credentials)
    {
        $token = $credentials->token();
        $logs = DB::table('oms_catalog_logs')->orderByDesc('id')->limit(50)->get();
        $settings = [
            'enabled' => Setting::isEnabled('oms_catalog_enabled', $token !== ''),
            'base_url' => (string) Setting::getValue('oms_catalog_base_url', config('app.url')),
            'mode' => (string) Setting::getValue('oms_catalog_mode', config('oms_catalog.mode', 'SUBCATEGORY')),
            'rate_limit' => (int) Setting::getValue('oms_catalog_rate_limit', config('oms_catalog.rate_limit', 120)),
            'media_hosts' => (string) Setting::getValue('oms_catalog_media_hosts', ''),
            'last_sync' => (string) Setting::getValue('oms_catalog_last_sync_at', ''),
            'connection' => (string) Setting::getValue('oms_catalog_connection_status', 'not tested'),
        ];

        return response()
            ->view('admin.settings.oms-catalog', compact('token', 'logs', 'settings'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'base_url' => ['required', 'url:http,https', 'max:500'],
            'mode' => ['required', Rule::in(['SUBCATEGORY', 'COLLECTION'])],
            'rate_limit' => ['required', 'integer', 'min:10', 'max:1200'],
            'media_hosts' => ['nullable', 'string', 'max:3000'],
        ]);

        $base = rtrim(trim($data['base_url']), '/');
        $expectedHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if (strtolower((string) parse_url($base, PHP_URL_HOST)) !== $expectedHost
            || (app()->environment('production') && parse_url($base, PHP_URL_SCHEME) !== 'https')) {
            return back()->withErrors(['base_url' => 'Base URL must use this storefront host and HTTPS in production.']);
        }

        // An allowlist entry must be an exact DNS hostname, not a URL or wildcard.
        $hosts = array_unique(array_filter(array_map('trim', preg_split('/[,\\s]+/', (string) ($data['media_hosts'] ?? '')) ?: [])));
        foreach ($hosts as $host) {
            if (! preg_match('/^(?=.{1,253}$)[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])$/', $host)
                || filter_var($host, FILTER_VALIDATE_IP)) {
                return back()->withErrors(['media_hosts' => 'Use exact approved media DNS hostnames only, separated by commas.']);
            }
        }

        Setting::setValue('oms_catalog_enabled', $request->boolean('enabled'));
        Setting::setValue('oms_catalog_base_url', $base);
        Setting::setValue('oms_catalog_mode', $data['mode']);
        Setting::setValue('oms_catalog_rate_limit', $data['rate_limit']);
        Setting::setValue('oms_catalog_media_hosts', implode(',', $hosts));

        return back()->with('success', 'OMS Catalog API settings saved.');
    }

    public function token(Request $request, OmsCatalogCredentials $credentials)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['generate', 'regenerate', 'revoke'])]])['action'];

        if ($action === 'revoke') {
            $credentials->revoke();
            return back()->with('success', 'Catalog token revoked and API disabled.');
        }

        if ($action === 'generate' && $credentials->hasToken()) {
            return back()->withErrors(['token' => 'Token exists. Use Regenerate to rotate it.']);
        }

        $credentials->generate();
        return back()->with('success', 'New token generated. Copy it now and update the OMS connection.');
    }

    public function test(Request $request, OmsCatalogCredentials $credentials)
    {
        $token = $credentials->token();
        $base = rtrim((string) Setting::getValue('oms_catalog_base_url', config('app.url')), '/');
        $expectedHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($token === '' || ! Setting::isEnabled('oms_catalog_enabled', $token !== '')) {
            return back()->withErrors(['connection' => 'Generate a token and enable Catalog API first.']);
        }
        if (strtolower((string) parse_url($base, PHP_URL_HOST)) !== $expectedHost
            || (app()->environment('production') && parse_url($base, PHP_URL_SCHEME) !== 'https')) {
            return back()->withErrors(['base_url' => 'Unsafe base URL. Save the site HTTPS URL first.']);
        }

        try {
            $response = Http::withHeaders(['X-OMS-Token' => $token, 'Accept' => 'application/json'])
                ->timeout(10)
                ->withoutRedirecting()
                ->get($base.'/api/oms/v1/ping');
            $ok = $response->ok() && $response->json('success') === true;
            Setting::setValue('oms_catalog_connection_status', $ok ? 'connected' : 'error');
            if ($ok) {
                return back()->with('success', 'OMS Catalog API connection successful.');
            }
            return back()->withErrors(['connection' => 'OMS Catalog API test failed (HTTP '.$response->status().').']);
        } catch (\Throwable) {
            Setting::setValue('oms_catalog_connection_status', 'error');
            return back()->withErrors(['connection' => 'OMS Catalog API connection could not be completed. Check HTTPS and routes.']);
        }
    }
}
