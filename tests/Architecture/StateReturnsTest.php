<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\StateReturnScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A state's lifecycle, hook and fact methods and a listener's handle method give nothing, a command or an event
 * returned straight, or several yielded, never an array: read from the syntax tree of each one, its declared type,
 * every return and every yield. The engine checks the values themselves as it reads them.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class StateReturnsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/StateReturns/ArrayReplyState.php';

    public function test_no_state_method_or_listener_gives_an_array(): void
    {
        $this->assertNoResults($this->faultsIn([base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []]));
    }

    public function test_an_array_type_and_an_array_or_plain_value_given_are_named_and_a_closure_is_not(): void
    {
        $this->assertSame([
            self::FIXTURE.':20 onEnter declares an array',
            self::FIXTURE.':22 onEnter gives an array',
            self::FIXTURE.':25 onSessionStarted declares an iterable, not a Generator',
            self::FIXTURE.':27 onSessionStarted gives an array',
            self::FIXTURE.':29 onSessionStarted gives a plain value',
            self::FIXTURE.':37 onContextCompacted always yields its one answer: return it',
            self::FIXTURE.':44 onSessionEnded yields from elsewhere: yield each answer here',
            self::FIXTURE.':47 onToolFinished only delegates, as every state does: remove it',
        ], $this->faultsIn([base_path('tests/Fixtures/StateReturns')]));
    }

    public function test_a_behaviour_cannot_return_a_state_to_push(): void
    {
        $path = base_path('tests/Fixtures/StateBehaviours/PushesStateBehaviour.php');
        $findings = ScanCache::findingsByFile(new StateReturnScan(), [$path]);

        self::assertCount(1, $findings[$path]);
        self::assertStringContainsString(StateReturnScan::BEHAVIOUR_PUSH, $findings[$path][0]);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders(new StateReturnScan(), $folders) as $path => $found) {
            foreach ($found as $fault) {
                [$line, $what] = explode(' ', $fault, 2);
                $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$what}";
            }
        }

        sort($faults);

        return $faults;
    }
}
