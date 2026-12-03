<?php

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'status' => true,
    'message' => 'Backend del sistema bancario ONYX conectado correctamente.',
    'endpoints' => [
        'register' => 'Controllers/ApiController.php?action=register',
        'login' => 'Controllers/ApiController.php?action=login',
        'logout' => 'Controllers/ApiController.php?action=logout',
        'account' => 'Controllers/ApiController.php?action=account',
        'generate_code' => 'Controllers/ApiController.php?action=generate_code',
        'deposit' => 'Controllers/ApiController.php?action=deposit',
        'transfer' => 'Controllers/ApiController.php?action=transfer',
        'movements' => 'Controllers/ApiController.php?action=movements',
        'clients' => 'Controllers/ApiController.php?action=clients',
        'delete_client' => 'Controllers/ApiController.php?action=delete_client',
    ],
]);
