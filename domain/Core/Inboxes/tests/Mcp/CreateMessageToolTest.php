<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateMessageTool::class)]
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
            'requests_answer' => false,
        ]);
    }

    public function test_a_message_of_only_the_important_tag_is_refused(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => "![[Important]]\n",
        ])->assertHasErrors();

        $this->assertDatabaseMissing('messages', ['inbox_id' => $inbox->id]);
    }

    public function test_an_inbox_of_others_takes_no_message(): void
    {
        $inbox = $this->inboxWith($this->actor());

        $message = [
            'to' => $inbox->id,
            'body' => 'Hello',
        ];

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(CreateMessageTool::class, $message)
            ->assertHasErrors());

        $this->assertDatabaseMissing('messages', ['inbox_id' => $inbox->id]);

        $this->actor();

        JournalServer::tool(CreateMessageTool::class, $message)->assertHasNoErrors();
    }

    public function test_a_message_answers_another(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $question = $this->domain(InboxesApi::class)->send($inbox->id, 'Ready?');

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => 'Yes',
            'repliesToMessage' => $question->id,
            'requestsAnswer' => true,
        ])
            ->assertHasNoErrors()
            ->assertSee(["\"inboxId\":\"{$inbox->id}\"", '"number":2'])
            ->assertDontSee(['Yes', 'Ready?', '"body"', '"repliesToMessage"', '"root"']);

        $this->assertDatabaseHas('messages', [
            'body' => 'Yes',
            'replies_to_message_id' => $question->id,
            'requests_answer' => true,
        ]);
    }

    public function test_messages_to_an_agent_go_in_the_one_inbox_they_share(): void
    {
        Queue::fake();

        $writer = $this->actor();
        $agent = $this->agentActor();
        $agents = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()));
        $named = $agents->firstOrFail();

        foreach (["agent:{$named->id}", $named->id, $agent->actorId()] as $recipient) {
            JournalServer::tool(CreateMessageTool::class, [
                'to' => $recipient,
                'body' => 'Which fruit?',
            ])->assertHasNoErrors();
        }

        $inbox = Inbox::query()->withMember($agent)->sole();

        $this->assertSame(3, $inbox->messages()->count());
        $this->assertTrue($inbox->hasMember($writer));
    }

    public function test_a_message_to_oneself_is_refused_and_makes_no_inbox(): void
    {
        $actor = $this->actor();

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $actor->actorId(),
            'body' => 'Hello',
        ])->assertHasErrors([__('inboxes.inbox_refused.message_to_oneself')]);

        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_a_message_without_words_makes_no_inbox(): void
    {
        $this->actor();

        JournalServer::tool(CreateMessageTool::class, [
            'to' => $this->newActor()->actorId(),
            'body' => '',
        ])->assertHasErrors();

        $this->assertDatabaseCount('inboxes', 0);
    }
}
