<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Db;
use SPM\Core\Settings;

/**
 * Ward and stake leadership: names and callings only (no contact details).
 *
 * Callings come from an editable list grouped by organization; leaders are names
 * assigned to a calling (or a custom title). Callings with nobody in them, and groups
 * with no filled callings, never appear on the public page.
 */
final class Leadership
{
    /** The unit settings from a form. Districts have only branches. */
    public static function unitSettings(string $unit, string $parent): array
    {
        $parent = $parent === 'district' ? 'district' : 'stake';
        return ['parent_type' => $parent, 'unit_type' => $unit === 'branch' || $parent === 'district' ? 'branch' : 'ward'];
    }

    /** The local unit is a branch (it may belong to a stake or a district). */
    public static function isBranch(): bool
    {
        return Settings::get('unit_type') === 'branch' || self::isDistrict();
    }

    /** The unit belongs to a district (districts contain only branches). */
    public static function isDistrict(): bool
    {
        return Settings::get('parent_type') === 'district';
    }

    /** Use the branch/district wording for callings at this level ("ward" or "stake")? */
    private static function altWording(string $unit): bool
    {
        return $unit === 'stake' ? self::isDistrict() : self::isBranch();
    }

    /** Page title, e.g. "Ward & Stake Leadership", "Branch & Stake Leadership", "Branch & District Leadership". */
    public static function title(): string
    {
        return self::unitLabel('ward') . ' & ' . self::unitLabel('stake') . ' Leadership';
    }

    /** "Ward"/"Branch" for the local level, "Stake"/"District" for the level above. */
    public static function unitLabel(string $unit): string
    {
        if ($unit === 'stake') {
            return self::isDistrict() ? 'District' : 'Stake';
        }
        return self::isBranch() ? 'Branch' : 'Ward';
    }

    /** @return list<array> */
    public static function callings(): array
    {
        return Db::get()->all('SELECT * FROM callings ORDER BY sort, id');
    }

    /** Display name of a calling, using branch or district wording where it applies. */
    public static function callingName(array $c): string
    {
        return self::altWording((string) $c['unit']) && $c['branch_name'] ? $c['branch_name'] : $c['name'];
    }

    /** Display name of a group, e.g. "Stake Primary" -> "District Primary", "Other Ward Leaders" -> "Other Branch Leaders". */
    public static function groupName(string $group, string $unit = 'ward'): string
    {
        if ($unit === 'stake') {
            return self::isDistrict() ? str_replace('Stake', 'District', $group) : $group;
        }
        return self::isBranch() ? str_replace('Ward', 'Branch', $group) : $group;
    }

    /** Shown on the public site: switched on and at least one name entered. */
    public static function isVisible(): bool
    {
        return Settings::bool('show_leadership') && self::hasEntries();
    }

    /** True when at least one leader has a name, i.e. the public page has something to show. */
    public static function hasEntries(): bool
    {
        return self::grouped() !== [];
    }

    /** @return list<array> leaders joined with their calling, in display order */
    public static function leaders(): array
    {
        return Db::get()->all(
            'SELECT l.*, c.unit, c.group_name, c.name AS calling_name, c.branch_name, c.sort AS calling_sort
             FROM leaders l LEFT JOIN callings c ON c.id = l.calling_id
             ORDER BY COALESCE(c.sort, 100000), l.position, l.id'
        );
    }

    /**
     * Public structure: unit => group => list of [calling, name]. Empty groups never appear.
     * @return array<string, array<string, list<array{calling:string,name:string}>>>
     */
    public static function grouped(): array
    {
        $out = ['ward' => [], 'stake' => []];
        foreach (self::leaders() as $l) {
            if (trim((string) $l['name']) === '') {
                continue;
            }
            if ($l['calling_id']) {
                $unit = $l['unit'];
                $group = self::groupName((string) $l['group_name'], (string) $unit);
                $calling = self::callingName(['unit' => $unit, 'name' => $l['calling_name'], 'branch_name' => $l['branch_name']]);
            } else {
                $unit = $l['custom_unit'] === 'stake' ? 'stake' : 'ward';
                $group = $l['custom_group'] ?: 'Other Leaders';
                $calling = (string) $l['custom_title'];
            }
            $out[$unit][$group][] = ['calling' => $calling, 'name' => $l['name']];
        }
        return array_filter($out);
    }

    /**
     * Can more than one person hold this calling? Only clerks and high councilors;
     * everything else (bishop, counselors, presidents, secretaries …) is held by one person.
     */
    public static function allowsMultiple(array $c): bool
    {
        $name = (string) $c['name'];
        return stripos($name, 'Clerk') !== false || stripos($name, 'High Councilor') !== false;
    }

    /** Replace all leaders from the editor rows (in order). */
    public static function saveAll(array $rows): int
    {
        $callings = [];
        foreach (self::callings() as $c) {
            $callings[(int) $c['id']] = $c;
        }
        $valid = $callings;
        $filled = [];
        $db = Db::get();
        return $db->transaction(static function (Db $db) use ($rows, $valid, $callings, &$filled) {
            $db->delete('leaders', '1 = 1');
            $pos = 0;
            foreach ($rows as $r) {
                $name = trim((string) ($r['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $cid = (int) ($r['calling_id'] ?? 0);
                $custom = trim((string) ($r['custom_title'] ?? ''));
                if (!isset($valid[$cid]) && $custom === '') {
                    continue;
                }
                if (isset($valid[$cid])) {
                    // Single callings keep only the first name entered.
                    if (isset($filled[$cid]) && !self::allowsMultiple($callings[$cid])) {
                        continue;
                    }
                    $filled[$cid] = true;
                }
                $db->insert('leaders', [
                    'calling_id' => isset($valid[$cid]) ? $cid : null,
                    'custom_unit' => isset($valid[$cid]) ? null : (($r['custom_unit'] ?? '') === 'stake' ? 'stake' : 'ward'),
                    'custom_group' => isset($valid[$cid]) ? null : (mb_substr(trim((string) ($r['custom_group'] ?? '')), 0, 80) ?: null),
                    'custom_title' => isset($valid[$cid]) ? null : mb_substr($custom, 0, 120),
                    'name' => mb_substr($name, 0, 160), 'position' => ++$pos,
                ]);
            }
            return $pos;
        });
    }

    /** Load the default callings list (installer). */
    public static function seedCallings(): void
    {
        $db = Db::get();
        $sort = 0;
        foreach (require SPM_APP . '/data/callings.php' as [$unit, $group, $name, $branch]) {
            $db->insert('callings', ['unit' => $unit, 'group_name' => $group, 'name' => $name, 'branch_name' => $branch, 'sort' => $sort += 10]);
        }
    }

    /** Callings list as editable text: "unit | group | calling | branch wording". */
    public static function exportCallings(): string
    {
        return implode("\n", array_map(
            static fn ($c) => $c['unit'] . ' | ' . $c['group_name'] . ' | ' . $c['name'] . ($c['branch_name'] ? ' | ' . $c['branch_name'] : ''),
            self::callings()
        ));
    }

    /**
     * Replace the callings list from text. Existing callings keep their ids (and their leaders)
     * when unit + group + name still match; leaders of removed callings become custom entries.
     */
    public static function importCallings(string $text): int
    {
        return Db::get()->transaction(static fn (Db $db) => self::replaceCallings($db, $text));
    }

    private static function replaceCallings(Db $db, string $text): int
    {
        $existing = [];
        foreach (self::callings() as $c) {
            $existing[$c['unit'] . '|' . $c['group_name'] . '|' . $c['name']] = $c;
        }
        $keep = [];
        $sort = 0;
        foreach (preg_split('/\R/', $text) as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 3 || !in_array(strtolower($parts[0]), ['ward', 'stake'], true) || $parts[1] === '' || $parts[2] === '') {
                continue;
            }
            $unit = strtolower($parts[0]);
            $key = $unit . '|' . mb_substr($parts[1], 0, 80) . '|' . mb_substr($parts[2], 0, 120);
            $data = ['unit' => $unit, 'group_name' => mb_substr($parts[1], 0, 80), 'name' => mb_substr($parts[2], 0, 120),
                'branch_name' => isset($parts[3]) && $parts[3] !== '' ? mb_substr($parts[3], 0, 120) : null, 'sort' => $sort += 10];
            if (isset($existing[$key])) {
                $db->update('callings', $data, 'id = :id', ['id' => $existing[$key]['id']]);
                $keep[(int) $existing[$key]['id']] = true;
            } else {
                $keep[$db->insert('callings', $data)] = true;
            }
        }
        if (!$keep) {
            return 0; // nothing readable: keep the current list
        }
        foreach ($existing as $c) {
            if (!isset($keep[(int) $c['id']])) {
                $db->update('leaders', ['calling_id' => null, 'custom_unit' => $c['unit'], 'custom_group' => $c['group_name'], 'custom_title' => $c['name']],
                    'calling_id = :c', ['c' => $c['id']]);
                $db->delete('callings', 'id = :id', ['id' => $c['id']]);
            }
        }
        return count($keep);
    }
}
