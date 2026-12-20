<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Models\Inbox;

#[ToolTest(CreateInboxTool::class)]
final class CreateInboxToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_inbox_is_created_with_its_members(): void
    {
        $this->actor();

        $member = $this->newActor();

        JournalServer::tool(CreateInboxTool::class, [
            'label' => 'Team',
            'members' => [$member->actorId()],
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['label' => 'Team']);
        $this->assertDatabaseHas('inbox_members', ['actor_id' => $member->actorId()]);
    }

    public function test_an_agent_is_named_by_its_number_and_shares_the_inbox_with_its_creator(): void
    {
        $creator = $this->actor();
        $agent = $this->agentActor();
        $filters = AgentFilters::forActors($agent->actorId());
        $number = $this->domain(AgentsApi::class)->findMany($filters)->firstOrFail()->number;

        foreach ([$number, "agent:{$number}", $agent->actorId()] as $index => $named) {
            $label = "Question {$index}";

            JournalServer::tool(CreateInboxTool::class, [
                'label' => $label,
                'members' => [$named, $creator->actorId()],
            ])->assertHasNoErrors();

            $inbox = Inbox::query()->firstWhere('label', $label);
            $expected = [$creator->actorId(), $agent->actorId()];
            $actual = $inbox->members()->pluck('actor_id')->all();

            $this->assertEqualsCanonicalizing(
                $expected,
                $actual,
            );
        }
    }
}
