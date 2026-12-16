<?php
/**
 * Local MySQL / MariaDB PDO Client for Gold Gold Help BeCare Back Office
 * Connects to XAMPP / MAMP local database (`gogoapp_travel_db`).
 */

class MySqlClient
{
    private string $host;
    private int $port;
    private string $database;
    private string $username;
    private string $password;
    private string $socket;
    private ?PDO $pdo = null;
    private ?string $lastError = null;
    private bool $attempted = false;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $database = null,
        ?string $username = null,
        ?string $password = null,
        ?string $socket = null
    ) {
        $this->host = $host ?? GOGO_MYSQL_HOST;
        $this->port = $port ?? GOGO_MYSQL_PORT;
        $this->database = $database ?? GOGO_MYSQL_DATABASE;
        $this->username = $username ?? GOGO_MYSQL_USERNAME;
        $this->password = $password ?? GOGO_MYSQL_PASSWORD;
        $this->socket = $socket ?? GOGO_MYSQL_SOCKET;
    }

    public function getPdo(): ?PDO
    {
        if ($this->attempted) {
            return $this->pdo;
        }
        $this->attempted = true;

        if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
            $this->lastError = 'ไม่พบ PHP PDO MySQL driver';
            return null;
        }

        $dsns = [
            "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
        ];
        if ($this->socket !== '' && file_exists($this->socket)) {
            $dsns[] = "mysql:unix_socket={$this->socket};dbname={$this->database};charset=utf8mb4";
        }

        $passwords = array_values(array_unique([$this->password, '']));
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ];

        foreach ($dsns as $dsn) {
            foreach ($passwords as $pw) {
                try {
                    $this->pdo = new PDO($dsn, $this->username, $pw, $options);
                    $this->lastError = null;
                    return $this->pdo;
                } catch (Throwable $e) {
                    $this->lastError = $e->getMessage();
                }
            }
        }

        return null;
    }

    public function isConnected(): bool
    {
        return $this->getPdo() !== null;
    }

    public function tablesReady(): bool
    {
        $pdo = $this->getPdo();
        if (!$pdo) {
            return false;
        }
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'gogo_stores'");
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getDatabaseName(): string
    {
        return $this->database;
    }

    public function testConnection(): array
    {
        $pdo = $this->getPdo();
        if (!$pdo) {
            return [
                'connected' => false,
                'tables_ready' => false,
                'database' => $this->database,
                'message' => 'เชื่อมต่อ MySQL ไม่สำเร็จ: ' . ($this->lastError ?: 'Unknown error'),
            ];
        }

        try {
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            $hasCore = in_array('gogo_stores', $tables, true);
            return [
                'connected' => true,
                'tables_ready' => $hasCore,
                'database' => $this->database,
                'table_count' => count($tables),
                'message' => $hasCore
                    ? "เชื่อมต่อ MySQL ({$this->database}) สำเร็จ • พบ " . count($tables) . ' ตาราง'
                    : "เชื่อมต่อ MySQL ({$this->database}) ได้ แต่ยังไม่พบตาราง gogo_*",
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'tables_ready' => false,
                'database' => $this->database,
                'message' => $e->getMessage(),
            ];
        }
    }
}
