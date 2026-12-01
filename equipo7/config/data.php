<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ADMIN_ACCESS_CODE = 'ONYX-ADM-9482';

function format_money(float $amount): string {
    return number_format($amount, 2, '.', ',');
}

function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function init_onyx_data(): void {
    if (!isset($_SESSION['clients'])) {
        $_SESSION['clients'] = [];
    }
}

function get_current_client(): ?array {
    $session = $_SESSION['session_user'] ?? null;
    if (!$session || empty($_SESSION['clients'])) {
        return null;
    }
    foreach ($_SESSION['clients'] as $client) {
        if (
            (isset($session['id']) && $client['id'] === $session['id']) ||
            (isset($session['username']) && strcasecmp((string)$client['username'], (string)$session['username']) === 0)
        ) {
            return $client;
        }
    }
    return null;
}

function render_movement_rows(array $movements, int $limit = 4): void {
    $items = array_slice($movements, 0, $limit);
    if (empty($items)) {
        echo '<p class="onyx-muted small py-3 mb-0">No hay movimientos registrados.</p>';
        return;
    }

    foreach ($items as $mov) {
        $isIn = ($mov['direction'] === 'in');
        $badgeClass = $isIn ? 'onyx-move-icon in' : 'onyx-move-icon';
        $symbol = $isIn ? '↙' : '↗';
        $amountClass = $isIn ? 'amount-in' : 'amount-out';
        $sign = $isIn ? '+' : '−';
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