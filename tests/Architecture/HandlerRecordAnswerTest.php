<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandlerStringAnswerScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler answers with the record it made or resolved, never with that record's id as a string: the bus
 * hands its caller the record's identity. The handlers that still answer with a string are in a baseline that only
 * shrinks.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerRecordAnswerTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerRecordAnswers';

    private const string BASELINE = 'tests/Architecture/Support/handler-string-answer-baseline.json';

    public function test_a_string_answer_is_found_and_a_record_answer_passes(): void
    {
        $found = array_keys(self::findingsIn([base_path(self::FIXTURES)]));

        $this->assertSame([
            self::fixtureFinding('StringAnswerHandler.php'),
            self::fixtureFinding('YieldedStringAnswerHandler.php'),
        ], $found);
    }

    public function test_only_the_handlers_in_the_baseline_answer_with_a_string(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baselineAt(self::BASELINE), self::findingsIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $message = 'A handler that answers with a string was added to the baseline: return the record.';

        $this->assertBaselineOnlyShrinks(self::BASELINE, $message);
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new HandlerStringAnswerScan(), $folders) as $path => $faults) {
            foreach ($faults as $fault) {
                $key = self::relativeOf($path).': '.$fault;
                $found[$key] = ($found[$key] ?? 0) + 1;
            }
        }

        ksort($found);

        return $found;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    private static function fixtureFinding(string $file): string
    {
        return self::FIXTURES."/{$file}: ".HandlerStringAnswerScan::FAULT;
    }
}
