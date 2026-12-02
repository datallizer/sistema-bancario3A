<?php
declare(strict_types=1);
class Deposit {
private PDO $db;
public function __construct(PDO $db) {
$this->db = $db;
}
/**
* Acredita el saldo y registra la operación de depósito.
*/
public function makeDeposit(int $accountId, float $amount): array {
if ($amount <= 0) {
return ['status' => false, 'message' => 'La cantidad a ingresar debe ser mayor a $0.00.'];
}
$this->db->beginTransaction();
try {
$stmtAcc = $this->db->prepare("SELECT id FROM accounts WHERE id = :acc LIMIT 1 FOR UPDATE");
$stmtAcc->execute([':acc' => $accountId]);
if (!$stmtAcc->fetch()) {
throw new Exception("La cuenta destino no existe.");
}
// 1. Sumar el monto al saldo de la cuenta
$stmtUpdAcc = $this->db->prepare("UPDATE accounts SET balance = balance + :amt WHERE id = :acc");
$stmtUpdAcc->execute([
':amt' => $amount,
':acc' => $accountId
]);
// 2. Registrar el depósito en la tabla deposits
$stmtInsDep = $this->db->prepare(
"INSERT INTO deposits (account_id, amount) VALUES (:acc, :amt)"
);
$stmtInsDep->execute([
':acc' => $accountId,
':amt' => $amount
]);
$this->db->commit();
return [
'status' => true,
'message' => 'Depósito por $' . number_format($amount, 2) . ' MXN acreditado exitosamente.'
];
} catch (Exception $e) {
$this->db->rollBack();
return ['status' => false, 'message' => $e->getMessage()];
}
}
}
?>