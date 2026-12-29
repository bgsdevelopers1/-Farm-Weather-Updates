<?php
/**
 * Cloudflare D1 REST API database client for AgriBoost (Farm Weather Updates).
 */

class D1Client
{
    private string $accountId;
    private string $databaseId;
    private string $apiToken;
    private string $databaseName;
    private int $lastChanges = 0;

    public function __construct(string $accountId, string $databaseId, string $apiToken, string $databaseName = 'onlineshoppingmanagement')
    {
        $this->accountId = trim($accountId);
        $this->databaseId = trim($databaseId);
        $this->apiToken = trim($apiToken);
        $this->databaseName = trim($databaseName);
    }

    public static function loadEnvFile(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false && !isset($_ENV[$key])) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }

    private static function env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string)$val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }

    public static function fromEnv(): self
    {
        // Load .env from common parent locations for local development
        $candidates = [
            dirname(__DIR__, 1) . '/.env',
            dirname(__DIR__, 2) . '/.env',
            dirname(__DIR__, 3) . '/.env',
        ];
        foreach ($candidates as $envPath) {
            self::loadEnvFile($envPath);
        }

        $accountId = self::env('CLOUDFLARE_ACCOUNT_ID');
        $databaseId = self::env('CLOUDFLARE_D1_DATABASE_ID');
        $apiToken = self::env('CLOUDFLARE_API_TOKEN');
        $databaseName = self::env('CLOUDFLARE_D1_DATABASE_NAME', 'onlineshoppingmanagement');

        if ($accountId === '' || $databaseId === '' || $apiToken === '') {
            throw new RuntimeException(
                'Missing Cloudflare D1 configuration. Set CLOUDFLARE_ACCOUNT_ID, CLOUDFLARE_D1_DATABASE_ID, and CLOUDFLARE_API_TOKEN.'
            );
        }

        return new self($accountId, $databaseId, $apiToken, $databaseName);
    }

    public function getDatabaseName(): string
    {
        return $this->databaseName;
    }

    public function getLastChanges(): int
    {
        return $this->lastChanges;
    }

    /**
     * Execute a SQL statement against Cloudflare D1 HTTP API.
     *
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );

        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($jsonBody === false) {
            throw new RuntimeException('Failed to encode D1 query payload.');
        }

        $rawResponse = $this->httpPostJson($url, $jsonBody);
        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from Cloudflare D1.');
        }

        if (empty($decoded['success'])) {
            $errMsg = 'Cloudflare D1 query failed';
            if (!empty($decoded['errors'][0]['message'])) {
                $errMsg .= ': ' . $decoded['errors'][0]['message'];
            }
            throw new RuntimeException($errMsg);
        }

        $firstResult = $decoded['result'][0] ?? [];
        $this->lastChanges = (int)($firstResult['meta']['changes'] ?? 0);

        return $firstResult['results'] ?? [];
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);
        return $rows[0] ?? null;
    }

    public function scalar(string $sql, array $params = [], mixed $default = 0): mixed
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null || empty($row)) {
            return $default;
        }
        return reset($row);
    }

    public function execute(string $sql, array $params = []): bool
    {
        $this->query($sql, $params);
        return true;
    }

    private function httpPostJson(string $url, string $jsonBody): string
    {
        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
            ]);
            $response = curl_exec($ch);
            $curlErr = curl_error($ch);
            $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response === false) {
                throw new RuntimeException('D1 HTTP request error: ' . $curlErr);
            }
            if ($statusCode >= 500) {
                throw new RuntimeException('Cloudflare D1 server error (HTTP ' . $statusCode . ')');
            }
            return (string)$response;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $jsonBody,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new RuntimeException('D1 HTTP request failed via stream context.');
        }
        return (string)$response;
    }
}

$db = D1Client::fromEnv();
