<?php

require_once __DIR__ . '/Code.php';

class Deposit {

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function create(int $userId, float $amount, string $securityCode): array {
        $roundedAmount = round($amount, 2);
        if ($roundedAmount <= 0) {
            return [
                'status' => false,
                'message' => 'El monto del depósito debe ser mayor a $0.00.'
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
            if (!$codeModel->verifyAndConsume($userId, $securityCode)) {
                throw new Exception('Código de seguridad inválido o expirado. Genera uno nuevo e inténtalo de nuevo.');
            }

            $stmt = $this->db->prepare(
                "SELECT id_account, balance
                 FROM Accounts
                 WHERE id_user = :uid
                 FOR UPDATE"
            );
            $stmt->execute([':uid' => $userId]);
            $account = $stmt->fetch();

            if (!$account) {
                throw new Exception('No se encontró una cuenta bancaria asociada.');
            }

            $newBalance = round((float)$account['balance'] + $roundedAmount, 2);

            $update = $this->db->prepare(
                "UPDATE Accounts SET balance = :balance WHERE id_account = :id_acc"
            );
            $update->execute([
                ':balance' => $newBalance,
                ':id_acc' => (int)$account['id_account'],
            ]);

            $insert = $this->db->prepare(
                "INSERT INTO Deposits (amount, deposit_date, id_account)
                 VALUES (:amount, NOW(), :id_acc)"
            );
            $insert->execute([
                ':amount' => $roundedAmount,
                ':id_acc' => (int)$account['id_account'],
            ]);

            if ($ownTx) {
                $this->db->commit();
            }

            return [
                'status' => true,
                'message' => 'Depósito confirmado por $' . number_format($roundedAmount, 2, '.', ',') . '. Nuevo saldo: $' . number_format($newBalance, 2, '.', ',') . '.',
                'new_balance' => $newBalance,
                'id_deposit' => (int)$this->db->lastInsertId(),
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
}
