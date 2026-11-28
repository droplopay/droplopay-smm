<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$cfg = dp_cfg();
$uid = ($cfg['current_user'])();
if (!$uid) { header('Location: ' . $cfg['login_url']); exit; }

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['dp_csrf'])) $_SESSION['dp_csrf'] = bin2hex(random_bytes(16));

$error = '';
$amount = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim((string)($_POST['amount'] ?? ''));
    $val = (float)$amount;
    if (!hash_equals($_SESSION['dp_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Session expired. Please try again.';
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $amount) || $val < $cfg['min'] || $val > $cfg['max']) {
        $error = 'Enter an amount between ' . $cfg['min'] . ' and ' . $cfg['max'] . ' ' . $cfg['currency'] . '.';
    } else {
        try {
            $bdt = round($val * ((float)$cfg['rate'] > 0 ? (float)$cfg['rate'] : 1), 2);
            $user = dp_db()->prepare('SELECT * FROM ' . dp_ident($cfg['users_table']) . ' WHERE ' . dp_ident($cfg['user_id_column']) . ' = ? LIMIT 1');
            $user->execute([$uid]);
            $u = $user->fetch() ?: [];
            $res = dp_api('checkout-v2', [
                'full_name'    => (string)($u['name'] ?? $u['username'] ?? $u['first_name'] ?? 'Customer'),
                'email'        => (string)($u['email'] ?? 'customer@example.com'),
                'amount'       => (string)$bdt,
                'metadata'     => ['user_id' => (string)$uid, 'source' => 'droplopay-smm'],
                'redirect_url' => $cfg['module_url'] . '/callback.php',
                'return_type'  => 'GET',
                'cancel_url'   => $cfg['funds_url'],
                'webhook_url'  => $cfg['module_url'] . '/callback.php?webhook=1',
            ]);
            if (empty($res['payment_url'])) throw new RuntimeException($res['message'] ?? 'Payment could not be started');
            header('Location: ' . $res['payment_url']);
            exit;
        } catch (Throwable $e) {
            error_log('DroploPay SMM: ' . $e->getMessage());
            $error = 'Payment could not be started. Please try again.';
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add funds</title>
<style>
  body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f4f6fb; color: #0f172a; }
  .box { max-width: 420px; margin: 60px auto; background: #fff; border: 1px solid #e5e9f2; border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(15,23,42,.06); }
  h1 { font-size: 22px; margin: 0 0 6px; }
  p { color: #64748b; margin: 0 0 20px; font-size: 14px; }
  label { font-weight: 600; font-size: 14px; }
  input { width: 100%; box-sizing: border-box; margin: 8px 0 6px; padding: 12px 14px; border: 1px solid #d5dbe6; border-radius: 10px; font-size: 16px; }
  small { color: #64748b; }
  button { width: 100%; margin-top: 18px; padding: 13px; border: 0; border-radius: 10px; background: #2f6bff; color: #fff; font-size: 16px; font-weight: 600; cursor: pointer; }
  .err { background: #fef2f2; color: #b91c1c; border-radius: 10px; padding: 10px 12px; margin-bottom: 14px; font-size: 14px; }
  .methods { margin-top: 16px; text-align: center; color: #94a3b8; font-size: 12.5px; }
  a { color: #2f6bff; }
</style>
</head>
<body>
<div class="box">
  <h1>Add funds</h1>
  <p>Pay with bKash, Nagad, Rocket or bank transfer. Your balance is added automatically.</p>
  <?php if ($error): ?><div class="err"><?= dp_h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= dp_h($_SESSION['dp_csrf']) ?>">
    <label for="amount">Amount (<?= dp_h($cfg['currency']) ?>)</label>
    <input id="amount" name="amount" inputmode="decimal" value="<?= dp_h($amount) ?>" placeholder="<?= dp_h($cfg['min']) ?>" required>
    <small>Min <?= dp_h($cfg['min']) ?> · Max <?= dp_h($cfg['max']) ?><?= (float)$cfg['bonus_pct'] > 0 ? ' · ' . dp_h($cfg['bonus_pct']) . '% bonus' : '' ?></small>
    <button type="submit">Continue to payment</button>
  </form>
  <div class="methods">Secured by DroploPay · <a href="<?= dp_h($cfg['funds_url']) ?>">Back</a></div>
</div>
</body>
</html>
