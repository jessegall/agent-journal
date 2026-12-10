<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StateReturnScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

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
        $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
    }

    public function test_an_array_type_and_an_array_or_plain_value_given_are_named_and_a_closure_is_not(): void
    {
        $path = base_path(self::FIXTURE);
        $found = ArchitectureTester::findingsByFile(StateReturnScan::class, [$path])[$path];
        $lines = array_map(fn (string $fault) => (int) strtok($fault, ' '), $found);

        $this->assertSame([20, 22, 25, 27, 29, 37, 44, 47], $lines);
    }

    public function test_a_behaviour_cannot_return_a_state_to_push(): void
    {
        $path = base_path('tests/Fixtures/StateBehaviours/PushesStateBehaviour.php');
        $findings = ArchitectureTester::findingsByFile(StateReturnScan::class, [$path]);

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

        foreach (ArchitectureTester::findingsInFolders(StateReturnScan::class, $folders) as $path => $found) {
            foreach ($found as $fault) {
                [$line, $what] = explode(' ', $fault, 2);
                $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$what}";
            }
        }

        sort($faults);

        return $faults;
    }
}
