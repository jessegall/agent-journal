<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ListenerAnswerScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A listener inside the command's transaction that yields or returns an answer is a TransactionResultListener, the
 * only kind whose answers the bus runs; any other drops them without a word.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class ListenerAnswersTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ListenerAnswers';

    private const string FIX = 'Implement TransactionResultListener, so the bus runs what the listener answers:';

    public function test_an_answer_a_listener_drops_is_found_and_one_it_runs_is_not(): void
    {
        $this->assertSame([
            self::FIXTURES.'/DroppedAnswerListener.php:18 handle',
            self::FIXTURES.'/DroppedAnswerListener.php:23 handleOther',
        ], self::faultsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_listener_drops_its_answers(): void
    {
        $faults = self::faultsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders(new ListenerAnswerScan(), $folders) as $path => $found) {
            foreach ($found as $fault) {
                [$line, $method] = explode(' ', $fault, 2);
                $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$method}";
            }
        }

        sort($faults);

        return $faults;
    }
}
