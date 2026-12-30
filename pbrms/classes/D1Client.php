<?php
/**
 * Cloudflare D1 HTTP API Client with mysqli-compatible interface.
 * Allows existing mysqli-based PHP code to run seamlessly against Cloudflare D1 (SQLite).
 */

if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_NUM')) define('MYSQLI_NUM', 2);
if (!defined('MYSQLI_BOTH')) define('MYSQLI_BOTH', 3);

class D1Result {
    /** @var array<int, array<string, mixed>> */
    private $rows = [];
    /** @var int */
    private $position = 0;
    /** @var int */
    public $num_rows = 0;

    public function __construct(array $rows) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
        $this->position = 0;
    }

    public function fetch_assoc() {
        if ($this->position >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->position++];
    }

    public function fetch_row() {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        return array_values($assoc);
    }

    public function fetch_array($mode = MYSQLI_BOTH) {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($assoc);
        }
        // MYSQLI_BOTH
        $both = $assoc;
        $i = 0;
        foreach ($assoc as $val) {
            $both[$i++] = $val;
        }
        return $both;
    }

    public function free() {
        $this->rows = [];
        $this->num_rows = 0;
        $this->position = 0;
    }

    public function close() {
        $this->free();
    }
}

class D1Statement {
    /** @var D1Connection */
    private $conn;
    /** @var string */
    private $sql;
    /** @var array<int, mixed> */
    private $params = [];
    /** @var D1Result|null */
    private $result = null;

    public function __construct(D1Connection $conn, string $sql) {
        $this->conn = $conn;
        $this->sql = $sql;
    }

    public function bind_param(string $types, &...$vars) {
        $this->params = [];
        foreach ($vars as $var) {
            $this->params[] = $var;
        }
        return true;
    }

    public function execute() {
        $res = $this->conn->executeRaw($this->sql, $this->params);
        if ($res === false) {
            return false;
        }
        if ($res instanceof D1Result) {
            $this->result = $res;
        } else {
            $this->result = new D1Result([]);
        }
        return true;
    }

    public function get_result() {
        return $this->result;
    }

    public function close() {
        return true;
    }
}

class D1Connection {
    /** @var string */
    private $accountId;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $apiToken;

    /** @var int */
    public $insert_id = 0;
    /** @var int */
    public $affected_rows = 0;
    /** @var string */
    public $error = '';
    /** @var int */
    public $errno = 0;

    public function __construct(string $accountId, string $databaseId, string $apiToken) {
        $this->accountId = trim($accountId);
        $this->databaseId = trim($databaseId);
        $this->apiToken = trim($apiToken);
    }

    public function real_escape_string($str) {
        if ($str === null) {
            return '';
        }
        // SQLite escapes single quotes by doubling them
        return str_replace(["\0", "'"], ["", "''"], (string)$str);
    }

    public function prepare(string $sql) {
        return new D1Statement($this, $sql);
    }

    public function query(string $sql) {
        return $this->executeRaw($sql, []);
    }

    public function executeRaw(string $sql, array $params = []) {
        $this->error = '';
        $this->errno = 0;

        if (empty($this->accountId) || empty($this->databaseId) || empty($this->apiToken)) {
            $this->error = 'Cloudflare D1 credentials are not configured (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
            $this->errno = 1045;
            return false;
        }

        $translatedSql = $this->translateSql($sql);
        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";

        $payload = ['sql' => $translatedSql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            $this->error = 'D1 API request failed: ' . $curlErr;
            $this->errno = 2002;
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success'])) {
            $errMsg = 'Unknown D1 error';
            if (!empty($data['errors'][0]['message'])) {
                $errMsg = $data['errors'][0]['message'];
            } elseif ($httpCode >= 400) {
                $errMsg = "HTTP {$httpCode}: {$response}";
            }
            $this->error = $errMsg;
            $this->errno = !empty($data['errors'][0]['code']) ? (int)$data['errors'][0]['code'] : 1064;
            return false;
        }

        $stmtResult = $data['result'][0] ?? [];
        $meta = $stmtResult['meta'] ?? [];
        $this->insert_id = isset($meta['last_row_id']) ? (int)$meta['last_row_id'] : 0;
        $this->affected_rows = isset($meta['changes']) ? (int)$meta['changes'] : 0;

        $trimmed = ltrim($translatedSql);
        if (preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)) {
            $rows = $stmtResult['results'] ?? [];
            return new D1Result($rows);
        }

        return true;
    }

    public function close() {
        return true;
    }

    /**
     * Translate common MySQL-specific SQL constructs in PBRMS to SQLite-compatible SQL.
     */
    private function translateSql(string $sql): string {
        $sql = trim($sql);

        // 1. Convert `INSERT INTO table SET col1 = val1, col2 = val2` -> `INSERT INTO table (col1, col2) VALUES (val1, val2)`
        if (preg_match('/^INSERT\s+INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+)$/is', $sql, $m)) {
            $table = $m[1];
            $assignments = $this->splitTopLevel($m[2], ',');
            $cols = [];
            $vals = [];
            foreach ($assignments as $assign) {
                $parts = $this->splitTopLevel($assign, '=', 2);
                if (count($parts) === 2) {
                    $cols[] = trim($parts[0]);
                    $vals[] = trim($parts[1]);
                }
            }
            if (!empty($cols)) {
                $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
            }
        }

        // 2. Convert `UPDATE table SET ... [WHERE ...] ORDER BY ... LIMIT n` -> subquery on rowid
        if (preg_match('/^UPDATE\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+?)\s+(?:WHERE\s+(.+?)\s+)?ORDER\s+BY\s+(.+?)\s+LIMIT\s+(\d+)\s*;?$/is', $sql, $m)) {
            $table = $m[1];
            $setClause = $m[2];
            $whereClause = isset($m[3]) && $m[3] !== '' ? "WHERE {$m[3]}" : '';
            $orderBy = $m[4];
            $limit = $m[5];
            $sql = "UPDATE {$table} SET {$setClause} WHERE rowid IN (SELECT rowid FROM {$table} {$whereClause} ORDER BY {$orderBy} LIMIT {$limit})";
        }

        // 3. Replace MySQL `rand()` and `now()` and `curdate()` outside of string literals
        $sql = $this->replaceOutsideStrings($sql, function (string $chunk): string {
            $chunk = preg_replace('/\brand\s*\(\s*\)/i', 'random()', $chunk);
            $chunk = preg_replace('/\bnow\s*\(\s*\)/i', 'CURRENT_TIMESTAMP', $chunk);
            $chunk = preg_replace('/\bcurdate\s*\(\s*\)/i', "DATE('now')", $chunk);
            return $chunk;
        });

        // 4. Replace `unix_timestamp(...)`
        $sql = $this->replaceFunctionCall($sql, 'unix_timestamp', function (string $args): string {
            $args = trim($args);
            if ($args === '' || strtoupper($args) === 'CURRENT_TIMESTAMP') {
                return "CAST(strftime('%s', 'now') AS INTEGER)";
            }
            return "CAST(strftime('%s', {$args}) AS INTEGER)";
        });

        // 5. Replace `concat(a, b, ...)` -> `(a || b || ...)`
        $sql = $this->replaceFunctionCall($sql, 'concat', function (string $args): string {
            $parts = $this->splitTopLevel($args, ',');
            if (count($parts) <= 1) {
                return $args;
            }
            return '(' . implode(' || ', array_map('trim', $parts)) . ')';
        });

        return $sql;
    }

    /**
     * Split a SQL fragment by delimiter at parenthesis depth 0 and outside single-quoted strings.
     */
    private function splitTopLevel(string $str, string $delimiter, int $limit = PHP_INT_MAX): array {
        $result = [];
        $len = strlen($str);
        $depth = 0;
        $inQuote = false;
        $start = 0;

        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($inQuote) {
                if ($ch === "'" && ($i + 1 < $len && $str[$i + 1] === "'")) {
                    $i++; // skip escaped quote ''
                } elseif ($ch === "\\" && ($i + 1 < $len)) {
                    $i++; // skip backslash escape
                } elseif ($ch === "'") {
                    $inQuote = false;
                }
                continue;
            }
            if ($ch === "'") {
                $inQuote = true;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($ch === $delimiter && $depth === 0 && count($result) + 1 < $limit) {
                $result[] = substr($str, $start, $i - $start);
                $start = $i + 1;
            }
        }
        $result[] = substr($str, $start);
        return $result;
    }

    /**
     * Apply a callback only to SQL segments outside single-quoted string literals.
     */
    private function replaceOutsideStrings(string $sql, callable $callback): string {
        $out = '';
        $len = strlen($sql);
        $inQuote = false;
        $segStart = 0;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($inQuote) {
                if ($ch === "'" && ($i + 1 < $len && $sql[$i + 1] === "'")) {
                    $i++;
                } elseif ($ch === "\\" && ($i + 1 < $len)) {
                    $i++;
                } elseif ($ch === "'") {
                    $inQuote = false;
                    $out .= substr($sql, $segStart, $i - $segStart + 1);
                    $segStart = $i + 1;
                }
            } else {
                if ($ch === "'") {
                    $out .= $callback(substr($sql, $segStart, $i - $segStart));
                    $inQuote = true;
                    $segStart = $i;
                }
            }
        }

        if ($segStart < $len) {
            $tail = substr($sql, $segStart);
            $out .= $inQuote ? $tail : $callback($tail);
        }

        return $out;
    }

    /**
     * Find and rewrite function calls like `funcName(...)` respecting nested parentheses and strings.
     */
    private function replaceFunctionCall(string $sql, string $funcName, callable $rewriter): string {
        $pattern = '/\b' . preg_quote($funcName, '/') . '\s*\(/i';
        $offset = 0;

        while (preg_match($pattern, $sql, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $matchPos = $m[0][1];
            // Ensure matchPos is not inside a single-quoted string
            if ($this->isInsideString($sql, $matchPos)) {
                $offset = $matchPos + strlen($m[0][0]);
                continue;
            }

            $openParenPos = $matchPos + strlen($m[0][0]) - 1;
            $closeParenPos = $this->findMatchingParen($sql, $openParenPos);
            if ($closeParenPos === -1) {
                break;
            }

            $inner = substr($sql, $openParenPos + 1, $closeParenPos - $openParenPos - 1);
            // Recursively process nested calls inside arguments
            $inner = $this->replaceFunctionCall($inner, $funcName, $rewriter);
            $replacement = $rewriter($inner);

            $sql = substr($sql, 0, $matchPos) . $replacement . substr($sql, $closeParenPos + 1);
            $offset = $matchPos + strlen($replacement);
        }

        return $sql;
    }

    private function isInsideString(string $sql, int $pos): bool {
        $inQuote = false;
        for ($i = 0; $i < $pos; $i++) {
            $ch = $sql[$i];
            if ($inQuote) {
                if ($ch === "'" && ($i + 1 < $pos && $sql[$i + 1] === "'")) {
                    $i++;
                } elseif ($ch === "\\" && ($i + 1 < $pos)) {
                    $i++;
                } elseif ($ch === "'") {
                    $inQuote = false;
                }
            } elseif ($ch === "'") {
                $inQuote = true;
            }
        }
        return $inQuote;
    }

    private function findMatchingParen(string $sql, int $openPos): int {
        $len = strlen($sql);
        $depth = 0;
        $inQuote = false;
        for ($i = $openPos; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($inQuote) {
                if ($ch === "'" && ($i + 1 < $len && $sql[$i + 1] === "'")) {
                    $i++;
                } elseif ($ch === "\\" && ($i + 1 < $len)) {
                    $i++;
                } elseif ($ch === "'") {
                    $inQuote = false;
                }
                continue;
            }
            if ($ch === "'") {
                $inQuote = true;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return -1;
    }
}
?>
