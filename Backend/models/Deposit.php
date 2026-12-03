<?php
declare(strict_types=1);

class Deposit
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Valida que el monto sea positivo y no exceda dos decimales.
     */
    private function validateAmount(float $amount): float
    {
        if (!is_finite($amount) || $amount <= 0 || round($amount, 2) <= 0) {
            throw new Exception('La cantidad a depositar debe ser mayor a $0.00.');
        }
        if (abs($amount - round($amount, 2)) > 0.0001) {
            throw new Exception('El monto puede tener como máximo 2 decimales.');
        }
        if ($amount > 999999999.99) {
            throw new Exception('El monto excede el límite permitido por operación.');
        }
        return round($amount, 2);
    }

    /**
     * Genera y registra un código de validación SMS de un solo uso para depósito.
     */
    public function createSmsDepositCode(float $amount): string
    {
        $normalizedAmount = $this->validateAmount($amount);

        do {
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $stmtCheck = $this->db->prepare('SELECT id FROM codes WHERE code = :c LIMIT 1');
            $stmtCheck->execute([':c' => $code]);
        } while ($stmtCheck->fetch());

        $stmtInsert = $this->db->prepare(
            "INSERT INTO codes (code, type, amount, is_used) VALUES (:c, 'deposit', :amt, 0)"
        );
        $stmtInsert->execute([
            ':c' => $code,
            ':amt' => $normalizedAmount,
        ]);

        return $code;
    }

    /**
     * Valida el código de depósito, acredita el saldo y registra la operación.
     */
    public function makeDeposit(int $accountId, float $amount, string $validationCode): array
    {
        $validationCode = trim($validationCode);
        if ($validationCode === '') {
            return ['status' => false, 'message' => 'Debe proporcionar un código de validación.'];
        }

        try {
            $normalizedAmount = $this->validateAmount($amount);
        } catch (Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }

        $this->db->beginTransaction();
        try {
            $stmtAcc = $this->db->prepare('SELECT id FROM accounts WHERE id = :acc LIMIT 1 FOR UPDATE');
            $stmtAcc->execute([':acc' => $accountId]);
            if (!$stmtAcc->fetch()) {
                throw new Exception('La cuenta destino no es válida.');
            }

            $stmtCode = $this->db->prepare(
                "SELECT id, amount, is_used FROM codes WHERE code = :c AND type = 'deposit' LIMIT 1 FOR UPDATE"
            );
            $stmtCode->execute([':c' => $validationCode]);
            $codeRow = $stmtCode->fetch();

            if (!$codeRow) {
                throw new Exception("El código de validación '$validationCode' no existe o no es válido para depósitos.");
            }
            if ((int)$codeRow['is_used'] === 1) {
                throw new Exception('Este código de validación ya fue canjeado anteriormente.');
            }
            if (abs((float)$codeRow['amount'] - $normalizedAmount) > 0.001) {
                $expected = number_format((float)$codeRow['amount'], 2);
                throw new Exception("El monto no coincide con el valor del código (Valor válido: \$$expected MXN).");
            }

            // 1. Marcar el código como utilizado
            $stmtUpdCode = $this->db->prepare('UPDATE codes SET is_used = 1, used_at = NOW() WHERE id = :id');
            $stmtUpdCode->execute([':id' => $codeRow['id']]);

            // 2. Sumar el monto al saldo de la cuenta
            $stmtUpdAcc = $this->db->prepare('UPDATE accounts SET balance = balance + :amt WHERE id = :acc');
            $stmtUpdAcc->execute([
                ':amt' => $normalizedAmount,
                ':acc' => $accountId,
            ]);

            // 3. Registrar el depósito en la tabla deposits
            $stmtInsDep = $this->db->prepare(
                'INSERT INTO deposits (account_id, code_id, amount) VALUES (:acc, :cid, :amt)'
            );
            $stmtInsDep->execute([
                ':acc' => $accountId,
                ':cid' => $codeRow['id'],
                ':amt' => $normalizedAmount,
            ]);

            $stmtBal = $this->db->prepare('SELECT balance FROM accounts WHERE id = :acc LIMIT 1');
            $stmtBal->execute([':acc' => $accountId]);
            $newBalance = $stmtBal->fetchColumn();

            $this->db->commit();

            return [
                'status' => true,
                'message' => 'Depósito por $' . number_format($normalizedAmount, 2) . ' MXN acreditado exitosamente.',
                'balance' => $newBalance !== false ? (string)$newBalance : null,
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }
}
