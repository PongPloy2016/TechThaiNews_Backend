<?php
/**
 * Supabase REST & Auth Client for Gold Gold Help BeCare Back Office
 */

class SupabaseClient
{
    private string $url;
    private string $anonKey;
    private string $serviceKey;

    public function __construct(?string $url = null, ?string $anonKey = null, ?string $serviceKey = null)
    {
        $this->url = rtrim($url ?? GOGO_SUPABASE_URL, '/');
        $this->anonKey = $anonKey ?? GOGO_SUPABASE_ANON_KEY;
        $this->serviceKey = $serviceKey ?? GOGO_SUPABASE_SERVICE_KEY;
    }

    public function isConfigured(): bool
    {
        return $this->url !== '' && ($this->serviceKey !== '' || $this->anonKey !== '') && strpos($this->url, 'xxxxxx') === false;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAnonKey(): string
    {
        return $this->anonKey;
    }

    /**
     * Execute a Supabase PostgREST request.
     *
     * @return array{ok:bool, code:int, data:mixed, error:?string}
     */
    public function rest(string $endpoint, string $method = 'GET', ?array $payload = null, array $extraHeaders = []): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'code' => 0, 'data' => null, 'error' => 'Supabase is not configured'];
        }

        $apiKey = $this->serviceKey !== '' ? $this->serviceKey : $this->anonKey;
        $fullUrl = $this->url . '/rest/v1/' . ltrim($endpoint, '/');

        $headers = array_merge([
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Prefer: return=representation',
        ], $extraHeaders);

        return $this->httpRequest($fullUrl, $method, $payload, $headers);
    }

    /**
     * Authenticate with Supabase Auth email/password.
     *
     * @return array{ok:bool, code:int, data:mixed, error:?string}
     */
    public function signInWithPassword(string $email, string $password): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'code' => 0, 'data' => null, 'error' => 'Supabase is not configured'];
        }

        $apiKey = $this->anonKey !== '' ? $this->anonKey : $this->serviceKey;
        $fullUrl = $this->url . '/auth/v1/token?grant_type=password';
        $headers = [
            'apikey: ' . $apiKey,
            'Content-Type: application/json',
        ];

        return $this->httpRequest($fullUrl, 'POST', [
            'email' => $email,
            'password' => $password,
        ], $headers);
    }

    /**
     * Check connectivity and whether gogo_* or Flutter app tables (shop_owner, vendor, location) are ready.
     *
     * @return array{connected:bool, tables_ready:bool, schema_type:string, message:string}
     */
    public function testConnection(): array
    {
        if (!$this->isConfigured()) {
            return [
                'connected' => false,
                'tables_ready' => false,
                'schema_type' => 'none',
                'message' => 'ยังไม่ได้ตั้งค่า Supabase URL หรือ Key',
            ];
        }

        $gogoRes = $this->rest('gogo_stores?select=id&limit=1', 'GET');
        if ($gogoRes['ok']) {
            return [
                'connected' => true,
                'tables_ready' => true,
                'schema_type' => 'gogo',
                'message' => 'เชื่อมต่อ Supabase สำเร็จ • พบตาราง Back Office (gogo_*)',
            ];
        }

        $shopRes = $this->rest('shop_owner?select=id&limit=1', 'GET');
        $vendorRes = $this->rest('vendor?select=vendor_id&limit=1', 'GET');
        $locRes = $this->rest('location?select=id&limit=1', 'GET');

        $found = [];
        if ($shopRes['ok']) {
            $found[] = 'shop_owner';
        }
        if ($vendorRes['ok']) {
            $found[] = 'vendor';
        }
        if ($locRes['ok']) {
            $found[] = 'location';
        }

        if (!empty($found)) {
            return [
                'connected' => true,
                'tables_ready' => true,
                'schema_type' => 'flutter_legacy',
                'message' => 'เชื่อมต่อ Supabase สำเร็จ • พบตาราง: ' . implode(', ', $found),
            ];
        }

        if ($shopRes['code'] === 404 || $shopRes['code'] === 400 || (is_array($shopRes['data']) && isset($shopRes['data']['code']))) {
            return [
                'connected' => true,
                'tables_ready' => false,
                'schema_type' => 'none',
                'message' => 'เชื่อมต่อ Supabase ได้ แต่ยังไม่พบตารางข้อมูลใน Schema public',
            ];
        }

        return [
            'connected' => false,
            'tables_ready' => false,
            'schema_type' => 'none',
            'message' => $shopRes['error'] ?: ('HTTP ' . $shopRes['code']),
        ];
    }

    private function httpRequest(string $url, string $method, ?array $payload, array $headers): array
    {
        $jsonPayload = $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($jsonPayload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);

            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if ($raw === false) {
                return ['ok' => false, 'code' => 500, 'data' => null, 'error' => 'cURL Error: ' . $err];
            }

            $decoded = json_decode($raw, true);
            $ok = $code >= 200 && $code < 300;
            $errMsg = !$ok ? ($decoded['message'] ?? $decoded['error_description'] ?? $decoded['msg'] ?? ('HTTP ' . $code)) : null;

            return ['ok' => $ok, 'code' => $code, 'data' => $decoded, 'error' => $errMsg];
        }

        $opts = [
            'http' => [
                'header' => implode("\r\n", $headers) . "\r\n",
                'method' => $method,
                'content' => $jsonPayload ?? '',
                'timeout' => 4,
                'ignore_errors' => true,
            ],
        ];
        $ctx = stream_context_create($opts);
        $raw = @file_get_contents($url, false, $ctx);
        $code = 500;
        if (isset($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d+)#', $http_response_header[0], $m)) {
            $code = (int)$m[1];
        }
        $decoded = $raw ? json_decode($raw, true) : null;
        $ok = $code >= 200 && $code < 300;
        $errMsg = !$ok ? ($decoded['message'] ?? ('HTTP ' . $code)) : null;

        return ['ok' => $ok, 'code' => $code, 'data' => $decoded, 'error' => $errMsg];
    }
}
