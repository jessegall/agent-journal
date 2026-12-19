<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;

#[ToolTest(CreateMessageTool::class)]
final class CreateMessageToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_member_writes_a_message(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => 'Hello',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => 'Hello',
            'number' => 1,
        ]);
    }

    public function test_a_message_answers_another_by_its_number(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $question = $this->domain(InboxesApi::class)->send($inbox->id, 'Ready?');

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => 'Yes',
            'repliesToMessage' => $question->number,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('messages', [
            'body' => 'Yes',
            'replies_to_message_id' => $question->id,
        ]);
    }

    public function test_messages_to_an_agent_go_in_the_one_inbox_they_share(): void
    {
        Queue::fake();

        $writer = $this->actor();
        $agent = $this->agentActor();
        $agents = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()));
        $named = $agents->firstOrFail();

        foreach (["agent:{$named->number}", $named->id, $agent->actorId()] as $recipient) {
            JournalServer::tool(CreateMessageTool::class, [
                'to' => $recipient,
                'body' => 'Which fruit?',
            ])->assertHasNoErrors();
        }

        $inbox = Inbox::query()->withMember($agent)->sole();

        $this->assertSame(3, $inbox->messages()->count());
        $this->assertTrue($inbox->hasMember($writer));
    }
}
