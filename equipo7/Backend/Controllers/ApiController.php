<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../Config/DataBase.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Account.php';
require_once __DIR__ . '/../Models/Deposit.php';
require_once __DIR__ . '/../Models/Transfer.php';
require_once __DIR__ . '/../Models/Code.php';

try {
    $database = new Database();
    $db = $database->conectar();

    $userModel = new User($db);
    $accountModel = new Account($db);
    $depositModel = new Deposit($db);
    $transferModel = new Transfer($db);
    $codeModel = new Code($db);

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput ?: '', true);
    $input = is_array($jsonInput) ? $jsonInput : $_POST;

    $action = $_GET['action'] ?? ($input['action'] ?? '');

    switch ($action) {
        case 'register':
            $isAdmin = isset($input['is_admin'])
                ? (bool)$input['is_admin']
                : (($input['role'] ?? 'client') === 'admin');

            $res = $userModel->register(
                (string)($input['username'] ?? ''),
                (string)($input['password'] ?? ''),
                (string)($input['phone'] ?? ''),
                $isAdmin,
                (string)($input['admin_code'] ?? '')
            );

            if ($res['status']) {
                $_SESSION['session_user'] = $res['user'];
                $_SESSION['user'] = $res['user'];
                $_SESSION['user_id'] = $res['user']['id_user'];
            }

            echo json_encode($res);
            break;

        case 'login':
            $res = $userModel->login(
                (string)($input['username'] ?? ''),
                (string)($input['password'] ?? ''),
                (string)($input['admin_code'] ?? '')
            );

            if ($res['status']) {
                $_SESSION['session_user'] = $res['user'];
                $_SESSION['user'] = $res['user'];
                $_SESSION['user_id'] = $res['user']['id_user'];
            }

            echo json_encode($res);
            break;

        case 'logout':
            session_unset();
            session_destroy();
            echo json_encode([
                'status' => true,
                'message' => 'Sesión cerrada correctamente.'
            ]);
            break;

        case 'account':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser) {
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'Debes iniciar sesión.']);
                break;
            }
            $client = $userModel->getClientById((int)$sessionUser['id_user']);
            echo json_encode([
                'status' => (bool)$client,
                'account' => $client,
                'message' => $client ? 'Cuenta obtenida.' : 'Cuenta no encontrada.'
            ]);
            break;

        case 'generate_code':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser) {
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'Debes iniciar sesión.']);
                break;
            }
            $code = $codeModel->generate((int)$sessionUser['id_user']);
            echo json_encode([
                'status' => true,
                'code' => $code,
                'message' => 'Código de seguridad generado (válido por 10 minutos).'
            ]);
            break;

        case 'deposit':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'client') {
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'Debes iniciar sesión como cliente.']);
                break;
            }
            $res = $depositModel->create(
                (int)$sessionUser['id_user'],
                (float)($input['amount'] ?? 0),
                (string)($input['security_code'] ?? '')
            );
            echo json_encode($res);
            break;

        case 'transfer':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'client') {
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'Debes iniciar sesión como cliente.']);
                break;
            }
            $res = $transferModel->create(
                (int)$sessionUser['id_user'],
                (string)($input['recipient'] ?? ''),
                (float)($input['amount'] ?? 0),
                (string)($input['security_code'] ?? '')
            );
            echo json_encode($res);
            break;

        case 'movements':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser) {
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'Debes iniciar sesión.']);
                break;
            }
            $acc = $accountModel->getByUserId((int)$sessionUser['id_user']);
            $movements = $acc ? $accountModel->getMovementsByAccountId((int)$acc['id_account']) : [];
            echo json_encode([
                'status' => true,
                'movements' => $movements,
            ]);
            break;

        case 'clients':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Acceso exclusivo para administradores.']);
                break;
            }
            echo json_encode([
                'status' => true,
                'clients' => $userModel->getAllClients(),
            ]);
            break;

        case 'delete_client':
            $sessionUser = $_SESSION['session_user'] ?? null;
            if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Acceso exclusivo para administradores.']);
                break;
            }
            $res = $userModel->deleteClient((int)($input['client_id'] ?? 0));
            echo json_encode($res);
            break;

        default:
            echo json_encode([
                'status' => false,
                'message' => 'Acción no válida.'
            ]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Error en el servidor: ' . $e->getMessage(),
    ]);
}
