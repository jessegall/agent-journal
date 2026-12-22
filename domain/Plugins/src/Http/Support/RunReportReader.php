<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\PluginCoverageData;
use Domain\Plugins\Data\PluginFindingData;
use Domain\Plugins\Data\PluginFindingFileData;
use Domain\Plugins\Data\PluginSkippedRuleData;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Collection;

/**
 * Reads what a check run reported in the lines of its page: its findings by file, and how far it came. A report is
 * untrusted, so any part of an unknown shape is left out.
 */
final readonly class RunReportReader
{
    /**
     * The reason of a rule that stopped, which left it unjudged although it meant to look.
     */
    private const string RULE_STOPPED = 'rule-failed';

    public function __construct(private CheckWords $words) {}

    /**
     * The findings of the run by file, in the order of the report.
     *
     * @return list<PluginFindingFileData>
     */
    public function filesOf(PluginCheckRun $run): array
    {
        $byPath = [];

        foreach (self::rowsOf($run->findings) as $finding) {
            $path = self::textOf($finding, 'path');
            $byPath[$path][] = PluginFindingData::from([
                'line' => (int) self::textOf($finding, 'line'),
                'rule' => $this->words->rule(self::textOf($finding, 'rule')),
                'text' => self::textOf($finding, 'text'),
            ]);
        }

        return array_map(
            static fn (string|int $path, array $findings): PluginFindingFileData => PluginFindingFileData::from([
                'path' => (string) $path,
                'findings' => $findings,
            ]),
            array_keys($byPath),
            $byPath,
        );
    }

    /**
     * How far the run came; none for a run that reported nothing of it.
     *
     * @return Option<PluginCoverageData>
     */
    public function coverageOf(PluginCheckRun $run): Option
    {
        $coverage = $run->coverage ?? [];
        $checked = array_values(array_filter((array) ($coverage['checked'] ?? []), is_string(...)));
        $rows = self::rowsOf($coverage['skipped'] ?? []);

        if ($checked === [] && $rows === []) {
            return new None();
        }

        [$skipped, $leftOut] = new Collection($rows)
            ->partition(static fn (array $row): bool => self::textOf($row, 'file') !== ''
                || self::textOf($row, 'reason') === self::RULE_STOPPED);
        $files = $skipped->filter(static fn (array $row): bool => self::textOf($row, 'rule') === '');
        $missed = $skipped
            ->map(static fn (array $row): string => self::textOf($row, 'rule'))
            ->filter()
            ->unique();
        $whole = array_values(array_diff($checked, $missed->all()));

        return new Some(PluginCoverageData::from([
            'checked' => array_map($this->words->rule(...), $whole),
            'missed' => $missed->count(),
            'missedFiles' => $files->count(),
            'skipped' => $skipped->map($this->skippedOf(...))->values()->all(),
            'leftOut' => $leftOut->map($this->skippedOf(...))->values()->all(),
        ]));
    }

    /**
     * Why the whole run failed or fell short, in words; none when it did not.
     *
     * @return Option<string>
     */
    public function reasonOf(PluginCheckRun $run): Option
    {
        $reported = self::textOf($run->coverage ?? [], 'reason');
        $reason = (string) $run->reason;

        return Option::fromValue($reason === '' ? $reported : $reason)
            ->filter(static fn (string $code): bool => $code !== '')
            ->map($this->words->reason(...));
    }

    /**
     * The line of a rule that was not judged.
     *
     * @param  array<array-key, mixed>  $row
     */
    private function skippedOf(array $row): PluginSkippedRuleData
    {
        return PluginSkippedRuleData::from([
            'rule' => $this->words->rule(self::textOf($row, 'rule')),
            'file' => self::textOf($row, 'file'),
            'reason' => $this->words->reason(self::textOf($row, 'reason')),
        ]);
    }

    /**
     * The rows of a list in the report.
     *
     * @return list<array<array-key, mixed>>
     */
    private static function rowsOf(mixed $list): array
    {
        return array_values(array_filter((array) $list, is_array(...)));
    }

    /**
     * The text or number a row holds under the key; empty for anything else.
     *
     * @param  array<array-key, mixed>  $row
     */
    private static function textOf(array $row, string $key): string
    {
        $value = $row[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
