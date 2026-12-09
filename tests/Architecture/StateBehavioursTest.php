<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StateBehaviourScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It scans PHP source for state behavior declarations.')]
final class StateBehavioursTest extends TestCase
{
    public function test_states_declare_fresh_named_behaviours(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $findings = ArchitectureTester::findingsInFolders(StateBehaviourScan::class, $folders);

        $this->assertNoResults(array_filter($findings));
    }

    public function test_cached_instantiation_is_named_and_a_conditional_local_list_passes(): void
    {
        $fixtures = base_path('tests/Fixtures/StateBehaviours');
        $stored = $fixtures.'/StoredBehaviourState.php';
        $finishes = $fixtures.'/FinishesForItselfBehaviour.php';

        $findings = array_filter(ArchitectureTester::findingsInFolders(StateBehaviourScan::class, [$fixtures]));

        self::assertEqualsCanonicalizing([$stored, $finishes], array_keys($findings));
        self::assertStringContainsString(StateBehaviourScan::STORED_RECEIVER, $findings[$stored][0]);
        self::assertStringContainsString(StateBehaviourScan::FRESH_DECLARATION, $findings[$stored][1]);
        self::assertStringContainsString(StateBehaviourScan::MUTABLE_PROGRESS, $findings[$finishes][0]);
        self::assertStringContainsString(StateBehaviourScan::FINISH_VALIDATION, $findings[$finishes][1]);
    }
}
