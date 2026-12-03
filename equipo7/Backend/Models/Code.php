<?php

class Code {

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Genera un código de seguridad de 6 dígitos en la tabla Codes con vigencia limitada.
     */
    public function generate(int $userId, int $ttlMinutes = 10): string {
        // Limpiar códigos expirados del usuario
        $cleanup = $this->db->prepare(
            "DELETE FROM Codes WHERE id_user = :uid AND expiration_date < NOW()"
        );
        $cleanup->execute([':uid' => $userId]);

        for ($i = 0; $i < 5; $i++) {
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            try {
                $stmt = $this->db->prepare(
                    "INSERT INTO Codes (code, expiration_date, id_user)
                     VALUES (:code, DATE_ADD(NOW(), INTERVAL :ttl MINUTE), :uid)"
                );
                $stmt->bindValue(':code', $code, PDO::PARAM_STR);
                $stmt->bindValue(':ttl', $ttlMinutes, PDO::PARAM_INT);
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();

                return $code;
            } catch (PDOException $e) {
                // Reintentar si colisiona el índice UNIQUE(code)
                if ($i === 4) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('No se pudo generar un código de seguridad.');
    }

    /**
     * Verifica que el código exista para el usuario y no haya expirado, y lo consume.
     */
    public function verifyAndConsume(int $userId, string $code): bool {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT id_code
             FROM Codes
             WHERE id_user = :uid
               AND code = :code
               AND expiration_date >= NOW()
             LIMIT 1"
        );
        $stmt->execute([
            ':uid' => $userId,
            ':code' => $cleanCode,
        ]);

        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        $delete = $this->db->prepare("DELETE FROM Codes WHERE id_code = :id");
        $delete->execute([':id' => (int)$row['id_code']]);

        return true;
    }

    /**
     * Obtiene el último código vigente del usuario (si existe).
     */
    public function getActiveCode(int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT id_code, code, expiration_date
             FROM Codes
             WHERE id_user = :uid
               AND expiration_date >= NOW()
             ORDER BY id_code DESC
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}
