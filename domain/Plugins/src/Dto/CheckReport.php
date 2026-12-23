<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Enums\CheckRunState;
use Illuminate\Support\Arr;

/**
 * What a checker found in a snapshot: the outcome, each finding as a rule id and a place, and which rules it checked
 * and skipped and why.
 */
final readonly class CheckReport
{
    /**
     * The version of the printed report the journal reads.
     */
    private const int VERSION = 1;

    /**
     * @param  CheckRunState  $state
     * @param  list<array{rule: string, path: string, line: int, text?: string}>  $findings
     * @param  array<string, mixed>  $coverage
     */
    public function __construct(public CheckRunState $state, public array $findings, public array $coverage) {}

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

        $state = match (true) {
            $findings !== [] => CheckRunState::Findings,
            $isComplete => CheckRunState::Passed,
            default => CheckRunState::Incomplete,
        };

        return new self($state, $findings, self::coverageOf($report, $isComplete));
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
            'rule' => '',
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
     * The text the row holds under the key; empty when it holds none.
     *
     * @param  array<array-key, mixed>  $row
     * @param  string  $key
     * @return string
     */
    private static function textOf(array $row, string $key): string
    {
        if (is_string($row[$key] ?? null)) {
            return $row[$key];
        }

        return '';
    }
}
