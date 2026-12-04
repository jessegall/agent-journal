<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\StateBehaviorScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It scans PHP source for state behavior declarations.')]
final class StateBehaviorsTest extends TestCase
{
    public function test_states_declare_fresh_named_behaviors(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $findings = ScanCache::findingsInFolders(new StateBehaviorScan(), $folders);

        $this->assertNoResults(array_filter($findings));
    }

    public function test_cached_construction_is_named_and_a_conditional_local_list_passes(): void
    {
        $fixtures = base_path('tests/Fixtures/StateBehaviors');
        $stored = $fixtures.'/StoredBehaviorState.php';
        $finishes = $fixtures.'/FinishesForItselfBehavior.php';

        $findings = array_filter(ScanCache::findingsInFolders(new StateBehaviorScan(), [$fixtures]));

        self::assertEqualsCanonicalizing([$stored, $finishes], array_keys($findings));
        self::assertStringContainsString(StateBehaviorScan::STORED_RECEIVER, $findings[$stored][0]);
        self::assertStringContainsString(StateBehaviorScan::FRESH_DECLARATION, $findings[$stored][1]);
        self::assertStringContainsString(StateBehaviorScan::MUTABLE_PROGRESS, $findings[$finishes][0]);
        self::assertStringContainsString(StateBehaviorScan::FINISH_CHECK, $findings[$finishes][1]);
    }
}
