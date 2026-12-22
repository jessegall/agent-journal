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
use Illuminate\Support\Arr;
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
     * @param  PluginCheckRun  $run
     * @return list<PluginFindingFileData>
     */
    public function filesOf(PluginCheckRun $run): array
    {
        return self::rowsOf($run->findings)
            ->groupBy(static fn (array $finding): string => self::textOf($finding, 'path')->getOrElse(__('plugins.values.none')))
            ->map(fn (Collection $findings, string $path): PluginFindingFileData => PluginFindingFileData::from([
                'path' => $path,
                'findings' => $findings->map($this->findingOf(...))->values()->all(),
            ]))
            ->values()
            ->all();
    }

    /**
     * How far the run came; none for a run that reported nothing of it.
     *
     * @param  PluginCheckRun  $run
     * @return Option<PluginCoverageData>
     */
    public function coverageOf(PluginCheckRun $run): Option
    {
        $report = new Collection($run->coverage);
        $checked = new Collection((array) $report->get('checked'))->filter(is_string(?));
        $rows = self::rowsOf($report->get('skipped'));

        if ($checked->isEmpty() && $rows->isEmpty()) {
            return new None();
        }

        [$skipped, $leftOut] = $rows->partition(self::isMissed(...));

        $files = $skipped->filter(static fn (array $row): bool => self::textOf($row, 'rule')->isEmpty());
        $missed = self::rulesOf($skipped);
        $whole = $checked->diff($missed)->map($this->words->rule(...));

        $lines = $skipped->map($this->skippedOf(...));
        $leftOutLines = $leftOut->map($this->skippedOf(...));

        $coverage = PluginCoverageData::from([
            'checked' => $whole->values()->all(),
            'missed' => $missed->count(),
            'missedFiles' => $files->count(),
            'skipped' => $lines->values()->all(),
            'leftOut' => $leftOutLines->values()->all(),
        ]);

        return new Some($coverage);
    }

    /**
     * Why the whole run failed or fell short, in words; none when it did not.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    public function reasonOf(PluginCheckRun $run): Option
    {
        $reported = self::textOf((array) $run->coverage, 'reason');

        return Option::fromValue($run->reason)->orElse($reported)->map($this->words->reason(...));
    }

    /**
     * The line of one finding.
     *
     * @param  array<array-key, mixed>  $finding
     * @return PluginFindingData
     */
    private function findingOf(array $finding): PluginFindingData
    {
        return PluginFindingData::from([
            'line' => (int) self::textOf($finding, 'line')->getOrElse(0),
            'rule' => self::textOf($finding, 'rule')->map($this->words->rule(...)),
            'text' => self::textOf($finding, 'text'),
        ]);
    }

    /**
     * The line of a rule that was not judged.
     *
     * @param  array<array-key, mixed>  $row
     * @return PluginSkippedRuleData
     */
    private function skippedOf(array $row): PluginSkippedRuleData
    {
        return PluginSkippedRuleData::from([
            'rule' => self::textOf($row, 'rule')->map($this->words->rule(...)),
            'file' => self::textOf($row, 'file'),
            'reason' => self::textOf($row, 'reason')->map($this->words->reason(...)),
        ]);
    }

    /**
     * The rules the rows name, each once.
     *
     * @param  Collection<int, array<array-key, mixed>>  $rows
     * @return Collection<int, string>
     */
    private static function rulesOf(Collection $rows): Collection
    {
        return $rows->flatMap(static fn (array $row): array => [...self::textOf($row, 'rule')])->unique();
    }

    /**
     * Whether the check meant to look at what the row names and did not: a file, or a rule that stopped.
     *
     * @param  array<array-key, mixed>  $row
     * @return bool
     */
    private static function isMissed(array $row): bool
    {
        return self::textOf($row, 'file')->isDefined()
            || self::textOf($row, 'reason')->isSameAs(new Some(self::RULE_STOPPED));
    }

    /**
     * The rows of a list in the report.
     *
     * @param  mixed  $list
     * @return Collection<int, array<array-key, mixed>>
     */
    private static function rowsOf(mixed $list): Collection
    {
        return new Collection((array) $list)->filter(is_array(?))->values();
    }

    /**
     * The text or number a row holds under the key; none for anything else.
     *
     * @param  array<array-key, mixed>  $row
     * @param  string  $key
     * @return Option<string>
     */
    private static function textOf(array $row, string $key): Option
    {
        return Option::fromValue(Arr::get($row, $key))->filter(is_scalar(...))->map(strval(...));
    }
}
