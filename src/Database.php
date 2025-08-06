<?php
// Conexión PDO reutilizable
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // Conexión directa a Hostinger
        $host = 'localhost'; // O 'srv577.hstgr.io' si lo requiere Hostinger
        $dbname = 'u785593498_lockers';
        $user = 'u785593498_pree';
        $pass = 'Lockers_12';
        $charset = 'utf8mb4';
        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
        $this->pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}
