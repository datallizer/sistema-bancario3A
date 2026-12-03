<?php

class Account {

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function getByUserId(int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT a.id_account, a.account_number, a.balance, a.id_user, u.username, u.phone
             FROM Accounts a
             INNER JOIN Users u ON a.id_user = u.id_user
             WHERE a.id_user = :uid
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $account = $stmt->fetch();

        return $account ?: null;
    }

    public function getByAccountNumber(string $accountNumber): ?array {
        $stmt = $this->db->prepare(
            "SELECT a.id_account, a.account_number, a.balance, a.id_user, u.username, u.phone
             FROM Accounts a
             INNER JOIN Users u ON a.id_user = u.id_user
             WHERE a.account_number = :acc
             LIMIT 1"
        );
        $stmt->execute([':acc' => trim($accountNumber)]);
        $account = $stmt->fetch();

        return $account ?: null;
    }

    /**
     * Busca cuenta destino por número de cuenta o por nombre de usuario.
     */
    public function findDestinationAccount(string $identifier): ?array {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT a.id_account, a.account_number, a.balance, a.id_user, u.username
             FROM Accounts a
             INNER JOIN Users u ON a.id_user = u.id_user
             WHERE a.account_number = :acc OR LOWER(u.username) = LOWER(:uname)
             LIMIT 1"
        );
        $stmt->execute([
            ':acc' => $clean,
            ':uname' => $clean,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function formatClabe(string $accountNumber): string {
        $digits = preg_replace('/\D+/', '', $accountNumber) ?? '000000';
        $padded = str_pad(substr($digits, -11), 11, '0', STR_PAD_LEFT);
        return '646 180 ' . $padded . ' 8';
    }

    /**
     * Obtiene depósitos y transferencias (enviadas y recibidas) en formato uniforme para las vistas y la API.
     */
    public function getMovementsByAccountId(int $accountId, int $limit = 50): array {
        $sql = "
            SELECT * FROM (
                SELECT
                    CONCAT('DEP-', d.id_deposit) AS id,
                    'Depósito' AS type,
                    'Depósito a cuenta' AS description,
                    d.deposit_date AS raw_date,
                    d.amount AS amount,
                    'in' AS direction,
                    'Completado' AS status
                FROM Deposits d
                WHERE d.id_account = :acc_dep

                UNION ALL

                SELECT
                    CONCAT('TRF-', t.id_transfer) AS id,
                    'Transferencia' AS type,
                    CASE
                        WHEN t.id_origin = :acc_orig_case THEN CONCAT('A ', ud.username, ' (', cd.account_number, ')')
                        ELSE CONCAT('De ', uo.username, ' (', co.account_number, ')')
                    END AS description,
                    t.transfer_date AS raw_date,
                    t.amount AS amount,
                    CASE
                        WHEN t.id_origin = :acc_orig_dir THEN 'out'
                        ELSE 'in'
                    END AS direction,
                    t.status AS status
                FROM Transfers t
                INNER JOIN Accounts co ON t.id_origin = co.id_account
                INNER JOIN Users uo ON co.id_user = uo.id_user
                INNER JOIN Accounts cd ON t.id_destination = cd.id_account
                INNER JOIN Users ud ON cd.id_user = ud.id_user
                WHERE t.id_origin = :acc_orig_where OR t.id_destination = :acc_dest_where
            ) AS movements
            ORDER BY raw_date DESC
            LIMIT :lim
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':acc_dep', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':acc_orig_case', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':acc_orig_dir', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':acc_orig_where', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':acc_dest_where', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $timestamp = strtotime((string)$row['raw_date']);
            $row['date'] = $timestamp ? date('d/m/Y H:i', $timestamp) : (string)$row['raw_date'];
            $row['amount'] = (float)$row['amount'];
        }
        unset($row);

        return $rows;
    }
}
