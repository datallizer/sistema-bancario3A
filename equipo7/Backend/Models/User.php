<?php

require_once __DIR__ . '/Account.php';

class User {

    public const ADMIN_ACCESS_CODE = 'ONYX-ADM-9482';

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public static function isAdminRole(string $role): bool {
        $r = strtolower(trim($role));
        return $r === 'administrador' || $r === 'admin';
    }

    public static function initials(string $name): string {
        $clean = trim($name);
        if ($clean === '') {
            return 'OX';
        }
        $parts = preg_split('/\s+/', $clean) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }
        return strtoupper(mb_substr($clean, 0, 2));
    }

    private function verifyPassword(string $plainPassword, string $storedPassword, int $userId): bool {
        if ($storedPassword === '') {
            return false;
        }

        if (password_verify($plainPassword, $storedPassword)) {
            return true;
        }

        // Compatibilidad con contraseñas de prueba en texto plano del script SQL inicial
        $looksHashed = str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$argon');
        if (!$looksHashed && hash_equals($storedPassword, $plainPassword)) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $upd = $this->db->prepare("UPDATE Users SET password = :p WHERE id_user = :id");
            $upd->execute([':p' => $newHash, ':id' => $userId]);
            return true;
        }

        return false;
    }

    private function generateUniqueAccountNumber(): string {
        for ($i = 0; $i < 10; $i++) {
            $candidate = '10' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare("SELECT id_account FROM Accounts WHERE account_number = :acc LIMIT 1");
            $stmt->execute([':acc' => $candidate]);
            if (!$stmt->fetch()) {
                return $candidate;
            }
        }
        return '10' . substr((string)time(), -6);
    }

    public function register(
        string $username,
        string $password,
        string $phone,
        bool $isAdmin,
        string $adminCode = ''
    ): array {
        $cleanUser = trim($username);
        $cleanPhoneInput = trim($phone);
        $digitsPhone = preg_replace('/\D+/', '', $cleanPhoneInput) ?? '';

        if ($cleanUser === '' || trim($password) === '' || $cleanPhoneInput === '') {
            return [
                'status' => false,
                'message' => 'Nombre de usuario, contraseña y número telefónico son obligatorios.'
            ];
        }

        if (strlen($password) < 4) {
            return [
                'status' => false,
                'message' => 'La contraseña debe tener al menos 4 caracteres.'
            ];
        }

        if (strlen($digitsPhone) < 10) {
            return [
                'status' => false,
                'message' => 'Ingresa un número telefónico válido de al menos 10 dígitos.'
            ];
        }

        // Ajustar a VARCHAR(15) de la tabla Users
        $storedPhone = strlen($cleanPhoneInput) <= 15 ? $cleanPhoneInput : substr($digitsPhone, 0, 15);

        if ($isAdmin && trim($adminCode) !== self::ADMIN_ACCESS_CODE) {
            return [
                'status' => false,
                'message' => 'Código inválido. El código válido es ' . self::ADMIN_ACCESS_CODE . '.'
            ];
        }

        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare("SELECT id_user FROM Users WHERE LOWER(username) = LOWER(:u) LIMIT 1");
            $check->execute([':u' => $cleanUser]);
            if ($check->fetch()) {
                throw new Exception('Ese nombre de usuario ya está registrado.');
            }

            $roleDb = $isAdmin ? 'administrador' : 'cliente';
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmtUser = $this->db->prepare(
                "INSERT INTO Users (username, password, phone, role)
                 VALUES (:u, :p, :ph, :r)"
            );
            $stmtUser->execute([
                ':u' => $cleanUser,
                ':p' => $hash,
                ':ph' => $storedPhone,
                ':r' => $roleDb,
            ]);

            $userId = (int)$this->db->lastInsertId();
            $accountNumber = null;

            if (!$isAdmin) {
                $accountNumber = $this->generateUniqueAccountNumber();
                $stmtAcc = $this->db->prepare(
                    "INSERT INTO Accounts (account_number, balance, id_user)
                     VALUES (:acc, 0.00, :uid)"
                );
                $stmtAcc->execute([
                    ':acc' => $accountNumber,
                    ':uid' => $userId,
                ]);
            }

            $this->db->commit();

            return [
                'status' => true,
                'message' => $isAdmin
                    ? 'Cuenta de administrador registrada correctamente.'
                    : "Registro exitoso. Cuenta asignada: {$accountNumber}",
                'user' => [
                    'id' => $userId,
                    'id_user' => $userId,
                    'username' => $cleanUser,
                    'phone' => $storedPhone,
                    'role' => $isAdmin ? 'admin' : 'client',
                    'db_role' => $roleDb,
                    'full_name' => $cleanUser,
                    'account_number' => $accountNumber,
                ],
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function login(string $username, string $password, string $adminCode = ''): array {
        $cleanUser = trim($username);
        $cleanAdminCode = trim($adminCode);

        if ($cleanUser === '' || trim($password) === '') {
            return [
                'status' => false,
                'message' => 'Ingresa tu usuario y contraseña.'
            ];
        }

        $stmt = $this->db->prepare(
            "SELECT u.id_user, u.username, u.password, u.phone, u.role,
                    a.id_account, a.account_number, a.balance
             FROM Users u
             LEFT JOIN Accounts a ON u.id_user = a.id_user
             WHERE LOWER(u.username) = LOWER(:u)
             LIMIT 1"
        );
        $stmt->execute([':u' => $cleanUser]);
        $row = $stmt->fetch();

        if (!$row || !$this->verifyPassword($password, (string)$row['password'], (int)$row['id_user'])) {
            return [
                'status' => false,
                'message' => 'Usuario o contraseña incorrectos.'
            ];
        }

        $isAdmin = self::isAdminRole((string)$row['role']);

        if ($isAdmin) {
            if ($cleanAdminCode !== self::ADMIN_ACCESS_CODE) {
                return [
                    'status' => false,
                    'message' => 'Código de acceso administrativo inválido.'
                ];
            }
        } elseif ($cleanAdminCode !== '') {
            return [
                'status' => false,
                'message' => 'Esta cuenta pertenece a un cliente; deja vacío el código de administrador.'
            ];
        }

        return [
            'status' => true,
            'message' => 'Inicio de sesión exitoso.',
            'user' => [
                'id' => (int)$row['id_user'],
                'id_user' => (int)$row['id_user'],
                'username' => $row['username'],
                'phone' => $row['phone'],
                'role' => $isAdmin ? 'admin' : 'client',
                'db_role' => $row['role'],
                'full_name' => $row['username'],
                'id_account' => $row['id_account'] !== null ? (int)$row['id_account'] : null,
                'account_number' => $row['account_number'],
                'balance' => $row['balance'] !== null ? (float)$row['balance'] : 0.00,
            ],
        ];
    }

    public function getClientById(int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT u.id_user, u.username, u.phone, u.role,
                    a.id_account, a.account_number, a.balance
             FROM Users u
             INNER JOIN Accounts a ON u.id_user = a.id_user
             WHERE u.id_user = :uid
               AND LOWER(u.role) IN ('cliente', 'client')
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $accountModel = new Account($this->db);
        $movements = $accountModel->getMovementsByAccountId((int)$row['id_account'], 50);

        return [
            'id' => (string)$row['id_user'],
            'id_user' => (int)$row['id_user'],
            'id_account' => (int)$row['id_account'],
            'name' => $row['username'],
            'initials' => self::initials((string)$row['username']),
            'username' => $row['username'],
            'phone' => $row['phone'],
            'account' => $row['account_number'],
            'account_number' => $row['account_number'],
            'clabe' => Account::formatClabe((string)$row['account_number']),
            'balance' => (float)$row['balance'],
            'member_since' => 'Activa en MySQL',
            'movements' => $movements,
        ];
    }

    public function getAllClients(): array {
        $stmt = $this->db->query(
            "SELECT u.id_user, u.username, u.phone, u.role,
                    a.id_account, a.account_number, a.balance
             FROM Users u
             INNER JOIN Accounts a ON u.id_user = a.id_user
             WHERE LOWER(u.role) IN ('cliente', 'client')
             ORDER BY u.id_user ASC"
        );
        $rows = $stmt->fetchAll();

        $accountModel = new Account($this->db);
        $clients = [];

        foreach ($rows as $row) {
            $clients[] = [
                'id' => (string)$row['id_user'],
                'id_user' => (int)$row['id_user'],
                'id_account' => (int)$row['id_account'],
                'name' => $row['username'],
                'initials' => self::initials((string)$row['username']),
                'username' => $row['username'],
                'phone' => $row['phone'],
                'account' => $row['account_number'],
                'account_number' => $row['account_number'],
                'clabe' => Account::formatClabe((string)$row['account_number']),
                'balance' => (float)$row['balance'],
                'member_since' => 'Activa en MySQL',
                'movements' => $accountModel->getMovementsByAccountId((int)$row['id_account'], 20),
            ];
        }

        return $clients;
    }

    public function deleteClient(int $userId): array {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT u.id_user, u.role, a.balance
                 FROM Users u
                 INNER JOIN Accounts a ON u.id_user = a.id_user
                 WHERE u.id_user = :uid
                 FOR UPDATE"
            );
            $stmt->execute([':uid' => $userId]);
            $row = $stmt->fetch();

            if (!$row || self::isAdminRole((string)$row['role'])) {
                throw new Exception('No se encontró el cliente especificado.');
            }

            if (round((float)$row['balance'], 2) !== 0.0) {
                throw new Exception('Solo se puede eliminar un cliente con saldo exactamente igual a $0.00.');
            }

            $del = $this->db->prepare("DELETE FROM Users WHERE id_user = :uid");
            $del->execute([':uid' => $userId]);

            $this->db->commit();

            return [
                'status' => true,
                'message' => 'Cliente eliminado correctamente (saldo en $0.00).'
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
