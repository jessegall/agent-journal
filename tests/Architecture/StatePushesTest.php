<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\StatePushScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses application and domain code.')]
final class StatePushesTest extends TestCase
{
    public function test_states_and_stack_machinery_own_state_placement(): void
    {
        $findings = [];

        foreach (ScanCache::findingsInFolders(new StatePushScan(), [app_path(), ...DomainFiles::domainCode()]) as $file => $lines) {
            foreach ($lines as $line) {
                $findings[] = "{$file}:{$line}";
            }
        }

        $this->assertNoResults($findings);
    }

    public function test_a_non_state_stack_push_is_found_and_stack_machinery_passes(): void
    {
        $fixture = base_path('tests/Fixtures/StatePushes/WritesStack.php');
        $engine = app_path('States/Mutations/StatePush.php');

        $this->assertSame(
            [$fixture => [17, 18], $engine => []],
            ScanCache::findingsByFile(new StatePushScan(), [$fixture, $engine]),
        );
    }
}
