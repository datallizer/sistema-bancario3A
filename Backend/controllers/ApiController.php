<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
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
 * Cierra la sesión actual de forma segura y limpia la cookie en el navegador.
 */
function clearActiveSession(): void
{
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
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Verifica que exista una sesión autenticada para endpoints protegidos.
 */
function requireAuthenticatedUser(): array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        throw new ApiAuthException('Su sesión ha expirado. Inicie sesión nuevamente.', 401, true);
    }
    return $_SESSION['user'];
}

/**
 * Verifica que la sesión activa pertenezca a un cliente.
 */
function requireClientSession(string $message = 'Solo las cuentas de cliente pueden realizar esta operación.'): array
{
    $user = requireAuthenticatedUser();
    if (($user['role'] ?? '') !== 'client') {
        throw new ApiAuthException($message, 403, false);
    }
    return $user;
}

/**
 * Verifica privilegios de administrador en la sesión activa.
 */
function requireAdminSession(): array
{
    $user = requireAuthenticatedUser();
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
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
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
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'logout':
            clearActiveSession();
            echo json_encode(['status' => true, 'message' => 'Sesión cerrada correctamente.'], JSON_UNESCAPED_UNICODE);
            break;

        case 'session_info':
            if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
                echo json_encode(['status' => false, 'message' => 'No hay sesión activa.'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $fresh = $accountModel->getAccountByUserId((int)($_SESSION['user']['id'] ?? 0));
            if (!$fresh) {
                clearActiveSession();
                echo json_encode(['status' => false, 'message' => 'La cuenta ya no existe.'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $_SESSION['user']['username'] = $fresh['username'];
            $_SESSION['user']['phone'] = $fresh['phone'];
            $_SESSION['user']['role'] = $fresh['role'];
            $_SESSION['user']['account_id'] = $fresh['account_id'];
            $_SESSION['user']['account_number'] = $fresh['account_number'];
            $_SESSION['user']['account_formatted'] = $fresh['account_formatted'];
            $_SESSION['user']['balance'] = $fresh['balance'];
            echo json_encode(['status' => true, 'user' => $_SESSION['user']], JSON_UNESCAPED_UNICODE);
            break;

        case 'search_clients':
            $sessionUser = requireAuthenticatedUser();
            $q = (string)($input['query'] ?? '');
            $accId = (int)$sessionUser['account_id'];
            echo json_encode([
                'status' => true,
                'results' => $accountModel->searchRecipients($q, $accId),
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'send_sms_code':
            $sessionUser = requireClientSession('Solo las cuentas de cliente pueden solicitar códigos de operación.');
            $operation = (string)($input['operation'] ?? '');
            $amount = (float)($input['amount'] ?? 0);
            $senderAccId = (int)$sessionUser['account_id'];
            $phone = (string)($sessionUser['phone'] ?? '');
            $last4 = strlen($phone) >= 4 ? substr($phone, -4) : $phone;
            $phoneMasked = '•••• ' . $last4;

            if ($operation === 'deposit') {
                $smsCode = $depositModel->createSmsDepositCode($amount);
                echo json_encode([
                    'status' => true,
                    'message' => "Código de validación enviado por SMS al número $phoneMasked.",
                    'demo_code' => $smsCode,
                    'phone_masked' => $phoneMasked,
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            if ($operation === 'transfer') {
                $target = trim((string)($input['target'] ?? ''));
                $precheck = $transferModel->validateTransferPrecheck($senderAccId, $target, $amount);
                if (!$precheck['status']) {
                    echo json_encode($precheck, JSON_UNESCAPED_UNICODE);
                    break;
                }

                $smsCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $_SESSION['sms_transfer'] = [
                    'code' => $smsCode,
                    'account_id' => $senderAccId,
                    'target' => $target,
                    'target_normalized' => Account::normalizeAccountInput(ltrim($target, '@')),
                    'receiver_username' => $precheck['receiver']['username'],
                    'receiver_account' => $precheck['receiver']['account_number'],
                    'amount' => round($amount, 2),
                    'expires_at' => time() + 300,
                ];

                echo json_encode([
                    'status' => true,
                    'message' => "Código de validación enviado por SMS al número $phoneMasked.",
                    'demo_code' => $smsCode,
                    'phone_masked' => $phoneMasked,
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            throw new Exception('Tipo de operación SMS no válido.');

        case 'transfer':
            $sessionUser = requireClientSession('Solo las cuentas de cliente pueden realizar transferencias.');
            $senderAccId = (int)$sessionUser['account_id'];
            $target = trim((string)($input['target'] ?? ''));
            $amount = (float)($input['amount'] ?? 0);
            $smsCode = trim((string)($input['sms_code'] ?? $input['code'] ?? ''));

            if ($smsCode === '') {
                throw new Exception('Debe ingresar el código de validación enviado por SMS.');
            }

            $pendingSms = $_SESSION['sms_transfer'] ?? null;
            if (!is_array($pendingSms) || (int)$pendingSms['account_id'] !== $senderAccId) {
                throw new Exception('Primero solicite el código de validación por SMS.');
            }
            if (time() > (int)$pendingSms['expires_at']) {
                unset($_SESSION['sms_transfer']);
                throw new Exception('El código SMS ha expirado. Solicite uno nuevo.');
            }

            $normalizedTarget = Account::normalizeAccountInput(ltrim($target, '@'));
            $matchesTarget = ($target === $pendingSms['target'])
                || ($normalizedTarget === $pendingSms['target_normalized'])
                || (ltrim($target, '@') === $pendingSms['receiver_username'])
                || ($normalizedTarget === $pendingSms['receiver_account']);

            if (!$matchesTarget || abs((float)$pendingSms['amount'] - $amount) > 0.001) {
                throw new Exception('Los datos de la transferencia cambiaron después de enviar el SMS. Solicite un nuevo código.');
            }
            if (!hash_equals((string)$pendingSms['code'], $smsCode)) {
                throw new Exception('El código SMS ingresado es incorrecto.');
            }

            $res = $transferModel->executeTransfer($senderAccId, $target, $amount);
            if ($res['status']) {
                unset($_SESSION['sms_transfer']);
                $fresh = $accountModel->getAccountByUserId((int)$sessionUser['id']);
                if ($fresh) {
                    $_SESSION['user']['balance'] = $fresh['balance'];
                    $res['balance'] = $fresh['balance'];
                }
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'deposit':
            $sessionUser = requireClientSession('Solo las cuentas de cliente pueden realizar depósitos.');
            $res = $depositModel->makeDeposit(
                (int)$sessionUser['account_id'],
                (float)($input['amount'] ?? 0),
                (string)($input['code'] ?? '')
            );
            if ($res['status']) {
                $fresh = $accountModel->getAccountByUserId((int)$sessionUser['id']);
                if ($fresh) {
                    $_SESSION['user']['balance'] = $fresh['balance'];
                    $res['balance'] = $fresh['balance'];
                }
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'history':
        case 'movements':
            $sessionUser = requireAuthenticatedUser();
            $targetAccId = (int)$sessionUser['account_id'];
            echo json_encode([
                'status' => true,
                'movements' => $transferModel->getAccountMovements($targetAccId),
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'admin_clients':
            requireAdminSession();
            $query = (string)($input['query'] ?? ($_GET['query'] ?? ''));
            echo json_encode([
                'status' => true,
                'clients' => $userModel->getAllClients($query),
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'client_details':
        case 'admin_client_detail':
            requireAdminSession();
            $clientUserId = (int)($input['user_id'] ?? ($_GET['user_id'] ?? ($input['id'] ?? ($_GET['id'] ?? 0))));
            $clientInfo = $accountModel->getAccountByUserId($clientUserId);
            if (!$clientInfo || $clientInfo['role'] !== 'client') {
                throw new Exception('Cliente no encontrado.');
            }
            $movements = $transferModel->getAccountMovements((int)$clientInfo['account_id']);
            echo json_encode([
                'status' => true,
                'client' => $clientInfo,
                'movements' => $movements,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'admin_delete_client':
            requireAdminSession();
            $clientUserId = (int)($input['user_id'] ?? 0);
            $res = $userModel->deleteClient($clientUserId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['status' => false, 'message' => 'Acción API no válida.'], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (ApiAuthException $e) {
    http_response_code($e->httpCode);
    $payload = ['status' => false, 'message' => $e->getMessage()];
    if ($e->isExpired) {
        $payload['auth'] = false;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
