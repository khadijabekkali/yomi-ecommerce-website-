<?php
/* =============================================
   YOMI COSMETICS - DATABASE CONNECTION (PDO)
   ============================================= */

class Database {
    private static ?PDO $instance = null;

    /**
     * Returns the singleton PDO instance.
     * Uses prepared statements by default via ERRMODE_EXCEPTION.
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // Real prepared statements
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (DEBUG_MODE) {
                    die('Database connection failed: ' . $e->getMessage());
                } else {
                    // Log the error, show friendly message
                    error_log('DB Error: ' . $e->getMessage());
                    die('A database error occurred. Please try again later.');
                }
            }
        }

        return self::$instance;
    }

    // Prevent instantiation / cloning
    private function __construct() {}
    private function __clone() {}
}

// ─── Convenience wrapper functions ─────────────

/**
 * Execute a SELECT query and return all rows.
 */
function db_fetch_all(string $sql, array $params = []): array {
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Execute a SELECT query and return a single row.
 */
function db_fetch_one(string $sql, array $params = []): ?array {
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Execute an INSERT / UPDATE / DELETE and return affected rows count.
 */
function db_execute(string $sql, array $params = []): int {
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Execute an INSERT and return the new row's ID.
 */
function db_insert(string $sql, array $params = []): int {
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $pdo->lastInsertId();
}
