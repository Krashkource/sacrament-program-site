<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Auth\Roles;
use SPM\Core\Audit;
use SPM\Core\Clock;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Domain\Announcements;
use SPM\Domain\Backgrounds;
use SPM\Domain\Hymns;
use SPM\Domain\Programs;

/**
 * Programs: list, create, the editor, publishing workflow, preview/PDF, and announcements.
 *
 * Workflow: Program Helpers create and edit drafts and can mark them "ready for review".
 * Bishopric or higher publish and unpublish. Only Bishopric or higher can edit a published program.
 */
final class ProgramController extends Controller
{
    public static function index(Request $req): never
    {
        self::requireUser($req, 'programs.edit');
        $today = Clock::today();
        $all = Programs::all();
        // Programs come newest first; upcoming ones are listed soonest first.
        $upcoming = array_reverse(array_filter($all, static fn ($p) => $p['meeting_date'] >= $today));
        $past = array_values(array_filter($all, static fn ($p) => $p['meeting_date'] < $today));
        $taken = $req->get('taken');
        self::admin('admin/programs', [
            'title' => 'Programs', 'nav' => 'programs', 'upcoming' => $upcoming, 'past' => $past,
            'taken' => is_numeric($taken) ? Programs::find((int) $taken) : null,
            'suggestDate' => self::suggestDate($all, $today),
            'latest' => $past[0] ?? $all[0] ?? null,
            'current' => Programs::current(),
        ]);
    }

    /** JSON for the date picker: is this date already used? */
    public static function checkDate(Request $req): never
    {
        self::requireUser($req, 'programs.edit');
        $date = (string) $req->get('date', '');
        $except = (int) $req->get('except', 0);
        if (!Programs::validDate($date)) {
            Response::json(['valid' => false]);
        }
        $p = Programs::findByDate($date);
        $taken = $p && (int) $p['id'] !== $except;
        Response::json([
            'valid' => true,
            'taken' => $taken,
            'firstSunday' => Programs::isFirstSunday($date),
            'sunday' => (new \DateTimeImmutable($date))->format('w') === '0',
            'label' => $taken ? long_date($p['meeting_date']) . ' (' . Programs::STATUSES[$p['status']] . ')' : null,
            'url' => $taken ? admin_url('programs/' . $p['id']) : null,
        ]);
    }

    public static function create(Request $req): never
    {
        $u = self::requireUser($req, 'programs.edit');
        $date = self::postDate($req, 'meeting_date');
        if ($date === null) {
            self::back('programs', 'error', 'Choose a valid date.');
        }
        // A copied program keeps the source's layout but takes the type chosen here.
        $source = $req->str('start', 20) === 'copy' ? Programs::find($req->int('copy_from')) : null;
        $copyFrom = $source ? (int) $source['id'] : null;
        try {
            $id = Programs::create($date, $req->str('type', 10), (int) $u['id'], $copyFrom);
        } catch (\DomainException | \PDOException $e) {
            $existing = Programs::findByDate($date) ?? throw $e; // taken, perhaps by someone else a moment ago
            Response::redirect(admin_url('programs?taken=' . $existing['id']));
        }
        Audit::log('program.create', $date, $copyFrom ? 'copied from #' . $copyFrom : null, $req);
        self::back('programs/' . $id, 'ok', 'Program created. Fill in the names and hymns, then save.');
    }

    public static function edit(Request $req, array $p): never
    {
        self::requireUser($req, 'programs.edit');
        $program = self::programOr404($p);
        $hymns = [];
        foreach (array_keys(Hymns::BOOKS) as $book) {
            $map = [];
            foreach (Hymns::list((string) $book) as $h) {
                $map[(string) $h['number']] = $h['title'];
            }
            $hymns[(string) $book] = (object) $map;
        }
        self::admin('admin/program-edit', [
            'title' => 'Edit program · ' . short_date($program['meeting_date']),
            'nav' => 'programs',
            'program' => $program,
            'items' => Programs::items((int) $program['id']),
            'announcements' => Announcements::forProgram((int) $program['id']),
            'hymns' => $hymns,
            'backgrounds' => Backgrounds::enabled(),
            'previous' => Programs::previous($program['meeting_date']),
            'canEdit' => self::canEdit($program),
            'canPublish' => Auth::can('programs.publish'),
            'canDelete' => Auth::can('programs.delete'),
            'isPublic' => Programs::isPublic($program),
            'quill' => true,
        ]);
    }

    public static function save(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'programs.edit');
        $program = self::programOr404($p);
        self::guardEdit($program);
        $date = self::postDate($req, 'meeting_date');
        if ($date === null) {
            self::back('programs/' . $program['id'], 'error', 'Choose a valid date.');
        }
        $other = Programs::findByDate($date);
        if ($other && (int) $other['id'] !== (int) $program['id']) {
            self::back('programs/' . $program['id'], 'error', 'Another program already uses ' . long_date($date) . '. Your changes were not saved.');
        }
        $items = json_decode((string) ($req->post['items_json'] ?? '[]'), true);
        if (!is_array($items)) {
            self::back('programs/' . $program['id'], 'error', 'The program items could not be read. Reload the page and try again.');
        }
        $placement = $req->str('announce_placement', 10) === 'bottom' ? 'bottom' : 'newpage';
        $bgName = $req->str('background', 120);
        $validBg = in_array($bgName, array_column(Backgrounds::enabled(), 'name'), true) ? $bgName : null;
        Db::get()->transaction(static function () use ($program, $req, $date, $items, $placement, $validBg, $u) {
            Programs::update((int) $program['id'], [
                'meeting_date' => $date,
                'type' => isset(Programs::TYPES[$req->str('type', 10)]) ? $req->str('type', 10) : 'regular',
                'heading_ward' => self::nullable($req->str('heading_ward', 160)),
                'heading_church' => self::nullable($req->str('heading_church', 160)),
                'presiding' => self::nullable($req->str('presiding', 160)),
                'conducting' => self::nullable($req->str('conducting', 160)),
                'announce_placement' => $placement,
                'background' => $validBg,
            ], (int) $u['id']);
            Programs::saveItems((int) $program['id'], array_values(array_filter($items, 'is_array')));
        });
        Audit::log('program.save', $date, null, $req);
        if ($req->str('after', 10) === 'preview') {
            Response::redirect(admin_url('programs/' . $program['id'] . '/preview'));
        }
        self::back('programs/' . $program['id'], 'ok', 'Saved.');
    }

    /** Change workflow status: review (Helpers and up), published / draft (Bishopric and up). */
    public static function status(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'programs.edit');
        $program = self::programOr404($p);
        $to = $req->str('to', 12);
        if (!isset(Programs::STATUSES[$to])) {
            Response::notFound();
        }
        $isPublisher = Auth::can('programs.publish');
        if (!$isPublisher && !($to === 'review' && $program['status'] === 'draft') && !($to === 'draft' && $program['status'] === 'review')) {
            Response::forbidden('Only the bishopric (or higher) can publish or unpublish programs.');
        }
        Programs::setStatus((int) $program['id'], $to, (int) $u['id']);
        Audit::log('program.status', $program['meeting_date'], $to, $req);
        $msg = match ($to) {
            'published' => Programs::isPublic(['status' => 'published'] + $program)
                ? 'Published. It is on the public site now.'
                : 'Published. It will appear on the public site on Monday, ' . short_date(Programs::weekStart($program['meeting_date'])) . '.',
            'review' => 'Marked ready for review. A member of the bishopric can now publish it.',
            default => 'Moved back to draft. It is no longer on the public site.',
        };
        self::back('programs/' . $program['id'], 'ok', $msg);
    }

    public static function delete(Request $req, array $p): never
    {
        self::requireUser($req, 'programs.delete');
        $program = self::programOr404($p);
        if ($req->str('confirm', 20) !== $program['meeting_date']) {
            self::back('programs/' . $program['id'], 'error', 'Type the date shown to confirm deleting this program.');
        }
        Programs::delete((int) $program['id']);
        Audit::log('program.delete', $program['meeting_date'], null, $req);
        self::back('programs', 'ok', 'Program for ' . long_date($program['meeting_date']) . ' deleted.');
    }

    public static function preview(Request $req, array $p): never
    {
        self::requireUser($req, 'programs.edit');
        $program = self::programOr404($p);
        $editor = admin_url('programs/' . $program['id']);
        self::programPage($program, true, ['back' => $editor, 'pdf' => $editor . '/pdf']);
    }

    public static function pdf(Request $req, array $p): never
    {
        self::requireUser($req, 'programs.edit');
        self::programDownload(self::programOr404($p));
    }

    // --- Announcements --------------------------------------------------------------------

    public static function addAnnouncement(Request $req, array $p): never
    {
        self::requireUser($req, 'announcements.edit');
        $program = self::programOr404($p);
        self::guardEdit($program);
        $title = $req->str('title', 200);
        $id = Announcements::create((int) $program['id'], $title !== '' ? $title : 'New announcement', '', null);
        Response::redirect(admin_url('programs/' . $program['id']) . '#ann-' . $id);
    }

    public static function copyAnnouncements(Request $req, array $p): never
    {
        self::requireUser($req, 'announcements.edit');
        $program = self::programOr404($p);
        self::guardEdit($program);
        $from = Programs::find($req->int('from'));
        if (!$from) {
            self::back('programs/' . $program['id'], 'error', 'There is no earlier program to copy from.');
        }
        Announcements::copyAll((int) $from['id'], (int) $program['id']);
        self::back('programs/' . $program['id'] . '#announcements', 'ok', 'Copied announcements from ' . long_date($from['meeting_date']) . '.');
    }

    public static function saveAnnouncement(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'announcements.edit');
        [$a, $program] = self::announcement((int) $p['id']);
        $showUntil = self::postDate($req, 'show_until');
        $alt = $req->str('photo_alt', 255);
        $body = $req->post['body_html'] ?? '';
        try {
            Announcements::update((int) $a['id'], $req->str('title', 200) ?: 'Announcement', is_string($body) ? $body : '',
                $showUntil, $alt !== '' ? $alt : null);
        } catch (\DomainException $e) {
            self::back('programs/' . $program['id'] . '#ann-' . $a['id'], 'error', $e->getMessage());
        }
        $photo = self::upload($req, 'photo');
        $back = 'programs/' . $program['id'] . '#ann-' . $a['id'];
        if ($photo !== null) {
            if ($req->str('consent', 2) !== '1') {
                self::back($back, 'error', 'Text saved. To add the photo, confirm that everyone pictured has given consent.');
            }
            try {
                Announcements::attachPhoto((int) $a['id'], $photo, (int) $u['id']);
            } catch (\DomainException $e) {
                self::back($back, 'error', 'Text saved, but the photo was not added: ' . $e->getMessage());
            }
        }
        Audit::log('announcement.save', $program['meeting_date'], $a['title'], $req);
        self::back($back, 'ok', 'Announcement saved.');
    }

    public static function deleteAnnouncement(Request $req, array $p): never
    {
        self::requireUser($req, 'announcements.edit');
        [$a, $program] = self::announcement((int) $p['id']);
        Announcements::delete((int) $a['id']);
        self::back('programs/' . $program['id'] . '#announcements', 'ok', 'Announcement deleted.');
    }

    public static function moveAnnouncement(Request $req, array $p): never
    {
        self::requireUser($req, 'announcements.edit');
        [$a, $program] = self::announcement((int) $p['id']);
        Announcements::move((int) $a['id'], $req->str('dir', 4) === 'up' ? -1 : 1);
        Response::redirect(admin_url('programs/' . $program['id']) . '#ann-' . $a['id']);
    }

    public static function removePhoto(Request $req, array $p): never
    {
        self::requireUser($req, 'announcements.edit');
        [$a, $program] = self::announcement((int) $p['id']);
        Announcements::removePhoto((int) $a['id']);
        self::back('programs/' . $program['id'] . '#ann-' . $a['id'], 'ok', 'Photo removed.');
    }

    // --- Helpers --------------------------------------------------------------------------

    private static function programOr404(array $p): array
    {
        return Programs::find((int) $p['id']) ?? Response::notFound();
    }

    /** @return array{0:array,1:array} The announcement and its program, checked for editing. */
    private static function announcement(int $id): array
    {
        $a = Announcements::find($id) ?? Response::notFound();
        $program = Programs::find((int) $a['program_id']) ?? Response::notFound();
        self::guardEdit($program);
        return [$a, $program];
    }

    private static function canEdit(array $program): bool
    {
        return $program['status'] !== 'published' || Auth::level() >= Roles::BISHOPRIC;
    }

    private static function guardEdit(array $program): void
    {
        if (!self::canEdit($program)) {
            Response::forbidden('This program is published. Ask a member of the bishopric to make changes, or to move it back to draft.');
        }
    }

    private static function nullable(string $v): ?string
    {
        return $v === '' ? null : $v;
    }

    /** The first Sunday on or after today that has no program yet. */
    private static function suggestDate(array $all, string $today): string
    {
        $used = array_flip(array_column($all, 'meeting_date'));
        $d = new \DateTimeImmutable(Programs::nextSunday($today));
        for ($i = 0; $i < 60 && isset($used[$d->format('Y-m-d')]); $i++) {
            $d = $d->modify('+7 days');
        }
        return $d->format('Y-m-d');
    }
}
