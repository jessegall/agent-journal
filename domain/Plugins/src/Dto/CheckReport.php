<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Data\CheckedLanguageData;
use Domain\Plugins\Data\SkippedRuleData;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Arr;

/**
 * What a checker found in a snapshot: the outcome, each finding as a rule id and a place, and which rules it checked
 * and skipped and why. A large project is checked in batches, whose reports are joined to one.
 */
final readonly class CheckReport
{
    /**
     * The version of the printed report the journal reads.
     */
    private const int VERSION = 1;

    /**
     * The exit codes that come with a report: a complete one and an incomplete one.
     */
    private const array REPORT_EXIT_CODES = [0, 3];

    /**
     * The reason of a check that did not end or begin in time.
     */
    public const string OUT_OF_TIME = 'checker-timeout';

    /**
     * @param  CheckRunState  $state
     * @param  list<ReportedFinding>  $findings
     * @param  CheckCoverageData  $coverage
     * @param  Option<string>  $scope  one digest over all the files and rules it read; none when it read a part of them
     */
    public function __construct(
        public CheckRunState $state,
        public array $findings,
        public CheckCoverageData $coverage,
        public Option $scope = new None(),
    ) {}

    /**
     * The report of a check that had nothing to read, as nothing it reads changed.
     */
    public static function withoutChanges(): self
    {
        return new self(CheckRunState::Passed, [], CheckCoverageData::withoutReport('no-changes'));
    }

    /**
     * The report of a check that could not look at every promised rule or file, for the reason.
     */
    public static function incomplete(string $reason): self
    {
        return new self(CheckRunState::Incomplete, [], CheckCoverageData::withoutReport($reason));
    }

    /**
     * The report of a batch of files the check got nothing of: each of them is left out for the reason.
     *
     * @param  list<array{path: string, lines?: list<array{int, int}>}>  $files
     * @param  string  $reason
     * @return self
     */
    public static function withoutFiles(array $files, string $reason): self
    {
        $coverage = CheckCoverageData::withoutReport($reason, array_column($files, 'path'));

        return new self(CheckRunState::Incomplete, [], $coverage);
    }

    /**
     * One report of all batches. A batch without a report leaves the findings of the others; when no batch has one, only
     * the reason of the first stays.
     *
     * @param  non-empty-list<self>  $batches
     * @return self
     */
    public static function joined(array $batches): self
    {
        $reasons = array_map(static fn (self $batch): Option => $batch->reason(), $batches);

        if (array_all($reasons, static fn (Option $reason): bool => $reason->isDefined())) {
            return self::incomplete($reasons[0]->get());
        }

        $findings = array_merge(...array_column($batches, 'findings'));
        $coverage = CheckCoverageData::joined(array_column($batches, 'coverage'));

        return new self(self::stateOf($findings, $coverage->isComplete), $findings, $coverage);
    }

    /**
     * The same report, with what the checker printed beside it.
     */
    public function withPrinted(string $errors): self
    {
        return clone ($this, ['coverage' => $this->coverage->withPrinted($errors)]);
    }

    /**
     * The same report without the rules the closure says are off: their findings, and the rules among those that were
     * checked.
     *
     * @param  Closure(string): bool  $isOff
     * @return self
     */
    public function withoutRules(Closure $isOff): self
    {
        $rules = [...$this->coverage->checked, ...array_column($this->findings, 'rule')];
        $offRules = array_values(array_filter($rules, $isOff));
        $coverage = $this->coverage->withoutRules($offRules);

        $findings = array_values(array_filter(
            $this->findings,
            static fn (ReportedFinding $finding): bool => ! in_array($finding->rule, $offRules, true),
        ));

        return new self(self::stateOf($findings, $coverage->isComplete), $findings, $coverage);
    }

    /**
     * The same report with only the findings in the files the check is for.
     */
    public function within(FilesToCheck $files): self
    {
        $findings = array_values(array_filter(
            $this->findings,
            static fn (ReportedFinding $finding): bool => $files->holds($finding->path),
        ));

        return new self(self::stateOf($findings, $this->coverage->isComplete), $findings, $this->coverage);
    }

    /**
     * The same report, which also says that the project's own settings in the file could not be read and were not followed.
     */
    public function withUnreadableSettings(string $file): self
    {
        $skipped = SkippedRuleData::ofFile($file, 'config-unreadable');

        return clone ($this, ['coverage' => $this->coverage->withSkipped($skipped)]);
    }

    /**
     * The same report, with what it read when that was every file and rule the check is for: only two such reports of the
     * same scope can be compared.
     */
    public function on(CheckoutSnapshot $snapshot, FilesToCheck $files): self
    {
        if (! $this->coverage->isComplete || $snapshot->reach->is(RunReach::Changes)) {
            return $this;
        }

        $rules = $this->coverage->checked;

        sort($rules);

        $scope = hash('sha256', (string) json_encode([$files->limits, [...$snapshot->config], $rules]));

        return clone ($this, ['scope' => new Some($scope)]);
    }

    /**
     * Why the check gave no report at all; none when it gave one.
     *
     * @return Option<string>
     */
    public function reason(): Option
    {
        return $this->coverage->reason;
    }

    /**
     * The report as the checker printed it; an incomplete one when it is not of the version the journal reads. Only a
     * complete report without findings has passed.
     */
    public static function fromPrinted(string $printed): self
    {
        $report = json_decode($printed, true);

        if (! is_array($report) || ($report['version'] ?? 0) !== self::VERSION) {
            return self::incomplete('unreadable-report');
        }

        $findings = array_map(self::findingOf(...), self::rowsOf($report, 'findings'));
        $isComplete = ($report['complete'] ?? false) === true;

        return new self(self::stateOf($findings, $isComplete), $findings, self::coverageOf($report, $isComplete));
    }

    /**
     * The report a container printed, with why there is none when it did not end well: an exit code that comes without a
     * report, no memory left, or no time.
     */
    public static function ofContainer(ContainerResult $result): self
    {
        return match (true) {
            array_any(self::REPORT_EXIT_CODES, $result->hasExitedWith(...)) => self::fromPrinted($result->output)
                ->withPrinted($result->errors->getOrElse('')),
            $result->isOutOfMemory => self::incomplete('checker-out-of-memory'),
            $result->exitCode->isEmpty() => self::incomplete(self::OUT_OF_TIME),
            default => self::incomplete(PluginCheckRun::CHECKER_FAILED),
        };
    }

    /**
     * The outcome of a check with the findings.
     *
     * @param  list<ReportedFinding>  $findings
     * @param  bool  $isComplete
     * @return CheckRunState
     */
    private static function stateOf(array $findings, bool $isComplete): CheckRunState
    {
        return match (true) {
            $findings !== [] => CheckRunState::Findings,
            $isComplete => CheckRunState::Passed,
            default => CheckRunState::Incomplete,
        };
    }

    /**
     * Which rules and files the check looked at, those it left out and why, and which build of the checker it was.
     *
     * @param  array<array-key, mixed>  $report
     * @param  bool  $isComplete
     * @return CheckCoverageData
     */
    private static function coverageOf(array $report, bool $isComplete): CheckCoverageData
    {
        $unchecked = array_map(self::uncheckedOf(...), self::rowsOf($report, 'files.unchecked'));
        $skipped = array_map(self::skippedOf(...), self::rowsOf($report, 'rules.skipped'));

        return CheckCoverageData::from([
            'checked' => self::textsOf($report, 'rules.checked'),
            'skipped' => [...$unchecked, ...$skipped],
            'files' => self::textsOf($report, 'files.checked'),
            'isComplete' => $isComplete,
            'checker' => self::textOf($report, 'checker'),
            'revision' => self::textOf($report, 'revision'),
            'languages' => array_map(self::languageOf(...), self::rowsOf($report, 'languages')),
        ]);
    }

    /**
     * One finding of the report.
     *
     * @param  array<array-key, mixed>  $row
     * @return ReportedFinding
     */
    private static function findingOf(array $row): ReportedFinding
    {
        $rule = self::textOf($row, 'rule');
        $path = self::textOf($row, 'path');
        $text = self::textOf($row, 'text');

        return new ReportedFinding($rule, $path, self::lineOf($row), $text);
    }

    /**
     * The line of the finding, or 0 without a number.
     *
     * @param  array<array-key, mixed>  $row
     * @return int
     */
    private static function lineOf(array $row): int
    {
        $line = $row['line'] ?? 0;

        if (! is_int($line)) {
            return 0;
        }

        return $line;
    }

    /**
     * How much of one language the check read.
     *
     * @param  array<array-key, mixed>  $row
     * @return CheckedLanguageData
     */
    private static function languageOf(array $row): CheckedLanguageData
    {
        return CheckedLanguageData::from([
            'language' => self::textOf($row, 'language'),
            'files' => (int) ($row['files'] ?? 0),
            'unread' => (int) ($row['unread'] ?? 0),
            'reason' => Option::fromValue(self::textOf($row, 'reason'))->getOrElse(null),
        ]);
    }

    /**
     * One file the check could not look at.
     *
     * @param  array<array-key, mixed>  $row
     * @return SkippedRuleData
     */
    private static function uncheckedOf(array $row): SkippedRuleData
    {
        return SkippedRuleData::ofFile(self::textOf($row, 'path'), self::textOf($row, 'reason'));
    }

    /**
     * One rule the check left out for every file.
     *
     * @param  array<array-key, mixed>  $row
     * @return SkippedRuleData
     */
    private static function skippedOf(array $row): SkippedRuleData
    {
        return SkippedRuleData::ofRule(self::textOf($row, 'rule'), self::textOf($row, 'reason'));
    }

    /**
     * The rows the report holds at the path; anything that is no row is left out.
     *
     * @param  array<array-key, mixed>  $report
     * @param  string  $path
     * @return list<array<array-key, mixed>>
     */
    private static function rowsOf(array $report, string $path): array
    {
        return array_values(array_filter(Arr::wrap(Arr::get($report, $path)), is_array(...)));
    }

    /**
     * The texts the report holds at the path.
     *
     * @param  array<array-key, mixed>  $report
     * @param  string  $path
     * @return list<string>
     */
    private static function textsOf(array $report, string $path): array
    {
        return array_values(array_filter(Arr::wrap(Arr::get($report, $path)), is_string(...)));
    }

    /**
     * The text the row holds under the key, without the zero bytes no table takes; empty when it holds none.
     *
     * @param  array<array-key, mixed>  $row
     * @param  string  $key
     * @return string
     */
    private static function textOf(array $row, string $key): string
    {
        if (is_string($row[$key] ?? null)) {
            return str_replace("\0", '', $row[$key]);
        }

        return '';
    }
}
