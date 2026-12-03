<?php
declare(strict_types=1);

class Account
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Formatea un número de cuenta de 12 dígitos como XXXX-XXXX-XXXX.
     */
    public static function formatAccountNumber(string $accountNumber): string
    {
        $digits = preg_replace('/\D/', '', $accountNumber) ?? '';
        if (strlen($digits) === 12) {
            return substr($digits, 0, 4) . '-' . substr($digits, 4, 4) . '-' . substr($digits, 8, 4);
        }
        return $accountNumber;
    }

    /**
     * Elimina espacios y guiones para comparar números de cuenta ingresados manualmente.
     */
    public static function normalizeAccountInput(string $value): string
    {
        return preg_replace('/[\s-]+/', '', trim($value)) ?? '';
    }

    /**
     * Escapa comodines SQL LIKE para búsquedas literales.
     */
    public static function escapeLike(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]);
    }

    /**
     * Obtiene información actualizada de la cuenta y usuario mediante INNER JOIN.
     */
    public function getAccountByUserId(int $userId): ?array
    {
        $sql = 'SELECT
                    u.id AS id,
                    u.id AS user_id,
                    u.username,
                    u.phone,
                    u.role,
                    u.created_at,
                    a.id AS account_id,
                    a.account_number,
                    a.balance
                FROM accounts a
                INNER JOIN users u ON a.user_id = u.id
                WHERE u.id = :uid
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $row['account_formatted'] = self::formatAccountNumber((string)$row['account_number']);
        return $row;
    }

    /**
     * Búsqueda avanzada de clientes por usuario o número de cuenta (AJAX autocomplete).
     */
    public function searchRecipients(string $query, int $excludeAccountId): array
    {
        $cleanQuery = ltrim(trim($query), '@');
        if ($cleanQuery === '') {
            return [];
        }

        $cleanAccount = self::normalizeAccountInput($cleanQuery);
        $accountTerm = '%' . self::escapeLike($cleanAccount !== '' ? $cleanAccount : $cleanQuery) . '%';
        $userTerm = '%' . self::escapeLike($cleanQuery) . '%';

        $sql = "SELECT
                    a.id AS account_id,
                    a.account_number,
                    u.username
                FROM accounts a
                INNER JOIN users u ON a.user_id = u.id
                WHERE (u.username LIKE :q_user OR a.account_number LIKE :q_acc)
                  AND a.id != :exclude_id
                  AND u.role = 'client'
                ORDER BY u.username ASC
                LIMIT 10";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':q_user' => $userTerm,
            ':q_acc' => $accountTerm,
            ':exclude_id' => $excludeAccountId,
        ]);

        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['account_formatted'] = self::formatAccountNumber((string)$row['account_number']);
        }
        unset($row);

        return $rows;
    }
}
