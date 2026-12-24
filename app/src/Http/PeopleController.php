<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Core\Audit;
use SPM\Core\Request;
use SPM\Domain\Leadership;
use SPM\Domain\Missionaries;

/**
 * Missionaries and Ward & Stake Leadership lists (Bishopric or higher).
 */
final class PeopleController extends Controller
{
    public static function missionaries(Request $req): never
    {
        self::requireUser($req, 'people.manage');
        self::admin('admin/missionaries', ['title' => 'Missionaries', 'nav' => 'missionaries', 'rows' => Missionaries::all()]);
    }

    public static function saveMissionaries(Request $req): never
    {
        self::requireUser($req, 'people.manage');
        $rows = $req->post['rows'] ?? [];
        $n = Missionaries::saveAll(is_array($rows) ? self::rows($rows) : []);
        Audit::log('missionaries.save', null, "$n listed", $req);
        self::back('missionaries', 'ok', "Saved $n missionar" . ($n === 1 ? 'y' : 'ies') . '. Anyone whose return date has passed is hidden from the public page automatically.');
    }

    public static function importMissionaries(Request $req): never
    {
        self::requireUser($req, 'people.manage');
        $f = self::upload($req, 'csv');
        if ($f === null || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 512 * 1024 || !is_uploaded_file((string) $f['tmp_name'])) {
            self::back('missionaries', 'error', 'Choose a CSV file (up to 512 KB).');
        }
        $text = (string) file_get_contents((string) $f['tmp_name']);
        @unlink((string) $f['tmp_name']);
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $n = Missionaries::importCsv($text);
        if ($n === 0) {
            self::back('missionaries', 'error', 'No names were found in that file. The first line must have column headings such as Name, Mission and Email. Nothing was changed.');
        }
        Audit::log('missionaries.import', null, "$n rows", $req);
        self::back('missionaries', 'ok', "Imported $n row" . ($n === 1 ? '' : 's') . '. Check the list, then Save.');
    }

    public static function leadership(Request $req): never
    {
        self::requireUser($req, 'people.manage');
        $byCalling = [];
        $custom = [];
        foreach (Leadership::leaders() as $l) {
            if ($l['calling_id']) {
                $byCalling[(int) $l['calling_id']][] = $l['name'];
            } else {
                $custom[] = $l;
            }
        }
        $tree = [];
        foreach (Leadership::callings() as $c) {
            $tree[$c['unit']][$c['group_name']][] = $c;
        }
        self::admin('admin/leadership', ['title' => Leadership::title(), 'nav' => 'leadership', 'tree' => $tree,
            'byCalling' => $byCalling, 'custom' => $custom]);
    }

    /** Turn the public Missionaries or Leadership page on or off (Administrator or Owner). */
    public static function toggleSection(Request $req): never
    {
        self::requireUser($req, 'settings.site');
        $section = $req->str('section', 20);
        if (!in_array($section, ['missionaries', 'leadership'], true)) {
            \SPM\Core\Response::notFound();
        }
        $on = $req->str('on', 2) === '1';
        \SPM\Core\Settings::set('show_' . $section, $on ? '1' : '0');
        Audit::log('settings.section', $section, $on ? 'on' : 'off', $req);
        self::back($section, 'ok', $on ? 'The page is turned on.' : 'The page is turned off. Its information is kept.');
    }

    public static function saveLeadership(Request $req): never
    {
        self::requireUser($req, 'people.manage');
        $rows = $req->post['rows'] ?? [];
        $n = Leadership::saveAll(is_array($rows) ? self::rows($rows) : []);
        Audit::log('leadership.save', null, "$n names", $req);
        self::back('leadership', 'ok', 'Saved. Callings left blank are hidden on the public page.');
    }

    /** Posted table rows, keeping only text values. @return list<array<string,string>> */
    private static function rows(array $rows): array
    {
        return array_values(array_map(static fn ($r) => array_filter($r, 'is_string'), array_filter($rows, 'is_array')));
    }
}
