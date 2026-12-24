<?php
/**
 * Every URL the application answers. Anything not listed here gets a normal 404 page.
 *
 * Public pages never start a session. Admin pages live under the hard-to-guess
 * path from config (admin_path); nothing on the public site links there.
 *
 * @var \SPM\Core\Router $router
 */
declare(strict_types=1);

use SPM\Core\Config;
use SPM\Http\{AccountController as Acc, AdminController as Adm, AuthController as Au, PeopleController as Ppl,
    ProgramController as Prog, PublicController as Pub, QrController as Qr, SettingsController as Set, UserController as Usr};

// --- Public site ----------------------------------------------------------------------
$router->get('/', [Pub::class, 'home']);
$router->get('/program/{date}', [Pub::class, 'program']);
$router->get('/program/{date}/pdf', [Pub::class, 'programPdf']);
$router->get('/missionaries', [Pub::class, 'missionaries']);
$router->get('/leadership', [Pub::class, 'leadership']);
$router->get('/about', [Pub::class, 'about']);
$router->get('/photo/{name}', [Pub::class, 'photo']);
$router->get('/bg/{name}', [Pub::class, 'background']);
$router->get('/archive/{name}', [Pub::class, 'archive']);
$router->get('/robots.txt', [Pub::class, 'robots']);

// --- Admin area (hidden path) ---------------------------------------------------------
$a = '/' . Config::adminPath();

$router->get($a, [Adm::class, 'dashboard']);
$router->post($a . '/login', [Au::class, 'login']);
$router->get($a . '/verify', [Au::class, 'verifyForm']);
$router->post($a . '/verify', [Au::class, 'verify']);
$router->post($a . '/verify/email', [Au::class, 'sendCode']);
$router->get($a . '/mfa-setup', [Au::class, 'setupForm']);
$router->post($a . '/mfa-setup', [Au::class, 'setup']);
$router->get($a . '/recovery-codes', [Au::class, 'recoveryCodes']);
$router->post($a . '/logout', [Au::class, 'logout']);

$router->get($a . '/account', [Acc::class, 'show']);
$router->post($a . '/account/password', [Acc::class, 'password']);
$router->post($a . '/account/name', [Acc::class, 'name']);
$router->post($a . '/account/email', [Acc::class, 'email']);
$router->post($a . '/account/recovery', [Acc::class, 'newRecovery']);
$router->post($a . '/account/mfa-reset', [Acc::class, 'resetMfa']);

$router->get($a . '/programs', [Prog::class, 'index']);
$router->get($a . '/programs/check-date', [Prog::class, 'checkDate']);
$router->post($a . '/programs/new', [Prog::class, 'create']);
$router->get($a . '/programs/{id}', [Prog::class, 'edit']);
$router->post($a . '/programs/{id}', [Prog::class, 'save']);
$router->post($a . '/programs/{id}/status', [Prog::class, 'status']);
$router->post($a . '/programs/{id}/delete', [Prog::class, 'delete']);
$router->get($a . '/programs/{id}/preview', [Prog::class, 'preview']);
$router->get($a . '/programs/{id}/pdf', [Prog::class, 'pdf']);
$router->post($a . '/programs/{id}/announcements', [Prog::class, 'addAnnouncement']);
$router->post($a . '/programs/{id}/announcements/copy', [Prog::class, 'copyAnnouncements']);
$router->post($a . '/announcements/{id}', [Prog::class, 'saveAnnouncement']);
$router->post($a . '/announcements/{id}/delete', [Prog::class, 'deleteAnnouncement']);
$router->post($a . '/announcements/{id}/move', [Prog::class, 'moveAnnouncement']);
$router->post($a . '/announcements/{id}/photo-remove', [Prog::class, 'removePhoto']);

$router->get($a . '/missionaries', [Ppl::class, 'missionaries']);
$router->post($a . '/missionaries', [Ppl::class, 'saveMissionaries']);
$router->post($a . '/missionaries/import', [Ppl::class, 'importMissionaries']);
$router->get($a . '/leadership', [Ppl::class, 'leadership']);
$router->post($a . '/sections', [Ppl::class, 'toggleSection']);
$router->post($a . '/leadership', [Ppl::class, 'saveLeadership']);

$router->get($a . '/qr', [Qr::class, 'index']);
$router->get($a . '/qr/{kind}', [Qr::class, 'download']);

$router->get($a . '/users', [Usr::class, 'index']);
$router->post($a . '/users/new', [Usr::class, 'create']);
$router->get($a . '/users/{id}', [Usr::class, 'edit']);
$router->post($a . '/users/{id}', [Usr::class, 'save']);
$router->post($a . '/users/{id}/reset-password', [Usr::class, 'resetPassword']);
$router->post($a . '/users/{id}/reset-mfa', [Usr::class, 'resetMfa']);
$router->post($a . '/users/{id}/transfer', [Usr::class, 'transfer']);

$router->get($a . '/settings', [Set::class, 'site']);
$router->post($a . '/settings', [Set::class, 'saveSite']);
$router->get($a . '/settings/email', [Set::class, 'email']);
$router->post($a . '/settings/email', [Set::class, 'saveEmail']);
$router->post($a . '/settings/email/test', [Set::class, 'testEmail']);
$router->get($a . '/settings/backgrounds', [Set::class, 'backgrounds']);
$router->post($a . '/settings/backgrounds', [Set::class, 'saveBackgrounds']);
$router->get($a . '/settings/advanced', [Set::class, 'advanced']);
$router->post($a . '/settings/advanced', [Set::class, 'saveAdvanced']);
$router->get($a . '/settings/export/{kind}', [Set::class, 'export']);
$router->get($a . '/audit', [Adm::class, 'audit']);
