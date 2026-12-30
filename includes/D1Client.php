<?php
/**
 * Cloudflare D1 REST API Client & SQLite Result Wrapper
 * Supports parameterized (?) queries, atomic batch() execution, ping(),
 * cURL primary transport, and TLS file_get_contents stream fallback.
 */

require_once __DIR__ . '/env.php';

class D1Result
{
    private array $rows;
    private int $cursor = 0;
    public int $num_rows = 0;
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(array $rows = [], int $insertId = 0, int $affectedRows = 0)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
        $this->insert_id = $insertId;
        $this->affected_rows = $affectedRows;
    }

    public function fetch_assoc(): ?array
    {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetch_array(): ?array
    {
        $row = $this->fetch_assoc();
        if ($row === null) {
            return null;
        }
        return array_merge(array_values($row), $row);
    }

    public function fetch_all(): array
    {
        return $this->rows;
    }

    public function reset(): void
    {
        $this->cursor = 0;
    }
}

class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    public ?string $error = null;
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(?string $accountId = null, ?string $apiToken = null, ?string $databaseId = null)
    {
        $this->accountId = $accountId ?? (string)env_get(['CF_ACCOUNT_ID', 'CLOUDFLARE_ACCOUNT_ID'], '');
        $this->apiToken = $apiToken ?? (string)env_get(['CF_API_TOKEN', 'CLOUDFLARE_API_TOKEN'], '');
        $this->databaseId = $databaseId ?? (string)env_get(['CF_D1_DATABASE_ID', 'CLOUDFLARE_D1_DATABASE_ID'], '');

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException('Cloudflare D1 credentials are not configured. Check CF_ACCOUNT_ID, CF_API_TOKEN, and CF_D1_DATABASE_ID.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single SQL query with optional positional (?) parameters.
     */
    public function query(string $sql, array $params = []): D1Result|false
    {
        $this->error = null;
        $this->insert_id = 0;
        $this->affected_rows = 0;

        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = $this->normalizeParams($params);
        }

        try {
            $response = $this->request($payload);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }

        $first = $response['result'][0] ?? null;
        if (!is_array($first) || empty($first['success'])) {
            $this->error = $this->extractError($response, $first);
            return false;
        }

        $meta = $first['meta'] ?? [];
        $this->insert_id = (int)($meta['last_row_id'] ?? 0);
        $this->affected_rows = (int)($meta['changes'] ?? 0);
        $rows = is_array($first['results'] ?? null) ? $first['results'] : [];

        return new D1Result($rows, $this->insert_id, $this->affected_rows);
    }

    /**
     * Execute multiple parameterized SQL statements atomically via D1 batch API.
     * Each item: ['sql' => string, 'params' => array (optional)]
     *
     * @return D1Result[]|false
     */
    public function batch(array $statements): array|false
    {
        $this->error = null;
        $this->insert_id = 0;
        $this->affected_rows = 0;

        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            if (!is_array($stmt) || empty($stmt['sql'])) {
                $this->error = 'Invalid statement in D1 batch.';
                return false;
            }
            $entry = ['sql' => (string)$stmt['sql']];
            if (!empty($stmt['params']) && is_array($stmt['params'])) {
                $entry['params'] = $this->normalizeParams($stmt['params']);
            }
            $batchPayload[] = $entry;
        }

        try {
            $response = $this->request(['batch' => $batchPayload]);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }

        $results = [];
        $totalChanges = 0;
        $lastInsertId = 0;

        foreach ($response['result'] ?? [] as $item) {
            if (!is_array($item) || empty($item['success'])) {
                $this->error = $this->extractError($response, $item);
                return false;
            }
            $meta = $item['meta'] ?? [];
            $rowId = (int)($meta['last_row_id'] ?? 0);
            $changes = (int)($meta['changes'] ?? 0);
            if ($rowId > 0) {
                $lastInsertId = $rowId;
            }
            $totalChanges += $changes;
            $rows = is_array($item['results'] ?? null) ? $item['results'] : [];
            $results[] = new D1Result($rows, $rowId, $changes);
        }

        $this->insert_id = $lastInsertId;
        $this->affected_rows = $totalChanges;

        return $results;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $res = $this->query($sql, $params);
        if ($res === false) {
            return null;
        }
        return $res->fetch_assoc();
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->query($sql, $params);
        if ($res === false) {
            return [];
        }
        return $res->fetch_all();
    }

    public function ping(): bool
    {
        $res = $this->query('SELECT 1 AS ok');
        if ($res === false) {
            return false;
        }
        $row = $res->fetch_assoc();
        return isset($row['ok']) && (int)$row['ok'] === 1;
    }

    public function close(): void
    {
        // Stateless HTTPS REST client; nothing to close.
    }

    private function normalizeParams(array $params): array
    {
        $normalized = [];
        foreach (array_values($params) as $val) {
            if (is_bool($val)) {
                $normalized[] = $val ? 1 : 0;
            } elseif (is_int($val) || is_float($val) || $val === null) {
                $normalized[] = $val;
            } else {
                $normalized[] = (string)$val;
            }
        }
        return $normalized;
    }

    private function request(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Failed to encode D1 JSON payload.');
        }

        if (function_exists('curl_init')) {
            [$statusCode, $body] = $this->sendWithCurl($json);
        } else {
            [$statusCode, $body] = $this->sendWithStream($json);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON response from D1 API (HTTP {$statusCode}).");
        }

        if ($statusCode >= 400 || empty($decoded['success'])) {
            throw new RuntimeException($this->extractError($decoded, null, $statusCode));
        }

        return $decoded;
    }

    private function sendWithCurl(string $json): array
    {
        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('D1 cURL request failed: ' . $err);
        }

        return [$status, (string)$body];
    }

    private function sendWithStream(string $json): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'Connection: close',
                ]),
                'content' => $json,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($this->endpoint, false, $context);
        if ($body === false) {
            $lastErr = error_get_last();
            throw new RuntimeException('D1 TLS stream request failed: ' . ($lastErr['message'] ?? 'unknown error'));
        }

        $status = 200;
        if (!empty($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdr, $m)) {
                    $status = (int)$m[1];
                }
            }
        }

        return [$status, (string)$body];
    }

    private function extractError(array $response, ?array $item = null, int $statusCode = 0): string
    {
        if ($item && !empty($item['error'])) {
            return (string)$item['error'];
        }
        if (!empty($response['errors'][0]['message'])) {
            return (string)$response['errors'][0]['message'];
        }
        if (!empty($response['messages'][0]['message'])) {
            return (string)$response['messages'][0]['message'];
        }
        return $statusCode > 0
            ? "Cloudflare D1 API error (HTTP {$statusCode})."
            : 'Cloudflare D1 query failed.';
    }
}
