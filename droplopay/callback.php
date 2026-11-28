<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$cfg = dp_cfg();
$isWebhook = isset($_GET['webhook']);

$invoiceId = (string)($_GET['invoice_id'] ?? '');
if ($isWebhook) {
    $json = json_decode((string)file_get_contents('php://input'), true);
    $invoiceId = (string)($json['invoice_id'] ?? $_POST['invoice_id'] ?? $invoiceId);
}
$invoiceId = preg_replace('/[^A-Za-z0-9_-]/', '', $invoiceId);

$result = 'invalid';
if ($invoiceId !== '') {
    try {
        $result = dp_confirm($invoiceId);
    } catch (Throwable $e) {
        $result = 'error';
    }
}

if ($isWebhook) {
    $ok = in_array($result, ['credited', 'already'], true);
    http_response_code($ok ? 200 : 400);
    exit($ok ? 'OK' : strtoupper($result));
}

if (in_array($result, ['credited', 'already'], true)) {
    header('Location: ' . $cfg['success_url']);
} else {
    $msg = $result === 'pending' ? 'pending' : 'failed';
    header('Location: ' . $cfg['funds_url'] . (strpos($cfg['funds_url'], '?') !== false ? '&' : '?') . 'payment=' . $msg);
}
exit;
