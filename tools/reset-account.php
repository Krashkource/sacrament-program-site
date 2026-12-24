<?php
/**
 * Emergency account reset, run from the server's command line (SSH) only.
 *
 *   php tools/reset-account.php owner@example.org            # clear two-step sign-in
 *   php tools/reset-account.php owner@example.org --password # also set a temporary password
 *
 * Use this when the Owner is locked out and has no recovery codes.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require SPM_APP . '/src/Core/helpers.php';

use SPM\Core\Config;
use SPM\Core\Db;
use SPM\Domain\Users;

$email = strtolower((string) ($argv[1] ?? ''));
if ($email === '') {
    fwrite(STDERR, "Usage: php tools/reset-account.php EMAIL [--password]\n");
    exit(1);
}
Config::load();
$db = Db::connect();
Db::set($db);
$u = $db->one('SELECT * FROM users WHERE email = :e', ['e' => $email]);
if (!$u) {
    fwrite(STDERR, "No account with that email.\n");
    exit(1);
}
$db->update('users', ['mfa_method' => null, 'mfa_secret' => null, 'mfa_confirmed_at' => null, 'totp_last_step' => null], 'id = :id', ['id' => $u['id']]);
$db->delete('recovery_codes', 'user_id = :u', ['u' => $u['id']]);
$db->delete('sessions', 'user_id = :u', ['u' => $u['id']]);
echo "Two-step sign-in cleared for {$u['email']}. It will be set up again at the next sign-in.\n";
if (in_array('--password', $argv, true)) {
    $temp = Users::tempPassword();
    $db->update('users', ['password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'must_change_password' => 1,
        'updated_at' => gmdate('Y-m-d H:i:s')], 'id = :id', ['id' => $u['id']]);
    echo "Temporary password (works for 7 days): $temp\n";
}
$db->insert('audit_log', ['user_id' => null, 'user_name' => 'command line', 'action' => 'account.cli_reset', 'subject' => $u['email'],
    'detail' => null, 'ip' => null, 'created_at' => gmdate('Y-m-d H:i:s')]);
