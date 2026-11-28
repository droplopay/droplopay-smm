# DroploPay for SMM Panels

Let your SMM panel users **add funds with bKash, Nagad, Rocket, Upay & bank transfer**. The balance is added automatically after the payment is verified by [DroploPay](https://droplopay.com).

Works with **self-hosted PHP + MySQL SMM panels**. Hosted panels that don't allow uploading files (e.g. PerfectPanel) are not supported.

## Features
- Ready-made "Add funds" page — no coding needed
- Balance added automatically (webhook + return verification)
- Each payment is verified with the API and credited **only once**
- Supports USD/other balance currencies with an exchange rate
- Optional deposit bonus (%)
- Payment log table `droplopay_payments` created automatically

## Installation
1. Download this repository: **Code → Download ZIP**
2. Upload the `droplopay` folder to your panel's root folder (next to `index.php`)
3. Edit `droplopay/config.php`:

| Setting | What to put |
|---|---|
| `base_url` / `api_key` | Your DroploPay panel address and API key |
| `module_url` | `https://yourpanel.com/droplopay` |
| `db` | Your SMM panel's database login |
| `users_table`, `user_id_column`, `balance_column` | Where your panel stores user balances (check phpMyAdmin) |
| `current_user` | The session key your panel uses for the logged-in user |
| `rate` | `1` if balances are in BDT, or BDT per 1 USD (e.g. `120`) |

4. Add a button on your panel's Add Funds page:
```html
<a href="/droplopay/pay.php" class="btn btn-primary">Pay with bKash / Nagad / Rocket</a>
```

## Finding your table and session key
- **phpMyAdmin**: open your panel database → find the users table (often `clients` or `users`) → note the ID and balance column names
- **Session key**: ask your script provider, or check the login code for `$_SESSION['...']`

## Troubleshooting
- "Payment could not be started" → check `base_url`, `api_key` and the PHP error log
- Balance not added → check the `droplopay_payments` table and the PHP error log

## Support
- 💬 Discord: https://discord.gg/kB5eECvszk
- 🌐 Website: https://droplopay.com

## License
MIT
