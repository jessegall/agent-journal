<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Actors\ActorReference;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\AssignPlanWork\AssignPlanWorkCommand;
use Domain\Plans\Mcp\Tools\AssignPlanWorkTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A main agent assigns a plan and the work under it to an agent.
 */
#[TestsMcpTool(AssignPlanWorkTool::class)]
final class AssignPlanWorkToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $plan = $journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
        $builder = $journal->signedStart('Builder');
        $root = new RecordIdentity('plans.plan', $plan->id);

        return ToolCall::by($start)
            ->arguments([
                'root' => ['type' => 'plans.plan', 'id' => $plan->id],
                'recipient' => ['type' => 'agent', 'id' => $builder->agent->id],
                'request_key' => 'plans-1',
            ])
            ->reply(AssignPlanWorkCommand::class, new AssignmentResult(
                [new AssignmentOutcome($root, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(AssignPlanWorkCommand::class, [
                'root' => $root,
                'recipient' => AssigneeIdentity::ofActorReference(ActorReference::of($builder->agent)),
            ]);
    }
}
