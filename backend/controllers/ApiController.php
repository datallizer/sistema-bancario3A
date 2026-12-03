<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/DataBase.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Account.php';
require_once __DIR__ . '/../models/Deposit.php';
require_once __DIR__ . '/../models/Transfer.php';

class ApiAuthException extends Exception
{
    public int $httpCode;
    public bool $isExpired;

    public function __construct(string $message, int $httpCode = 401, bool $isExpired = true)
    {
        parent::__construct($message);
        $this->httpCode = $httpCode;
        $this->isExpired = $isExpired;
    }
}

/**
 * Sincroniza la sesión activa con el estado actual del usuario en base de datos.
 */
function refreshSessionUser(Account $accountModel): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }
    $fresh = $accountModel->getAccountByUserId((int)$_SESSION['user']['id']);
    if (!$fresh) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['user']['username'] = $fresh['username'];
    $_SESSION['user']['phone'] = $fresh['phone'];
    $_SESSION['user']['role'] = $fresh['role'];
    $_SESSION['user']['account_id'] = $fresh['account_id'];
    $_SESSION['user']['account_number'] = $fresh['account_number'];
    $_SESSION['user']['account_formatted'] = $fresh['account_formatted'];
    $_SESSION['user']['balance'] = $fresh['balance'];
    return $_SESSION['user'];
}

/**
 * Verifica que exista una sesión autenticada para endpoints protegidos.
 */
function requireAuthenticatedUser(Account $accountModel): array
{
    $user = refreshSessionUser($accountModel);
    if (!$user) {
        throw new ApiAuthException('Su sesión ha expirado. Inicie sesión nuevamente.', 401, true);
    }
    return $user;
}

/**
 * Verifica privilegios de administrador en la sesión activa.
 */
function requireAdminSession(Account $accountModel): array
{
    $user = requireAuthenticatedUser($accountModel);
    if (($user['role'] ?? '') !== 'admin') {
        throw new ApiAuthException('Acceso denegado. Se requieren privilegios de administrador.', 403, false);
    }
    return $user;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $userModel = new User($db);
    $accountModel = new Account($db);
    $depositModel = new Deposit($db);
    $transferModel = new Transfer($db);

    $rawInput = file_get_contents('php://input');
    $decoded = $rawInput !== false ? json_decode($rawInput, true) : null;
    $input = is_array($decoded) ? $decoded : [];
    $action = (string)($_GET['action'] ?? ($input['action'] ?? ''));

    switch ($action) {
        case 'register':
            $res = $userModel->register(
                (string)($input['username'] ?? ''),
                (string)($input['password'] ?? ''),
                (string)($input['phone'] ?? ''),
                (bool)($input['is_admin'] ?? false),
                (string)($input['admin_code'] ?? '')
            );
            echo json_encode($res);
            break;

        case 'login':
            $res = $userModel->login(
                (string)($input['username'] ?? ''),
                (string)($input['password'] ?? '')
            );
            if ($res['status']) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['user'] = $res['user'];
            }
            echo json_encode($res);
            break;

        case 'logout':
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
            echo json_encode(['status' => true, 'message' => 'Sesión cerrada correctamente.']);
            break;

        case 'session_info':
            $sessionUser = refreshSessionUser($accountModel);
            if (!$sessionUser) {
                echo json_encode(['status' => false, 'message' => 'No hay sesión activa.']);
                break;
            }
            echo json_encode(['status' => true, 'user' => $sessionUser]);
            break;

        case 'search_clients':
            $sessionUser = requireAuthenticatedUser($accountModel);
            $q = (string)($input['query'] ?? '');
            $accId = (int)$sessionUser['account_id'];
            echo json_encode([
                'status' => true,
                'results' => $accountModel->searchRecipients($q, $accId),
            ]);
            break;

        case 'transfer':
            $sessionUser = requireAuthenticatedUser($accountModel);
            $res = $transferModel->executeTransfer(
                (int)$sessionUser['account_id'],
                (string)($input['target'] ?? ''),
                (float)($input['amount'] ?? 0)
            );
            if ($res['status'] && isset($res['balance'])) {
                $_SESSION['user']['balance'] = $res['balance'];
            }
            echo json_encode($res);
            break;

        case 'deposit':
            $sessionUser = requireAuthenticatedUser($accountModel);
            $res = $depositModel->makeDeposit(
                (int)$sessionUser['account_id'],
                (float)($input['amount'] ?? 0),
                (string)($input['code'] ?? '')
            );
            if ($res['status'] && isset($res['balance'])) {
                $_SESSION['user']['balance'] = $res['balance'];
            }
            echo json_encode($res);
            break;

        case 'history':
        case 'movements':
            $sessionUser = requireAuthenticatedUser($accountModel);
            $targetAccId = (int)$sessionUser['account_id'];
            echo json_encode([
                'status' => true,
                'movements' => $transferModel->getAccountMovements($targetAccId),
            ]);
            break;

        case 'admin_clients':
            requireAdminSession($accountModel);
            $query = (string)($input['query'] ?? '');
            echo json_encode([
                'status' => true,
                'clients' => $userModel->getAllClients($query),
            ]);
            break;

        case 'client_details':
        case 'admin_client_detail':
            requireAdminSession($accountModel);
            $clientUserId = (int)($input['user_id'] ?? 0);
            $clientInfo = $accountModel->getAccountByUserId($clientUserId);
            if (!$clientInfo || $clientInfo['role'] !== 'client') {
                throw new Exception('Cliente no encontrado.');
            }
            $movements = $transferModel->getAccountMovements((int)$clientInfo['account_id']);
            echo json_encode([
                'status' => true,
                'client' => $clientInfo,
                'movements' => $movements,
            ]);
            break;

        case 'delete_client':
        case 'admin_delete_client':
            requireAdminSession($accountModel);
            $clientUserId = (int)($input['user_id'] ?? 0);
            echo json_encode($userModel->deleteClient($clientUserId));
            break;

        default:
            echo json_encode(['status' => false, 'message' => 'Acción API no válida.']);
            break;
    }
} catch (ApiAuthException $e) {
    http_response_code($e->httpCode);
    $payload = ['status' => false, 'message' => $e->getMessage()];
    if ($e->isExpired) {
        $payload['auth'] = false;
    }
    echo json_encode($payload);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => $e->getMessage()]);
}
