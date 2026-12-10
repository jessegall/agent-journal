<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use Domain\Plans\Mcp\Tools\PhaseReadTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A main agent reads one phase of a plan with its tasks.
 */
#[TestsMcpTool(PhaseReadTool::class)]
final class PhaseReadToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');

        $journal->withFixtures(PlanFixtureBuilder::class, fn (PlanFixtureBuilder $plans) => $plans
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $release) => $release->addPhase('Design')));

        $phase = $journal->fixtures(PlanFixtureBuilder::class)->phaseCalled('Design');

        return ToolCall::by($start)->arguments(['phase_id' => $phase->id]);
    }
}
