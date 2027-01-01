<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use SimpleXMLElement;
use Tests\Support\TimeLimits\Exceptions\TestTimedOut;

/**
 * The failed tests of the report PHPUnit writes, those that ran out of time apart from those that failed.
 */
final readonly class TestFaults
{
    /**
     * @param  list<TestFault>  $faults
     */
    private function __construct(public array $faults) {}

    /**
     * Those of the report in the file; none without a whole report.
     */
    public static function in(string $log): self
    {
        $xml = is_file($log) ? simplexml_load_file($log, options: LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET) : false;
        $cases = $xml === false ? [] : ($xml->xpath('//testcase[error or failure]') ?: []);

        return new self(array_map(self::faultOf(...), $cases));
    }

    /**
     * How the run these come from ended: out of time only when every failed test ran out of it.
     */
    public function outcomeOfFailedRun(): CheckOutcome
    {
        $isOutOfTime = $this->faults !== [] && array_all($this->faults, static fn (TestFault $fault): bool => $fault->isOutOfTime());

        return $isOutOfTime ? CheckOutcome::RanOutOfTime : CheckOutcome::Failed;
    }

    /**
     * A line for each test that ran out of time, with the part it was in.
     *
     * @return list<string>
     */
    public function ranOutLines(): array
    {
        $lines = [];

        foreach ($this->faults as $fault) {
            foreach ($fault->ranOutIn as $stage) {
                $lines[] = "Ran out of time · {$fault->test} · {$stage->value}";
            }
        }

        return $lines;
    }

    /**
     * These faults and those of another run.
     */
    public function and(self $other): self
    {
        return new self([...$this->faults, ...$other->faults]);
    }

    /**
     * No fault at all.
     */
    public static function none(): self
    {
        return new self([]);
    }

    private static function faultOf(SimpleXMLElement $case): TestFault
    {
        $report = (string) ($case->error[0] ?? $case->failure[0]);

        return new TestFault("{$case['class']}::{$case['name']}", TestTimedOut::stageIn($report));
    }
}
