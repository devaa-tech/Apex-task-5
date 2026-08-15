<?php
/**
 * JobConnect - PDO Database Connection Handler
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf("mysql:host=%s;port=%d;dbname=%s;charset=%s", DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (DEV_MODE) {
                    die("<div style='color:red; font-family:sans-serif; padding:20px; border:1px solid red; background:#fff0f0;'>".
                        "<h3>Database Connection Error</h3>".
                        "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>".
                        "<p>Please make sure MySQL is running in XAMPP and the database <code>" . DB_NAME . "</code> is imported.</p></div>");
                } else {
                    die("Database connection failed. Please contact the system administrator.");
                }
            }
        }
        return self::$instance;
    }
}

// Helper shortcut function to get DB connection
function getDB(): PDO {
    return Database::getInstance();
}
