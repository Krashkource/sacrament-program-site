<?php
/**
 * Front controller: every page of the site goes through this file.
 *
 * sacrament-program-site — source-available under the PolyForm Noncommercial License 1.0.0.
 * See LICENSE and THIRD_PARTY_NOTICES.md in the project root.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require SPM_APP . '/src/Core/helpers.php';
header_remove('X-Powered-By'); // don't advertise the PHP version

use SPM\Core\Config;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Router;

if (!Config::exists()) {
    // Not installed yet: send visitors to the installer (it locks itself after use).
    Response::redirect(rtrim(Request::basePath(), '/') . '/setup.php', 302);
}
Config::load();
Db::set(Db::connect());

$req = Request::fromGlobals();
$router = new Router();
require SPM_APP . '/routes.php';

if (!$router->dispatch($req)) {
    Response::notFound();
}
