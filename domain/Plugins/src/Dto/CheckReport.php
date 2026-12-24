<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Enums\CheckRunState;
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
     * The rule that stands for all of them, on a file none of them looked at.
     */
    public const string EVERY_RULE = 'every-rule';

    /**
     * @param  CheckRunState  $state
     * @param  list<array{rule: string, path: string, line: int, text?: string}>  $findings
     * @param  array<string, mixed>  $coverage
     * @param  Option<string>  $scope  one digest over all the files and rules it read; none when it read a part of them
     */
    public function __construct(
        public CheckRunState $state,
        public array $findings,
        public array $coverage,
        public Option $scope = new None(),
    ) {}

    /**
     * The report of a check that could not look at every promised rule or file, for the reason.
     */
    public static function incomplete(string $reason): self
    {
        return new self(CheckRunState::Incomplete, [], [
            'checked' => [],
            'skipped' => [],
            'reason' => $reason,
        ]);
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
        $skipped = [];

        foreach ($files as $file) {
            $skipped[] = [
                'file' => $file['path'],
                'rule' => self::EVERY_RULE,
                'reason' => $reason,
            ];
        }

        return new self(CheckRunState::Incomplete, [], [
            'checked' => [],
            'skipped' => $skipped,
            'reason' => $reason,
        ]);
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
        $coverages = array_column($batches, 'coverage');
        $reasons = array_column($coverages, 'reason');

        if (count($reasons) === count($batches)) {
            return self::incomplete($reasons[0]);
        }

        $findings = array_merge(...array_column($batches, 'findings'));
        $isComplete = array_all($coverages, static fn (array $coverage): bool => $coverage['isComplete'] ?? false);
        $checked = array_merge(...array_column($coverages, 'checked'));

        /** @var list<array{file: string, rule: string, reason: string}> $skipped */
        $skipped = array_merge(...array_column($coverages, 'skipped'));

        return new self(self::stateOf($findings, $isComplete), $findings, [
            ...Arr::except(array_merge(...$coverages), 'reason'),
            'checked' => array_values(array_unique($checked)),
            'skipped' => self::distinct($skipped),
            'files' => array_merge(...array_column($coverages, 'files')),
            'isComplete' => $isComplete,
        ]);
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
        $rules = [...$this->coverage['checked'], ...array_column($this->findings, 'rule')];
        $offRules = array_filter($rules, $isOff);
        $checked = array_values(array_diff($this->coverage['checked'], $offRules));
        $findings = array_values(array_filter(
            $this->findings,
            static fn (array $finding): bool => ! in_array($finding['rule'], $offRules, true),
        ));

        return new self(self::stateOf($findings, $this->isComplete()), $findings, [
            ...$this->coverage,
            'checked' => $checked,
        ]);
    }

    /**
     * The same report, which also says that the project's own settings in the file could not be read and were not followed.
     */
    public function withUnreadableSettings(string $file): self
    {
        $skipped = [
            'file' => $file,
            'rule' => self::EVERY_RULE,
            'reason' => 'config-unreadable',
        ];

        return new self($this->state, $this->findings, [
            ...$this->coverage,
            'skipped' => [$skipped, ...$this->coverage['skipped']],
        ]);
    }

    /**
     * The same report, with what it read when that was every file and rule the check is for: only two such reports of the
     * same scope can be compared.
     */
    public function on(CheckoutSnapshot $snapshot, FilesToCheck $files): self
    {
        if (! $this->isComplete() || $snapshot->changes !== []) {
            return $this;
        }

        $rules = $this->coverage['checked'];

        sort($rules);

        $scope = hash('sha256', (string) json_encode([$files->limits, [...$snapshot->config], $rules]));

        return clone ($this, ['scope' => new Some($scope)]);
    }

    /**
     * Whether it read every file with every rule it had to.
     */
    private function isComplete(): bool
    {
        return $this->coverage['isComplete'] ?? false;
    }

    /**
     * Why the check gave no report at all; none when it gave one.
     *
     * @return Option<string>
     */
    public function reason(): Option
    {
        return Option::fromArraysValue($this->coverage, 'reason');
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
     * The outcome of a check with the findings.
     *
     * @param  list<array<string, mixed>>  $findings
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
     * The files and rules left out, each once: every batch names the rules it left out for all files.
     *
     * @param  list<array{file: string, rule: string, reason: string}>  $skipped
     * @return list<array{file: string, rule: string, reason: string}>
     */
    private static function distinct(array $skipped): array
    {
        $distinct = [];

        foreach ($skipped as $item) {
            $distinct[implode("\n", $item)] = $item;
        }

        return array_values($distinct);
    }

    /**
     * Which rules and files the check looked at, those it left out and why, and which build of the checker it was.
     *
     * @param  array<array-key, mixed>  $report
     * @param  bool  $isComplete
     * @return array<string, mixed>
     */
    private static function coverageOf(array $report, bool $isComplete): array
    {
        $unchecked = array_map(self::uncheckedOf(...), self::rowsOf($report, 'files.unchecked'));
        $skipped = array_map(self::skippedOf(...), self::rowsOf($report, 'rules.skipped'));

        return [
            'checked' => self::textsOf($report, 'rules.checked'),
            'skipped' => [...$unchecked, ...$skipped],
            'files' => self::textsOf($report, 'files.checked'),
            'isComplete' => $isComplete,
            'checker' => self::textOf($report, 'checker'),
            'revision' => self::textOf($report, 'revision'),
        ];
    }

    /**
     * One finding of the report.
     *
     * @param  array<array-key, mixed>  $row
     * @return array{rule: string, path: string, line: int, text: string}
     */
    private static function findingOf(array $row): array
    {
        return [
            'rule' => self::textOf($row, 'rule'),
            'path' => self::textOf($row, 'path'),
            'line' => is_int($row['line'] ?? null) ? $row['line'] : 0,
            'text' => self::textOf($row, 'text'),
        ];
    }

    /**
     * One file the check could not look at.
     *
     * @param  array<array-key, mixed>  $row
     * @return array{file: string, rule: string, reason: string}
     */
    private static function uncheckedOf(array $row): array
    {
        return [
            'file' => self::textOf($row, 'path'),
            'rule' => self::EVERY_RULE,
            'reason' => self::textOf($row, 'reason'),
        ];
    }

    /**
     * One rule the check left out for every file.
     *
     * @param  array<array-key, mixed>  $row
     * @return array{file: string, rule: string, reason: string}
     */
    private static function skippedOf(array $row): array
    {
        return [
            'file' => '',
            'rule' => self::textOf($row, 'rule'),
            'reason' => self::textOf($row, 'reason'),
        ];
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
