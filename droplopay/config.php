<?php
/**
 * DroploPay add-funds module for SMM panels — settings
 * Edit the values below, then open https://yourpanel.com/droplopay/pay.php
 */
return [
    // ---- DroploPay ----
    'base_url' => 'https://yourname.droplo.online',   // your DroploPay panel address
    'api_key'  => 'YOUR_API_KEY',                     // Panel → Developers → API Keys

    // Full URL of this folder on your SMM panel (no trailing slash)
    'module_url' => 'https://yourpanel.com/droplopay',

    // ---- Your SMM panel database ----
    'db' => [
        'host' => 'localhost',
        'name' => 'smm_database',
        'user' => 'smm_user',
        'pass' => 'smm_password',
    ],

    // Table and columns that hold each user's balance
    'users_table'    => 'clients',
    'user_id_column' => 'client_id',
    'balance_column' => 'balance',

    // How to find the logged-in user. Change the session key to the one your panel uses.
    'current_user' => function () {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        return $_SESSION['client_id'] ?? $_SESSION['user_id'] ?? $_SESSION['uid'] ?? null;
    },

    // ---- Amounts ----
    'currency'  => 'BDT',  // currency of user balances on your panel
    'rate'      => 1,      // BDT for 1 unit of that currency (e.g. 120 if balances are in USD)
    'min'       => 10,     // minimum deposit (panel currency)
    'max'       => 50000,  // maximum deposit (panel currency)
    'bonus_pct' => 0,      // optional deposit bonus in % (0 = off)

    // ---- Pages ----
    'login_url'   => '/',            // where guests are sent
    'funds_url'   => '/addfunds',    // your panel's add-funds page
    'success_url' => '/addfunds?success=1',

    // Optional: also log the payment in your panel's own payments table.
    // Receives (PDO $pdo, $userId, float $credit, array $payment)
    'after_credit' => null,
];
