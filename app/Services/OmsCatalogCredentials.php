<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class OmsCatalogCredentials
{
    public function token(): string
    {
        $encrypted = trim((string) Setting::getValue('oms_catalog_token_encrypted', ''));
        if ($encrypted !== '') {
            try {
                return Crypt::decryptString($encrypted);
            } catch (\Throwable $exception) {
                // Never silently fall back to an old environment token when a DB token exists.
                throw new RuntimeException('OMS Catalog API credential could not be decrypted.');
            }
        }
        return trim((string) config('oms_catalog.token', ''));
    }

    public function hasToken(): bool
    {
        return $this->token() !== '';
    }

    public function generate(): string
    {
        $token = bin2hex(random_bytes(32));
        Setting::setValue('oms_catalog_token_encrypted', Crypt::encryptString($token));
        return $token;
    }

    public function revoke(): void
    {
        // The revocation flag overrides the legacy environment fallback.
        Setting::setValue('oms_catalog_enabled', '0');
        Setting::setValue('oms_catalog_token_encrypted', '');
        Setting::setValue('oms_catalog_revoked', '1');
    }
}
