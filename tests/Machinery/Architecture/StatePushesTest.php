<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StatePushScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

#[TimeLimit(seconds: 15, reason: 'It parses application and domain code.')]
final class StatePushesTest extends TestCase
{
    public function test_states_and_stack_machinery_state_location(): void
    {
        $findings = [];

        foreach (ArchitectureTester::findingsInFolders(StatePushScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $file => $lines) {
            foreach ($lines as $finding) {
                $findings[] = "{$file}:{$finding}";
            }
        }

        $this->assertNoResults($findings);
    }

    public function test_a_non_state_stack_push_is_found_and_stack_machinery_passes(): void
    {
        $fixture = base_path('tests/Fixtures/StatePushes/WritesStack.php');
        $engine = app_path('States/Engine/StatePush.php');

        $findings = ArchitectureTester::findingsByFile(StatePushScan::class, [$fixture, $engine]);
        $reported = implode("\n", $findings[$fixture]);

        $this->assertCount(5, $findings[$fixture]);
        $this->assertStringContainsString('::prepare', $reported);
        $this->assertStringContainsString('::persistNext', $reported);
        $this->assertStringContainsString('::create', $reported);
        $this->assertStringContainsString('::withStateOnTop', $reported);
        $this->assertStringContainsString('capability', $reported);
        $this->assertSame([], $findings[$engine]);
    }
}
