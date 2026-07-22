<?php
/**
 * Database configuration.
 * Update these values to match your phpMyAdmin / MySQL server.
 */
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');   // WAMP is running MySQL on port 3307, not the default 3306
define('DB_NAME', 'gpp_portal');
define('DB_USER', 'root');   // change to your MySQL username
define('DB_PASS', '');       // change to your MySQL password

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die('Database connection failed. Check config.php credentials and make sure the "gpp_portal" database has been imported. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
