<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ADMIN_ACCESS_CODE = 'ONIX-ADM-9482';

function format_money(float $amount): string {
    return number_format($amount, 2, '.', ',');
}

function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function init_onyx_data(): void {
    if (!isset($_SESSION['clients'])) {$_SESSION['clients'] = [
            [
                'id' => 'cli-1',
                'name' => 'Alex Morgan',
                'initials' => 'AM',
                'username' => 'alex.morgan',
                'phone' => '+52 55 0928 4102',
                'account' => '•••• 4821',
                'clabe' => '646 180 190284021 7',
                'balance' => 124860.50,
                'member_since' => '15 de enero de 2024',
                'movements' => [
                    ['id' => 'ONX-90481', 'type' => 'Depósito', 'description' => 'Depósito a cuenta', 'date' => '18 Jun, 10:42', 'amount' => 8500.00, 'direction' => 'in'],
                    ['id' => 'ONX-90450', 'type' => 'Transferencia', 'description' => 'A Elena Ruiz · •• 1039', 'date' => '17 Jun, 16:20', 'amount' => 2140.00, 'direction' => 'out'],
                    ['id' => 'ONX-90419', 'type' => 'Transferencia', 'description' => 'A Nova Servicios · •• 8814', 'date' => '16 Jun, 09:12', 'amount' => 780.50, 'direction' => 'out'],
                    ['id' => 'ONX-90388', 'type' => 'Depósito', 'description' => 'Depósito a cuenta', 'date' => '14 Jun, 12:06', 'amount' => 12000.00, 'direction' => 'in'],
                ],
            ],
            [
                'id' => 'cli-2',
                'name' => 'Elena Ruiz',
                'initials' => 'ER',
                'username' => 'elena.ruiz',
                'phone' => '+52 55 6134 8021',
                'account' => '•••• 1039',
                'clabe' => '646 180 190284021 2',
                'balance' => 0.00,
                'member_since' => '12 de marzo de 2023',
                'movements' => [
                    ['id' => 'ONX-90210', 'type' => 'Transferencia', 'description' => 'Retiro total a cuenta externa', 'date' => '10 Jun, 11:15', 'amount' => 4500.00, 'direction' => 'out'],
                ],
            ],
            [
                'id' => 'cli-3',
                'name' => 'Mateo Salas',
                'initials' => 'MS',
                'username' => 'mateo.salas',
                'phone' => '+52 55 3910 2774',
                'account' => '•••• 7750',
                'clabe' => '646 180 190284021 5',
                'balance' => 42318.20,
                'member_since' => '04 de agosto de 2024',
                'movements' => [
                    ['id' => 'ONX-90190', 'type' => 'Depósito', 'description' => 'Depósito a cuenta', 'date' => '12 Jun, 09:00', 'amount' => 42318.20, 'direction' => 'in'],
                ],
            ],
            [
                'id' => 'cli-4',
                'name' => 'Sara Núñez',
                'initials' => 'SN',
                'username' => 'sara.nunez',
                'phone' => '+52 55 9011 8430',
                'account' => '•••• 2297',
                'clabe' => '646 180 190284021 9',
                'balance' => 8240.00,
                'member_since' => '22 de noviembre de 2024',
                'movements' => [
                    ['id' => 'ONX-90150', 'type' => 'Depósito', 'description' => 'Depósito a cuenta', 'date' => '08 Jun, 17:45', 'amount' => 8240.00, 'direction' => 'in'],
                ],
            ],
        ];
    }

    if (!isset($_SESSION['session_user'])) {$_SESSION['session_user'] = [
            'id' => 'cli-1',
            'username' => 'alex.morgan',
            'phone' => '+52 55 0928 4102',
            'role' => 'client',
            'full_name' => 'Alex Morgan',
        ];
    }
}

function get_current_client(): array {
    $session =$_SESSION['session_user'];
    foreach ($_SESSION['clients'] as$client) {
        if ($client['id'] ===$session['id'] || strcasecmp($client['username'],$session['username']) === 0) {
            return $client;
        }
    }
    return $_SESSION['clients'][0];
}

function render_movement_rows(array $movements, int $limit = 4): void {$items = array_slice($movements, 0,$limit);
    if (empty($items)) {
        echo '<p class="onyx-muted small py-3 mb-0">No hay movimientos registrados.</p>';
        return;
    }

    foreach ($items as$mov) {
        $isIn = ($mov['direction'] === 'in');
        $badgeClass =$isIn ? 'onyx-move-icon in' : 'onyx-move-icon';
        $symbol =$isIn ? '↙' : '↗';
        $amountClass =$isIn ? 'amount-in' : 'amount-out';
        $sign =$isIn ? '+' : '−';
        echo '<div class="onyx-movement-row">';
        echo '  <span class="' . $badgeClass . '">' . $symbol . '</span>';
        echo '  <div class="min-w-0">';
        echo '    <div class="fw-semibold small">' . h($mov['type']) . '</div>';
        echo '    <div class="onyx-muted text-truncate" style="font-size: 0.78rem;">' . h($mov['description']) . '</div>';
        echo '  </div>';
        echo '  <div class="d-none d-sm-block onyx-muted" style="font-size: 0.75rem;">';
        echo '    <div>' . h($mov['id']) . '</div>';
        echo '    <div>' . h($mov['date']) . '</div>';
        echo '  </div>';
        echo '  <div class="text-end ' . $amountClass . '" style="font-size: 0.85rem;">';
        echo      $sign . '$' . format_money((float)$mov['amount']);
        echo '  </div>';
        echo '</div>';
    }
}