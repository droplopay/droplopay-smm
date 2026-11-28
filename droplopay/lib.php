<?php
declare(strict_types=1);

if (!defined('DROPLOPAY_SMM')) define('DROPLOPAY_SMM', '1.0.0');

function dp_cfg(): array
{
    static $cfg = null;
    if ($cfg === null) $cfg = require __DIR__ . '/config.php';
    return $cfg;
}

function dp_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function dp_db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $d = dp_cfg()['db'];
    $pdo = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['name'] . ';charset=utf8mb4', $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS droplopay_payments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        invoice_id VARCHAR(100) NOT NULL,
        user_id VARCHAR(64) NOT NULL,
        amount_bdt DECIMAL(12,2) NOT NULL,
        credit DECIMAL(12,4) NOT NULL,
        method VARCHAR(50) NULL,
        transaction_id VARCHAR(100) NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_invoice (invoice_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $pdo;
}

/** Safe SQL identifier (table/column name from config) */
function dp_ident(string $name): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new RuntimeException('Invalid table/column name in config.php');
    return '`' . $name . '`';
}

/** DroploPay API call → array (throws on error) */
function dp_api(string $endpoint, array $body): array
{
    $cfg = dp_cfg();
    $ch = curl_init(rtrim($cfg['base_url'], '/') . '/api/' . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'DROPLOPAY-API-KEY: ' . $cfg['api_key']],
        CURLOPT_POSTFIELDS => json_encode($body),
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Connection failed: ' . $err);
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) throw new RuntimeException('Invalid response from payment server');
    if (isset($data['status']) && $data['status'] === false) throw new RuntimeException($data['message'] ?? 'Request failed');
    return $data;
}

/**
 * Verify a payment and add balance once.
 * Returns: 'credited' | 'already' | 'pending' | 'invalid'
 */
function dp_confirm(string $invoiceId): string
{
    $cfg = dp_cfg();
    $p = dp_api('verify-payment', ['invoice_id' => $invoiceId]);
    $status = strtoupper((string)($p['status'] ?? ''));
    if ($status === 'PENDING') return 'pending';
    if ($status !== 'COMPLETED') return 'invalid';

    $meta = (array)($p['metadata'] ?? []);
    $uid = (string)($meta['user_id'] ?? '');
    if ($uid === '' || ($meta['source'] ?? '') !== 'droplopay-smm') return 'invalid';

    $paidBdt = (float)($p['amount'] ?? 0);
    $rate = (float)$cfg['rate'] > 0 ? (float)$cfg['rate'] : 1.0;
    $credit = round($paidBdt / $rate, 4);
    $bonus = (float)($cfg['bonus_pct'] ?? 0);
    if ($bonus > 0) $credit = round($credit * (1 + $bonus / 100), 4);

    $pdo = dp_db();
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT IGNORE INTO droplopay_payments (invoice_id, user_id, amount_bdt, credit, method, transaction_id, created_at) VALUES (?,?,?,?,?,?,NOW())');
        $ins->execute([$invoiceId, $uid, $paidBdt, $credit, $p['payment_method'] ?? null, $p['transaction_id'] ?? null]);
        if ($ins->rowCount() === 0) { $pdo->commit(); return 'already'; }

        $sql = 'UPDATE ' . dp_ident($cfg['users_table']) . ' SET ' . dp_ident($cfg['balance_column']) . ' = ' . dp_ident($cfg['balance_column']) . ' + ? WHERE ' . dp_ident($cfg['user_id_column']) . ' = ?';
        $up = $pdo->prepare($sql);
        $up->execute([$credit, $uid]);
        if ($up->rowCount() !== 1) throw new RuntimeException('User not found: ' . $uid);

        if (is_callable($cfg['after_credit'] ?? null)) ($cfg['after_credit'])($pdo, $uid, $credit, $p);
        $pdo->commit();
        return 'credited';
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('DroploPay SMM: ' . $e->getMessage());
        throw $e;
    }
}
