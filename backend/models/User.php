<?php
declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Registra un nuevo usuario (cliente o administrador) y crea su cuenta bancaria.
     */
    public function register(
        string $username,
        string $password,
        string $phone,
        bool $isAdmin,
        string $adminCode = ''
    ): array {
        $username = trim($username);
        $phone = trim($phone);
        $adminCode = trim($adminCode);

        if ($username === '' || $password === '' || $phone === '') {
            return ['status' => false, 'message' => 'Todos los campos obligatorios deben completarse.'];
        }
        if (mb_strlen($username) > 50) {
            return ['status' => false, 'message' => 'El nombre de usuario no puede exceder 50 caracteres.'];
        }
        if (mb_strlen($phone) > 20) {
            return ['status' => false, 'message' => 'El número telefónico no puede exceder 20 caracteres.'];
        }
        if (strlen($password) < 4) {
            return ['status' => false, 'message' => 'La contraseña debe tener al menos 4 caracteres.'];
        }

        $this->db->beginTransaction();
        try {
            $role = 'client';
            $codeId = null;

            if ($isAdmin) {
                if ($adminCode === '') {
                    throw new Exception("Debe ingresar el código de verificación de administrador.");
                }
                $stmtCode = $this->db->prepare(
                    "SELECT id FROM codes WHERE code = :code AND type = 'admin_reg' AND is_used = 0 LIMIT 1 FOR UPDATE"
                );
                $stmtCode->execute([':code' => $adminCode]);
                $codeRow = $stmtCode->fetch();
                if (!$codeRow) {
                    throw new Exception("El código de verificación de administrador es inválido o ya fue utilizado.");
                }
                $role = 'admin';
                $codeId = (int)$codeRow['id'];
            }

            // Verificar que el nombre de usuario no exista previamente
            $stmtCheck = $this->db->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
            $stmtCheck->execute([':username' => $username]);
            if ($stmtCheck->fetch()) {
                throw new Exception("El nombre de usuario '$username' ya se encuentra registrado.");
            }

            // Insertar usuario con contraseña encriptada (BCRYPT)
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $stmtUser = $this->db->prepare(
                "INSERT INTO users (username, password, phone, role) VALUES (:u, :p, :ph, :r)"
            );
            $stmtUser->execute([
                ':u' => $username,
                ':p' => $passwordHash,
                ':ph' => $phone,
                ':r' => $role,
            ]);
            $userId = (int)$this->db->lastInsertId();

            // Generar número de cuenta único de 12 dígitos
            $accountNumber = $this->generateUniqueAccountNumber();
            $stmtAcc = $this->db->prepare(
                "INSERT INTO accounts (user_id, account_number, balance) VALUES (:uid, :acc, 0.00)"
            );
            $stmtAcc->execute([
                ':uid' => $userId,
                ':acc' => $accountNumber,
            ]);

            if ($isAdmin && $codeId !== null) {
                $stmtUseCode = $this->db->prepare("UPDATE codes SET is_used = 1, used_at = NOW() WHERE id = :cid");
                $stmtUseCode->execute([':cid' => $codeId]);
            }

            $this->db->commit();
            $roleLabel = ($role === 'admin') ? 'Administrador' : 'Cliente';
            $formattedAcc = Account::formatAccountNumber($accountNumber);
            return [
                'status' => true,
                'message' => "Registro exitoso como $roleLabel. Su número de cuenta es: $formattedAcc",
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Genera un número de cuenta único verificando colisiones en MySQL.
     */
    private function generateUniqueAccountNumber(): string
    {
        do {
            $candidate = '4001' . str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare("SELECT id FROM accounts WHERE account_number = :acc LIMIT 1");
            $stmt->execute([':acc' => $candidate]);
        } while ($stmt->fetch());

        return $candidate;
    }

    /**
     * Autentica un usuario mediante INNER JOIN con su cuenta bancaria.
     */
    public function login(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['status' => false, 'message' => 'Ingrese usuario y contraseña.'];
        }

        $sql = "SELECT u.id, u.username, u.password, u.phone, u.role,
                       a.id AS account_id, a.account_number, a.balance
                FROM users u
                INNER JOIN accounts a ON u.id = a.user_id
                WHERE u.username = :username
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            $user['account_formatted'] = Account::formatAccountNumber((string)$user['account_number']);
            return ['status' => true, 'user' => $user];
        }

        return ['status' => false, 'message' => 'Credenciales incorrectas. Verifique usuario y contraseña.'];
    }

    /**
     * Obtiene clientes registrados (Vista de Administrador), con filtro opcional.
     */
    public function getAllClients(string $query = ''): array
    {
        $cleanQuery = trim($query);
        $sql = "SELECT u.id, u.username, u.phone, u.created_at,
                       a.id AS account_id, a.account_number, a.balance
                FROM users u
                INNER JOIN accounts a ON u.id = a.user_id
                WHERE u.role = 'client'";

        $params = [];
        if ($cleanQuery !== '') {
            $cleanAcc = Account::normalizeAccountInput($cleanQuery);
            $userTerm = '%' . Account::escapeLike($cleanQuery) . '%';
            $phoneTerm = '%' . Account::escapeLike($cleanQuery) . '%';
            $accTerm = '%' . Account::escapeLike($cleanAcc !== '' ? $cleanAcc : $cleanQuery) . '%';

            $sql .= " AND (u.username LIKE :q_user OR u.phone LIKE :q_phone OR a.account_number LIKE :q_acc)";
            $params = [
                ':q_user' => $userTerm,
                ':q_phone' => $phoneTerm,
                ':q_acc' => $accTerm,
            ];
        }

        $sql .= " ORDER BY u.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $clients = $stmt->fetchAll();
        foreach ($clients as &$client) {
            $client['account_formatted'] = Account::formatAccountNumber((string)$client['account_number']);
        }
        unset($client);

        return $clients;
    }

    /**
     * Elimina un cliente y su cuenta bancaria únicamente si su saldo actual es $0.00.
     */
    public function deleteClient(int $userId): array
    {
        if ($userId <= 0) {
            return ['status' => false, 'message' => 'ID de cliente inválido.'];
        }

        $this->db->beginTransaction();
        try {
            $sql = "SELECT u.id, u.username, u.role,
                           a.id AS account_id, a.balance
                    FROM users u
                    LEFT JOIN accounts a ON u.id = a.user_id
                    WHERE u.id = :uid
                    LIMIT 1 FOR UPDATE";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            $client = $stmt->fetch();

            if (!$client) {
                throw new Exception('Cliente no encontrado.');
            }
            if (($client['role'] ?? '') !== 'client') {
                throw new Exception('Solo se pueden eliminar cuentas de clientes.');
            }

            $balance = $client['balance'] !== null ? (float)$client['balance'] : 0.0;
            if (abs($balance) >= 0.005) {
                $formattedBalance = number_format($balance, 2);
                throw new Exception(
                    "No se puede eliminar al cliente '{$client['username']}' porque su cuenta tiene dinero ingresado (\$$formattedBalance MXN)."
                );
            }

            if ($client['account_id'] !== null) {
                $accountId = (int)$client['account_id'];

                $stmtTransfers = $this->db->prepare(
                    "DELETE FROM transfers WHERE sender_account_id = :acc_s OR receiver_account_id = :acc_r"
                );
                $stmtTransfers->execute([
                    ':acc_s' => $accountId,
                    ':acc_r' => $accountId,
                ]);

                $stmtDeposits = $this->db->prepare("DELETE FROM deposits WHERE account_id = :acc_d");
                $stmtDeposits->execute([':acc_d' => $accountId]);

                $stmtAccount = $this->db->prepare("DELETE FROM accounts WHERE id = :acc_id");
                $stmtAccount->execute([':acc_id' => $accountId]);
            }

            $stmtUser = $this->db->prepare("DELETE FROM users WHERE id = :uid AND role = 'client'");
            $stmtUser->execute([':uid' => $userId]);
            if ($stmtUser->rowCount() < 1) {
                throw new Exception('No se pudo eliminar el cliente seleccionado.');
            }

            $this->db->commit();
            return [
                'status' => true,
                'message' => "Cliente '{$client['username']}' eliminado correctamente de la base de datos.",
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }
}
