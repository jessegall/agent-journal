<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\StopHoldWriteScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A Stop's hold lives on the agent's stack, as its StopHoldState: no listener, handler or other code outside the stack
 * puts it on an agent runtime or takes a runtime's hold off by hand.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class StopHoldOnStackTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/Hooks/StopHold';

    public function test_nothing_outside_the_stack_holds_a_runtime_for_a_stop(): void
    {
        $this->assertNoResults($this->writesIn(['app', 'domain']));
    }

    public function test_a_handler_that_holds_a_runtime_for_a_stop_and_releases_it_by_hand_is_named(): void
    {
        $this->assertSame([
            self::FIXTURES.'/HoldsRuntimeOnStop.php:17 calls pauseFor',
            self::FIXTURES.'/HoldsRuntimeOnStop.php:18 calls releaseHold',
        ], $this->writesIn([self::FIXTURES]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function writesIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new StopHoldWriteScan(), array_map(base_path(...), $folders)) as $path => $writes) {
            $file = substr($path, strlen(base_path()) + 1);

            if (str_contains($file, '/tests/')) {
                continue;
            }

            foreach ($writes as $write) {
                [$line, $what] = explode(' ', $write, 2);
                $found[] = "{$file}:{$line} {$what}";
            }
        }

        sort($found);

        return $found;
    }
}
