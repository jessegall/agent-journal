<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddInboxMemberTool::class)]
final class AddInboxMemberToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $member = $this->newActor();

        JournalServer::tool(AddInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->actorId(),
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->actorId(),
        ]);
    }

    public function test_an_agent_is_added_by_its_id(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $agent = $this->agentActor();
        $filters = AgentFilters::forActors($agent->actorId());
        $agentId = $this->domain(AgentsApi::class)->findMany($filters)->firstOrFail()->id;

        JournalServer::tool(AddInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $agentId,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agent->actorId(),
        ]);
    }
}
