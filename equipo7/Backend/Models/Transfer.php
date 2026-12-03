<?php

require_once __DIR__ . '/Account.php';
require_once __DIR__ . '/Code.php';

class Transfer {

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function create(int $originUserId, string $recipientIdentifier, float $amount, string $securityCode): array {
        $cleanRecipient = trim($recipientIdentifier);
        $roundedAmount = round($amount, 2);

        if ($cleanRecipient === '') {
            return [
                'status' => false,
                'message' => 'Ingresa la cuenta o el nombre de usuario del destinatario.'
            ];
        }

        if ($roundedAmount <= 0) {
            return [
                'status' => false,
                'message' => 'El monto debe ser mayor a $0.00.'
            ];
        }

        if (strlen(trim($securityCode)) < 4) {
            return [
                'status' => false,
                'message' => 'Ingresa un código de seguridad válido.'
            ];
        }

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }

        try {
            $codeModel = new Code($this->db);
            if (!$codeModel->verifyAndConsume($originUserId, $securityCode)) {
                throw new Exception('Código de seguridad inválido o expirado. Genera uno nuevo e inténtalo de nuevo.');
            }

            $accountModel = new Account($this->db);
            $originLookup = $accountModel->getByUserId($originUserId);
            if (!$originLookup) {
                throw new Exception('No se encontró tu cuenta bancaria de origen.');
            }

            $destLookup = $accountModel->findDestinationAccount($cleanRecipient);
            if (!$destLookup) {
                throw new Exception('No se encontró ninguna cuenta o cliente destinatario con "' . $cleanRecipient . '".');
            }

            $originId = (int)$originLookup['id_account'];
            $destId = (int)$destLookup['id_account'];

            if ($originId === $destId) {
                throw new Exception('No puedes transferir fondos a tu propia cuenta.');
            }

            // Bloquear ambas cuentas en orden determinístico para evitar interbloqueos
            $firstId = min($originId, $destId);
            $secondId = max($originId, $destId);

            $lockStmt = $this->db->prepare(
                "SELECT id_account, balance FROM Accounts WHERE id_account IN (:id1, :id2) ORDER BY id_account ASC FOR UPDATE"
            );
            $lockStmt->execute([':id1' => $firstId, ':id2' => $secondId]);
            $lockedRows = $lockStmt->fetchAll();

            $balances = [];
            foreach ($lockedRows as $row) {
                $balances[(int)$row['id_account']] = (float)$row['balance'];
            }

            if (!isset($balances[$originId], $balances[$destId])) {
                throw new Exception('No se pudieron bloquear las cuentas para la transferencia.');
            }

            if ($roundedAmount > round($balances[$originId], 2)) {
                throw new Exception('Saldo insuficiente para realizar esta transferencia.');
            }

            $newOriginBalance = round($balances[$originId] - $roundedAmount, 2);
            $newDestBalance = round($balances[$destId] + $roundedAmount, 2);

            $updOrigin = $this->db->prepare("UPDATE Accounts SET balance = :bal WHERE id_account = :id");
            $updOrigin->execute([':bal' => $newOriginBalance, ':id' => $originId]);

            $updDest = $this->db->prepare("UPDATE Accounts SET balance = :bal WHERE id_account = :id");
            $updDest->execute([':bal' => $newDestBalance, ':id' => $destId]);

            $insert = $this->db->prepare(
                "INSERT INTO Transfers (amount, transfer_date, status, id_origin, id_destination)
                 VALUES (:amount, NOW(), 'Exitosa', :origin, :dest)"
            );
            $insert->execute([
                ':amount' => $roundedAmount,
                ':origin' => $originId,
                ':dest' => $destId,
            ]);

            if ($ownTx) {
                $this->db->commit();
            }

            return [
                'status' => true,
                'message' => 'Transferencia enviada a ' . $destLookup['username'] . ' (' . $destLookup['account_number'] . ') por $' . number_format($roundedAmount, 2, '.', ',') . '. Nuevo saldo: $' . number_format($newOriginBalance, 2, '.', ',') . '.',
                'new_balance' => $newOriginBalance,
                'id_transfer' => (int)$this->db->lastInsertId(),
            ];
        } catch (Exception $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function getTransfersByAccountId(int $accountId): array {
        $sql = "SELECT
                    t.id_transfer,
                    t.amount,
                    t.transfer_date,
                    t.status,
                    t.id_origin,
                    t.id_destination,
                    co.account_number AS origin_account,
                    uo.username AS origin_username,
                    cd.account_number AS destination_account,
                    ud.username AS destination_username
                FROM Transfers t
                INNER JOIN Accounts co ON t.id_origin = co.id_account
                INNER JOIN Users uo ON co.id_user = uo.id_user
                INNER JOIN Accounts cd ON t.id_destination = cd.id_account
                INNER JOIN Users ud ON cd.id_user = ud.id_user
                WHERE t.id_origin = :acc_o OR t.id_destination = :acc_d
                ORDER BY t.transfer_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':acc_o' => $accountId,
            ':acc_d' => $accountId,
        ]);

        return $stmt->fetchAll();
    }
}
