<?php
/**
 * Secure database connection layer using MySQLi with strict error reporting
 * and prepared statement helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$configLocal = __DIR__ . '/db_config.local.php';
$dbSettings = is_file($configLocal) ? require $configLocal : [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'cost_db',
    'port' => 3306,
];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        (string) $dbSettings['host'],
        (string) $dbSettings['username'],
        (string) $dbSettings['password'],
        (string) $dbSettings['database'],
        (int) ($dbSettings['port'] ?? 3306)
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('C.O.S.T. DB Connection Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Please check your configuration.');
}

function db(): mysqli {
    global $conn;
    return $conn;
}

/**
 * @param array<int, scalar|null> $params
 */
function db_stmt(string $sql, array $params = []): mysqli_stmt {
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) {
                $types .= 'i';
            } elseif (is_float($p)) {
                $types .= 'd';
            } elseif (is_string($p)) {
                $types .= 's';
            } else {
                $types .= 's';
            }
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/**
 * @param array<int, scalar|null> $params
 * @return array<int, array<string, mixed>>
 */
function db_all(string $sql, array $params = []): array {
    return db_stmt($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * @param array<int, scalar|null> $params
 * @return array<string, mixed>|null
 */
function db_one(string $sql, array $params = []): ?array {
    $row = db_stmt($sql, $params)->get_result()->fetch_assoc();
    return $row === null ? null : $row;
}

/**
 * @param array<int, scalar|null> $params
 */
function db_value(string $sql, array $params = []): mixed {
    $row = db_one($sql, $params);
    return $row === null ? null : reset($row);
}

/**
 * @param array<int, scalar|null> $params
 */
function db_exec(string $sql, array $params = []): int {
    return db_stmt($sql, $params)->affected_rows;
}

function db_last_id(): int {
    return (int) db()->insert_id;
}
