<?php
/**
 * Automated tests. Run:  php tests/run.php
 * Uses an in-memory SQLite database by default; set SPM_TEST_DB=mysql to use a MariaDB or MySQL server.
 */
declare(strict_types=1);

define('SPM_TESTING', true);
require __DIR__ . '/../app/bootstrap.php';
require SPM_APP . '/src/Core/helpers.php';

use SPM\Auth\Roles;
use SPM\Auth\Totp;
use SPM\Core\{Clock, Config, Crypto, Db, Schema, Settings};
use SPM\Domain\{Announcements, HtmlSanitizer, Hymns, Leadership, Missionaries, Programs, Users};
use SPM\Install\Versions;

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $name" . ($detail !== '' ? " — $detail" : '') . "\n";
    }
}
function throws(callable $fn, string $contains = ''): bool
{
    try {
        $fn();
    } catch (Throwable $e) {
        return $contains === '' || str_contains($e->getMessage(), $contains);
    }
    return false;
}

Config::load(['app_key' => Crypto::newKey(), 'admin_path' => 'manage-test1', 'base_path' => '', 'mail_log_only' => true]);
// SQLite in memory by default. To test on a real server, set SPM_TEST_DB=mysql and, if needed,
// SPM_TEST_DB_HOST / _PORT / _NAME / _USER / _PASS. The database is WIPED: use an empty one.
$db = Db::connect(getenv('SPM_TEST_DB') === 'mysql' ? [
    'driver' => 'mysql', 'host' => getenv('SPM_TEST_DB_HOST') ?: '127.0.0.1', 'port' => (int) (getenv('SPM_TEST_DB_PORT') ?: 3306),
    'name' => getenv('SPM_TEST_DB_NAME') ?: 'sacrament_program_site_test', 'user' => getenv('SPM_TEST_DB_USER') ?: 'root', 'pass' => (string) getenv('SPM_TEST_DB_PASS'),
] : ['driver' => 'sqlite', 'path' => ':memory:']);
if ($db->driver() === 'mysql') {
    if (!str_contains((string) (getenv('SPM_TEST_DB_NAME') ?: 'sacrament_program_site_test'), 'test')) {
        exit("Refusing to run: the test database's name must contain \"test\".\n");
    }
    Schema::dropAll($db);
}
Db::set($db);
Schema::install($db);
Settings::reset();

// --- Schema renders for both drivers -------------------------------------------------
check('mysql DDL renders', count(Schema::ddl('mysql')) > 15);
// MySQL/MariaDB rules that SQLite does not enforce: foreign-key columns must match the referenced
// column's type exactly, indexed columns cannot be TEXT, and index keys must fit in 3072 bytes.
$ddl = Schema::ddl('mysql');
$colTypes = [];
foreach ($ddl as $stmt) {
    if (preg_match('/^CREATE TABLE IF NOT EXISTS (\w+) \((.*)\)/s', $stmt, $m)) {
        foreach (explode(",\n", $m[2]) as $line) {
            if (preg_match('/^\s+(\w+) ([A-Z]+(?:\(\d+\))?(?: UNSIGNED)?)/', $line, $c) && !in_array($c[1], ['UNIQUE', 'FOREIGN'], true)) {
                $colTypes[$m[1]][$c[1]] = $c[2];
            }
        }
    }
}
$fkOk = true;
$keyOk = true;
foreach ($ddl as $stmt) {
    if (preg_match('/^CREATE TABLE IF NOT EXISTS (\w+)/', $stmt, $t)) {
        preg_match_all('/FOREIGN KEY \((\w+)\) REFERENCES (\w+)\((\w+)\)/', $stmt, $fks, PREG_SET_ORDER);
        foreach ($fks as [, $col, $refT, $refC]) {
            if (($colTypes[$t[1]][$col] ?? 'x') !== ($colTypes[$refT][$refC] ?? 'y')) {
                $fkOk = false;
                echo "  FK type mismatch {$t[1]}.$col -> $refT.$refC\n";
            }
        }
    }
    if (preg_match('/(?:INDEX \w+ ON|UNIQUE) ?(\w*) ?\(([\w, ]+)\)/', $stmt, $ix) && preg_match('/^CREATE (?:TABLE IF NOT EXISTS|INDEX \w+ ON) (\w+)/', $stmt, $tb)) {
        preg_match_all('/UNIQUE \(([\w, ]+)\)|INDEX \w+ ON \w+ \(([\w, ]+)\)/', $stmt, $all, PREG_SET_ORDER);
        foreach ($all as $a) {
            $bytes = 0;
            foreach (array_map('trim', explode(',', $a[1] !== '' ? $a[1] : ($a[2] ?? ''))) as $col) {
                $type = $colTypes[$tb[1]][$col] ?? 'MISSING';
                if (str_contains($type, 'TEXT') || $type === 'MISSING') {
                    $keyOk = false;
                    echo "  bad index column {$tb[1]}.$col ($type)\n";
                }
                $bytes += preg_match('/VARCHAR\((\d+)\)/', $type, $v) ? 4 * (int) $v[1] : 8;
            }
            if ($bytes > 3072) {
                $keyOk = false;
            }
        }
    }
}
check('mysql foreign keys match referenced types', $fkOk && count($colTypes) > 15);
check('mysql indexes valid', $keyOk);
check('mysql DDL uses utf8mb4', str_contains(implode("\n", Schema::ddl('mysql')), 'utf8mb4'));

// --- Settings --------------------------------------------------------------------------
check('setting default', Settings::get('meeting_time') === 'Sacrament Begins Sundays at 12:00 PM');
Settings::set('meeting_time', 'Sacrament at 9 AM');
Settings::reset();
check('setting stored', Settings::get('meeting_time') === 'Sacrament at 9 AM');
Settings::set('meeting_time', Settings::DEFAULTS['meeting_time']);

// --- Crypto ----------------------------------------------------------------------------
$enc = Crypto::encrypt('JBSWY3DPEHPK3PXP');
check('encrypt/decrypt', Crypto::decrypt($enc) === 'JBSWY3DPEHPK3PXP' && $enc !== 'JBSWY3DPEHPK3PXP');
check('tampered ciphertext rejected', Crypto::decrypt(substr($enc, 0, -2) . 'AA') === null);

// --- TOTP (RFC 6238 test vectors, SHA-1, truncated to 6 digits) -----------------------
$rfc = Totp::base32Encode('12345678901234567890');
check('base32', $rfc === 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ');
check('totp t=59', Totp::code($rfc, intdiv(59, 30)) === '287082');
check('totp t=1111111109', Totp::code($rfc, intdiv(1111111109, 30)) === '081804');
check('totp t=2000000000', Totp::code($rfc, intdiv(2000000000, 30)) === '279037');
$step = Totp::verify($rfc, '081804', null, 1111111109);
check('totp verify', $step === intdiv(1111111109, 30));
check('totp replay blocked', Totp::verify($rfc, '081804', $step, 1111111109) === null);
check('totp wrong code', Totp::verify($rfc, '123456', null, 1111111109) === null);

// --- Roles -----------------------------------------------------------------------------
check('helper cannot publish', !Roles::allows(Roles::HELPER, 'programs.publish'));
check('bishopric can publish', Roles::allows(Roles::BISHOPRIC, 'programs.publish'));
check('admin cannot manage admin', !Roles::canManage(Roles::ADMIN, Roles::ADMIN));
check('admin manages bishopric', Roles::canManage(Roles::ADMIN, Roles::BISHOPRIC));
check('owner manages admin', Roles::canManage(Roles::OWNER, Roles::ADMIN));
check('owner cannot make owner', !Roles::canManage(Roles::OWNER, Roles::OWNER));
check('bishopric manages nobody', !Roles::canManage(Roles::BISHOPRIC, Roles::HELPER));

// --- Hymns -----------------------------------------------------------------------------
Hymns::seed();
check('1985 hymns loaded', count(Hymns::list('1985')) === 341);
check('hymn 206', Hymns::title('1985', 206) === 'Away in a Manger');
check('hymn 189', Hymns::title('1985', 189) === 'O Thou, Before the World Began');
check('hymn reference', Hymns::reference('1985', 206) === 'Hymns 206');
$new = array_column(Hymns::list('hfhc'), 'title', 'number');
check('new hymnbook loaded', count($new) === 90 && $new[1001] === 'Come, Thou Fount of Every Blessing' && $new[1078] === 'Seek Peace' && $new[1212] === 'A Quiet Night');
// Simulate a site from before the new titles: an empty new book but for one title typed by hand, and one 1985 title changed.
$db->delete('hymns', "book = 'hfhc'");
$db->insert('hymns', ['book' => 'hfhc', 'number' => 1010, 'title' => 'Our own title']);
$db->update('hymns', ['title' => 'Changed here'], "book = '1985' AND number = 2");
Settings::set('hymn_list', '');
$new = array_column(Hymns::list('hfhc'), 'title', 'number');
check('upgrade adds the missing hymns', count($new) === 90 && $new[1009] === 'Gethsemane' && count(Hymns::list('1985')) === 341);
check('upgrade keeps titles changed on the site', $new[1010] === 'Our own title' && Hymns::title('1985', 2) === 'Changed here');
$db->delete('hymns', "book = 'hfhc' AND number = 1001");
check('hymns are added only once', count(Hymns::list('hfhc')) === 89);
check('hfhc import', Hymns::import('hfhc', "1001|Come, Thou Fount of Every Blessing\n# note\n1002 | When the Savior Comes") === 2);
check('hfhc reference', Hymns::reference('hfhc', 1001) === 'Hymns—For Home and Church 1001');

// --- Programs: dates, uniqueness, Monday rule ------------------------------------------
Clock::freeze('2026-12-20 10:00'); // Sunday 12/20
check('week start of Sunday 12/27 is Monday 12/21', Programs::weekStart('2026-12-27') === '2026-12-21');
check('week start of Monday', Programs::weekStart('2026-12-21') === '2026-12-21');
check('first Sunday', Programs::isFirstSunday('2026-12-06') && !Programs::isFirstSunday('2026-12-13'));
$owner = Users::createOwner('Test Owner', 'owner@example.org', 'correct horse battery staple');
$p13 = Programs::create('2026-12-13', 'regular', $owner);
$p20 = Programs::create('2026-12-20', 'regular', $owner);
$p27 = Programs::create('2026-12-27', 'regular', $owner);
$p03 = Programs::create('2027-01-03', 'fast', $owner);
check('duplicate date refused', throws(fn () => Programs::create('2026-12-20', 'regular', $owner), 'date_taken'));
check('bad date refused', throws(fn () => Programs::create('2026-02-30', 'regular', $owner)));
check('standard items created', count(Programs::items($p13)) >= 10);
check('fast layout has testimonies', in_array('testimonies', array_column(Programs::items($p03), 'type'), true));
check('drafts are never current', Programs::current() === null);
foreach ([$p13, $p20, $p27, $p03] as $id) {
    Programs::setStatus($id, 'published', $owner);
}
check('Sunday: today\'s program is current', Programs::current()['id'] === $p20);
check('Sunday: next week hidden', !in_array($p27, array_column(Programs::publicList(), 'id'), true));
Clock::freeze('2026-12-21 00:00'); // Monday midnight
check('Monday 00:00: next program current', Programs::current()['id'] === $p27);
check('Monday: far-future program hidden', !in_array($p03, array_column(Programs::publicList(), 'id'), true));
Clock::freeze('2026-12-20 23:59');
check('Sunday 23:59: still today\'s', Programs::current()['id'] === $p20);
Programs::setStatus($p27, 'draft', $owner);
Clock::freeze('2026-12-22 08:00');
check('unpublished next week falls back to last Sunday', Programs::current()['id'] === $p20);
Programs::setStatus($p27, 'published', $owner);
Settings::set('show_past_programs', '0');
check('hide past: only current listed', array_column(Programs::listForPublic(), 'id') === [$p27]);
Settings::set('show_past_programs', '1');
check('show past: newest first', array_column(Programs::listForPublic(), 'id') === [$p27, $p20, $p13]);
// Weekday special meeting: visible from the Monday of its week.
$p24 = Programs::create('2026-12-24', 'regular', $owner);
Programs::setStatus($p24, 'published', $owner);
Clock::freeze('2026-12-23 12:00');
check('weekday meeting is current before Sunday', Programs::current()['id'] === $p24);
// Time zone: 06:30 UTC Monday is still Sunday evening in Denver.
Clock::freeze(null);
$utc = new DateTimeImmutable('2026-12-21 06:30', new DateTimeZone('UTC'));
check('site time zone used', $utc->setTimezone(Clock::zone())->format('Y-m-d') === '2026-12-20');
Clock::freeze('2026-12-20 10:00');
check('pdf name', Programs::pdfName(Programs::find($p13)) === '2026.12.13-Sacrament-Meeting-Program.pdf');

// --- Announcements and sanitizer -------------------------------------------------------
$dirty = '<p>Hello <strong>bold</strong> <script>alert(1)</script><img src=x onerror=alert(1)>'
    . '<a href="javascript:alert(1)">bad</a> <a href="https://example.org" onclick="x()">good</a></p>'
    . '<p class="ql-align-center">Centered</p><ol><li data-list="bullet">One</li></ol><iframe src="x"></iframe>'
    . '<p style="color:red">Plain<span style="font-size:40px">text</span></p>';
$clean = HtmlSanitizer::clean($dirty);
check('script removed', !str_contains($clean, 'script') && !str_contains($clean, 'alert'));
check('img/iframe removed', !str_contains($clean, '<img') && !str_contains($clean, 'iframe'));
check('javascript link removed', !str_contains($clean, 'javascript:') && str_contains($clean, 'bad'));
check('safe link kept', str_contains($clean, 'href="https://example.org"') && str_contains($clean, 'noopener'));
check('handlers removed', !str_contains($clean, 'onclick') && !str_contains($clean, 'onerror'));
check('alignment kept', str_contains($clean, '<p class="align-center">Centered</p>'));
check('quill bullets become ul', str_contains($clean, '<ul><li>One</li></ul>'));
check('styles removed', !str_contains($clean, 'style=') && str_contains($clean, 'Plaintext'));
$a1 = Announcements::create($p13, 'Ward Christmas Party', '<p>Friday at 6 PM</p>', '2026-12-26');
Announcements::create($p20, 'Choir', '<p>Practice</p>', null);
$shown = array_column(Announcements::shownOn(Programs::find($p20)), 'title');
check('repeating announcement shown on later program', in_array('Ward Christmas Party', $shown, true));
$shown27 = array_column(Announcements::shownOn(Programs::find($p27)), 'title');
check('repeat stops after show-until', !in_array('Ward Christmas Party', $shown27, true));

// --- Missionaries ----------------------------------------------------------------------
check('date 2027.06.10', Missionaries::date('2027.06.10') === '2027-06-10');
check('date June 2027', Missionaries::date('June 2027') === '2027-06-01');
check('date 6/10/2027', Missionaries::date('6/10/2027') === '2027-06-10');
check('date junk', Missionaries::date('soon') === null);
$csv = "\xEF\xBB\xBFName,Mission,Departure,Return,Email Address\r\nElder John Smith,Texas Houston South,2025.06.10,2027.06.10,john@example.org\r\n"
    . "Sister Jane Doe,\"Japan Tokyo, North\",2026.01.15,2026.12.15,jane@example.org\r\nElder Bad Email,Peru,,,not-an-email\r\n";
check('csv import count', Missionaries::importCsv($csv) === 3);
$serving = array_column(Missionaries::serving('2026-12-20'), 'name');
check('returned missionary hidden', !in_array('Sister Jane Doe', $serving, true) && in_array('Elder John Smith', $serving, true));
check('invalid email dropped', Missionaries::all()[2]['email'] === null);
check('quoted comma kept', Missionaries::all()[1]['mission'] === 'Japan Tokyo, North');

// --- Leadership ------------------------------------------------------------------------
Leadership::seedCallings();
$callings = Leadership::callings();
$bishop = array_values(array_filter($callings, fn ($c) => $c['name'] === 'Bishop'))[0];
$hc = array_values(array_filter($callings, fn ($c) => $c['name'] === 'High Councilor'))[0];
Leadership::saveAll([
    ['calling_id' => $bishop['id'], 'name' => 'Alex Example'],
    ['calling_id' => $hc['id'], 'name' => 'Brother One'],
    ['calling_id' => $hc['id'], 'name' => 'Brother Two'],
    ['calling_id' => 0, 'custom_title' => 'Stake Patriarch', 'custom_unit' => 'stake', 'custom_group' => 'Patriarch', 'name' => 'Brother Three'],
    ['calling_id' => $bishop['id'], 'name' => ''],
]);
$g = Leadership::grouped();
check('ward bishopric shown', ($g['ward']['Bishopric'][0]['name'] ?? '') === 'Alex Example');
check('empty groups hidden', !isset($g['ward']['Relief Society']));
check('multiple high councilors', count($g['stake']['High Council'] ?? []) === 2);
check('custom calling', ($g['stake']['Patriarch'][0]['calling'] ?? '') === 'Stake Patriarch');
Settings::set('unit_type', 'branch');
$g = Leadership::grouped();
check('branch in a stake: branch wording', ($g['ward']['Bishopric'][0]['calling'] ?? '') === 'Branch President' && Leadership::title() === 'Branch & Stake Leadership');
check('branch in a stake: stake wording kept', isset($g['stake']['High Council']) && ($g['stake']['High Council'][0]['calling'] ?? '') === 'High Councilor');
Settings::set('parent_type', 'district');
$g = Leadership::grouped();
check('district: district wording', Leadership::title() === 'Branch & District Leadership' && isset($g['stake']['High Council'])
    && ($g['stake']['High Council'][0]['calling'] ?? '') === 'District Councilor' && Leadership::unitLabel('stake') === 'District');
Settings::set('unit_type', 'ward');
check('district forces branch wording', Leadership::isBranch() && Leadership::unitLabel('ward') === 'Branch');
Settings::set('parent_type', 'stake');
check('missionaries title follows unit', \SPM\Domain\Missionaries::title() === 'Ward Missionaries');
check('leadership visible only with names', Leadership::isVisible());
Settings::set('show_leadership', '0');
check('leadership switch off hides it', !Leadership::isVisible());
Settings::set('show_leadership', '1');
Settings::set('unit_type', 'ward');
$clerk = array_values(array_filter($callings, fn ($c) => $c['name'] === 'Assistant Ward Clerk'))[0];
Leadership::saveAll([
    ['calling_id' => $bishop['id'], 'name' => 'First Bishop'], ['calling_id' => $bishop['id'], 'name' => 'Second Bishop'],
    ['calling_id' => $clerk['id'], 'name' => 'Clerk One'], ['calling_id' => $clerk['id'], 'name' => 'Clerk Two'],
]);
$g = Leadership::grouped();
check('only one bishop kept', count($g['ward']['Bishopric'] ?? []) === 1 && $g['ward']['Bishopric'][0]['name'] === 'First Bishop');
check('several clerks allowed', count($g['ward']['Clerks and Secretary'] ?? []) === 2);
check('multiple only for clerks and high council', Leadership::allowsMultiple($clerk) && Leadership::allowsMultiple($hc) && !Leadership::allowsMultiple($bishop));
$text = Leadership::exportCallings();
check('callings round-trip', Leadership::importCallings($text) === count($callings));

// --- Users -----------------------------------------------------------------------------
check('admin cannot create admin', throws(fn () => Users::create('A', 'a@example.org', Roles::ADMIN, 'x', Roles::ADMIN)));
$helper = Users::create('Helper', 'helper@example.org', Roles::HELPER, Users::tempPassword(), Roles::ADMIN);
check('helper created with must-change', (int) Users::find($helper)['must_change_password'] === 1);
check('duplicate email refused', throws(fn () => Users::create('B', 'HELPER@example.org', Roles::HELPER, 'x', Roles::OWNER)));
check('weak password refused', \SPM\Auth\Auth::passwordProblem('short') !== null);
check('good password accepted', \SPM\Auth\Auth::passwordProblem('juniper-lantern-7731-falcon') === null);

// --- Version policy --------------------------------------------------------------------
check('php 8.3 refused in Dec 2026', Versions::checkPhp('8.3.6', '2026-12-20')['status'] === 'fail');
check('php 8.4 warns', Versions::checkPhp('8.4.29', '2026-12-20')['status'] === 'warn');
check('php 8.6 ok', Versions::checkPhp('8.6.1', '2026-12-20')['status'] === 'ok');
check('php 8.4 refused in 2027', Versions::checkPhp('8.4.29', '2027-01-02')['status'] === 'fail');
check('mariadb 12.3 ok', Versions::checkDatabase('12.3.2-MariaDB', '2026-12-20')['status'] === 'ok');
check('mariadb 10.6 refused', Versions::checkDatabase('10.6.18-MariaDB', '2026-12-20')['status'] === 'fail');
check('mariadb compat prefix', Versions::checkDatabase('5.5.5-10.11.6-MariaDB', '2026-12-20')['status'] === 'warn');
check('mariadb rolling refused', Versions::checkDatabase('12.2.1-MariaDB', '2026-12-20')['status'] === 'fail');
check('mysql 8.0 refused', Versions::checkDatabase('8.0.40', '2026-12-20')['status'] === 'fail');
check('mysql 8.4 ok', Versions::checkDatabase('8.4.3', '2026-12-20')['status'] === 'ok');

// --- Security regressions (review of 2026-12-24) ----------------------------------------
$reqX = new \SPM\Core\Request('POST', '/', [], [], [], ['REMOTE_ADDR' => '203.0.113.5'], []);
$_SESSION = [];
$draft = Programs::create('2020-01-05', 'regular', $owner);
Announcements::create($draft, 'Unapproved', '<p>x</p>', '2099-01-01');
check('draft announcements never reach other programs', !in_array('Unapproved', array_column(Announcements::shownOn(Programs::find($p27)), 'title'), true));
Programs::delete($draft);
$A = \SPM\Auth\Auth::class;
Clock::freeze(null);
$ids = [];
for ($i = 0; $i < 7; $i++) { $ids[] = $A::beginAttempt('lock@example.org', '203.0.113.9'); }
check('only five tries, counted before checking', count(array_filter($ids)) === 5);
$hu = Users::find($helper);
$db->update('email_codes', ['attempts' => 0], '1 = 1');
$db->insert('email_codes', ['user_id' => $helper, 'code_hash' => Crypto::codeHash('123456'), 'expires_at' => '2099-01-01 00:00:00', 'attempts' => 0, 'purpose' => 'login']);
for ($i = 0; $i < 5; $i++) { $A::verifyEmailCode($hu, '000000'); }
check('email code dies after five wrong tries', !$A::verifyEmailCode($hu, '123456'));
$rc = $A::newRecoveryCodes($helper)[0];
check('recovery code works once', $A::useRecoveryCode($hu, $rc) && !$A::useRecoveryCode($hu, $rc));
$sec = Totp::newSecret();
$db->update('users', ['mfa_method' => 'totp', 'mfa_secret' => Crypto::encrypt($sec), 'totp_last_step' => null], 'id = :id', ['id' => $helper]);
$stale = Users::find($helper);
$c = Totp::code($sec, intdiv(time(), 30));
check('authenticator code works once even from a stale copy', $A::verifyTotp($stale, $c) && !$A::verifyTotp($stale, $c));
check('sender address strict', \SPM\Mail\Mailer::validSender('programs@example.org') && !\SPM\Mail\Mailer::validSender('"a\'-X/tmp/x"@example.org') && !\SPM\Mail\Mailer::validSender('-Xa@example.org'));
check('over-long password refused', $A::passwordProblem(str_repeat('abcdefgh1', 9)) !== null);
check('huge announcement refused', throws(fn () => Announcements::update($a1, 't', str_repeat('<p>word </p>', 9000), null, null), 'too long'));
check('.htaccess repeats the same policy', str_contains((string) file_get_contents(SPM_ROOT . '/public/.htaccess'), \SPM\Core\Response::CSP));

// --- Second review (2026-12-24) ---------------------------------------------------------
$before = count(Missionaries::all());
Missionaries::importCsv("Name,Mission,Email\nelder  john smith,Peru Lima,\nElder New Person,Chile,new@example.org");
$js = array_values(array_filter(Missionaries::all(), fn ($m) => mb_strtolower($m['name']) === 'elder  john smith' || $m['name'] === 'Elder John Smith'));
check('csv import updates instead of duplicating', count(Missionaries::all()) === $before + 1 && count($js) === 1 && $js[0]['mission'] === 'Peru Lima' && $js[0]['email'] === 'john@example.org');
check('unusable csv leaves the list alone', Missionaries::importCsv("foo,bar\n1,2") === 0 && count(Missionaries::all()) === $before + 1);
$nc = count(Leadership::callings());
check('unreadable callings text keeps the list', Leadership::importCallings('oops') === 0 && count(Leadership::callings()) === $nc);
check('hymn text counted', Hymns::count("1|A\njunk\n2 | B") === 2 && Hymns::count('junk') === 0);
check('upload limit label', preg_match('/^[\d.]+ MB$/', \SPM\Domain\Images::maxUploadLabel()) === 1);

// --- Backgrounds -----------------------------------------------------------------------
use SPM\Domain\Backgrounds;
foreach (Backgrounds::BUILT_IN as $n => $l) {
    foreach ([false, true] as $print) {
        check("background file $n" . ($print ? '-print' : ''), is_file(Backgrounds::path(['name' => $n, 'source' => 'builtin'], $print)));
    }
}
// Simulate a site upgraded from an older set: one image switched off, one retired, one uploaded.
$db->delete('backgrounds', '1 = 1');
foreach ([['wheat-sunset', 'builtin', 0], ['temple-sunrise-plain', 'optional', 1], ['custom-abc', 'upload', 1]] as [$n, $src, $on]) {
    $db->insert('backgrounds', ['name' => $n, 'label' => $n, 'source' => $src, 'enabled' => $on, 'sort' => 5]);
}
Settings::set('background_set', '0');
$bgRows = array_column(Backgrounds::all(), 'enabled', 'name');
check('upgrade adds the new backgrounds', isset($bgRows['meetinghouse-spring']) && count($bgRows) === count(Backgrounds::BUILT_IN) + 1);
check('upgrade keeps switched-off choice and uploads', (int) $bgRows['wheat-sunset'] === 0 && isset($bgRows['custom-abc']));
check('upgrade drops retired backgrounds', !isset($bgRows['temple-sunrise-plain']));

// --- Installer helpers -----------------------------------------------------------------
check('date Y-m-d', Missionaries::date('2027-06-10') === '2027-06-10');
for ($i = 0; $i < 50; $i++) {
    if (!\SPM\Install\Installer::validAdminPath(\SPM\Install\Installer::randomAdminPath())) {
        check('random admin path valid', false);
        break;
    }
}
check('admin path rules', !\SPM\Install\Installer::validAdminPath('admin') && !\SPM\Install\Installer::validAdminPath('manage-abcdefghijk')
    && \SPM\Install\Installer::validAdminPath('manage-abc7defghij'));
$judge = [\SPM\Install\Installer::class, 'judgeProbe'];
check('private file probe: blocked', $judge(403) === 'blocked' && $judge(404) === 'blocked' && $judge(302, '/sub/setup.php') === 'blocked');
check('private file probe: exposed or unknown', $judge(200) === 'exposed' && $judge(null) === 'unknown'
    && $judge(301, 'https://www.example.org/config/protection-test.txt') === 'unknown' && $judge(500) === 'unknown');
$frame = fn (string $n, string $src = 'builtin') => \SPM\Domain\Backgrounds::framing(['name' => $n, 'source' => $src]);
check('tall subjects keep their top', $frame('temple-spire-evening')[0] === 'left top' && $frame('temple-sunrise')[0] === 'center top' && $frame('meetinghouse-spring')[0] === 'center top');
check('other backgrounds stay centered', $frame('olive-branch') === ['center', 'cover'] && $frame('temple-sunrise', 'upload') === ['center', 'cover']);
$zones = Clock::zonesByRegion();
check('every time zone is offered', array_sum(array_map('count', $zones)) === count(DateTimeZone::listIdentifiers())
    && $zones['Europe']['Europe/London'] === 'London' && isset($zones['Africa'], $zones['Asia'], $zones['Pacific'], $zones['Other']['UTC']));
check('time zone names are checked', Clock::isZone('Asia/Tokyo') && !Clock::isZone('Mars/Base') && !Clock::isZone(''));
Settings::set('timezone', 'Asia/Tokyo');
Clock::freeze('2026-12-28 00:30'); // Monday in Tokyo, still Sunday in Denver
check('another time zone decides the day', Clock::today() === '2026-12-28');
Settings::set('timezone', 'America/Denver');
check('the same moment in Denver', Clock::today() === '2026-12-27');
check('next Sunday', Programs::nextSunday('2026-12-27') === '2026-12-27' && Programs::nextSunday('2026-12-28') === '2027-01-03');
check('districts have only branches', \SPM\Domain\Leadership::unitSettings('ward', 'district') === ['parent_type' => 'district', 'unit_type' => 'branch']);
$refused = static function (string $email, int $except = 0): bool {
    try {
        Users::cleanEmail($email, $except);
        return false;
    } catch (DomainException) {
        return true;
    }
};
$first = Users::all()[0];
check('emails are checked', $refused('nope') && $refused((string) $first['email']) && !$refused((string) $first['email'], (int) $first['id']));
check('agreement hash stable', \SPM\Install\Agreement::hash() === \SPM\Install\Agreement::hash() && strlen(\SPM\Install\Agreement::hash()) === 64);
check('disclaimer has ward', str_contains(Settings::disclaimer(), Settings::get('ward_name')) && !str_contains(Settings::disclaimer(), '{ward}'));

Clock::freeze(null);
echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
