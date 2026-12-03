<?php

class Database {

    private string $host;
    private string $port;
    private string $dbname;
    private string $username;
    private string $password;

    public function __construct() {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->port = getenv('DB_PORT') ?: '3306';
        $this->dbname = getenv('DB_NAME') ?: 'Onyx';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '12345';
    }

    public function conectar(): PDO {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $conexion = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            return $conexion;
        } catch (PDOException $error) {
            throw new RuntimeException('Error de conexión a la base de datos: ' . $error->getMessage(), 0, $error);
        }
    }
}
