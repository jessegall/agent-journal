<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\PlansDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent drafts a plan with a title, a brief and its type, and is given the plan.
 */
#[TestsMcpTool(CreatePlanTool::class)]
final class CreatePlanToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');

        return ToolCall::by($start)
            ->arguments([
                'title' => 'Release',
                'brief' => 'Ship version 6.',
                'type' => 'build',
                'request_key' => 'plans-1',
            ])
            ->reply(CreatePlanCommand::class, Str::ulid())
            ->expects(CreatePlanCommand::class, [
                'title' => 'Release',
                'brief' => 'Ship version 6.',
                'type' => PlanType::Build,
            ]);
    }
}
