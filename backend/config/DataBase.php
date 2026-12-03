<?php
declare(strict_types=1);

class Database
{
    private string $host = "localhost";
    private string $db_name = "sistema_bancario";
    private string $username = "root";
    private string $password = ""; // Contraseña vacía por defecto en XAMPP Windows
    private array $ports = [3306, 3308];
    private ?PDO $conn = null;

    /**
     * Establece y retorna una instancia única de conexión PDO a MySQL.
     */
    public function getConnection(): PDO
    {
        if ($this->conn === null) {
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $lastException = null;
            foreach ($this->ports as $port) {
                try {
                    $dsn = "mysql:host={$this->host};port={$port};dbname={$this->db_name};charset=utf8mb4";
                    $this->conn = new PDO($dsn, $this->username, $this->password, $options);
                    return $this->conn;
                } catch (PDOException $e) {
                    $lastException = $e;
                }
            }

            throw new Exception(
                "Error crítico de conexión a MySQL: " . ($lastException ? $lastException->getMessage() : "No disponible")
            );
        }

        return $this->conn;
    }
}
