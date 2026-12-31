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

    public function test_an_agent_writes_by_its_id_to_an_agent_it_shares_a_chat_with_beside_a_user(): void
    {
        Queue::fake();

        $user = $this->actor();
        $above = $this->agentOn($this->codexAccount('Above'));
        $writer = $this->agentOn($this->codexAccount('Writer'));
        $this->inboxWith($user, $above, $writer);
        $message = [
            'to' => $above->id,
            'body' => 'The part is ready.',
        ];

        $this->asActor($writer, fn () => JournalServer::tool(CreateMessageTool::class, $message)->assertHasNoErrors());

        $this->assertDatabaseHas('messages', ['actor_id' => $writer->actorId(), 'body' => 'The part is ready.']);
    }

    public function test_who_cannot_be_written_to_is_told_what_to_give(): void
    {
        $this->actor();

        $message = [
            'to' => 'Noor',
            'body' => 'Hello',
        ];
        $refusal = __('inboxes.inbox_refused.recipient_unavailable', ['recipient_id' => 'Noor']);

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(CreateMessageTool::class, $message)
            ->assertHasErrors([$refusal]));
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

    public function test_an_answer_to_an_agent_that_asks_for_none_says_it_may_wake_nobody(): void
    {
        Queue::fake();

        $this->actor();

        $asker = $this->agentActor();
        $writer = $this->agentActor();
        $inbox = $this->inboxWith($asker, $writer);
        $question = $this->asActor($asker, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Ready?'));
        $note = __('inboxes.mcp.tools.create_message.idle_reader');

        $answer = [
            'to' => $inbox->id,
            'body' => 'Yes',
            'repliesToMessage' => $question->id,
        ];

        $this->asActor($writer, fn () => JournalServer::tool(CreateMessageTool::class, $answer)
            ->assertHasNoErrors()
            ->assertSee($note));

        $this->asActor($writer, fn () => JournalServer::tool(CreateMessageTool::class, [
            ...$answer,
            'requestsAnswer' => true,
        ])
            ->assertHasNoErrors()
            ->assertDontSee($note));
    }

    public function test_a_message_that_answers_none_says_nothing_about_waking(): void
    {
        Queue::fake();

        $this->actor();

        $other = $this->agentActor();
        $writer = $this->agentActor();
        $inbox = $this->inboxWith($other, $writer);

        $this->asActor($writer, fn () => JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => 'The first part is ready.',
        ])
            ->assertHasNoErrors()
            ->assertDontSee(__('inboxes.mcp.tools.create_message.idle_reader')));
    }

    public function test_an_answer_to_a_user_says_nothing_about_waking(): void
    {
        Queue::fake();

        $user = $this->actor();
        $writer = $this->agentActor();
        $inbox = $this->inboxWith($user, $writer);
        $question = $this->domain(InboxesApi::class)->send($inbox->id, 'Ready?');

        $this->asActor($writer, fn () => JournalServer::tool(CreateMessageTool::class, [
            'to' => $inbox->id,
            'body' => 'Yes',
            'repliesToMessage' => $question->id,
        ])
            ->assertHasNoErrors()
            ->assertDontSee(__('inboxes.mcp.tools.create_message.idle_reader')));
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

    public function test_an_agent_writes_to_an_agent_of_another_user_only_when_they_share_an_inbox(): void
    {
        Queue::fake();

        $this->actor();

        $starter = $this->agentActor();

        $this->actor();

        $started = $this->agentActor();
        $stranger = $this->agentActor();
        $inbox = $this->inboxWith($starter, $started);

        $message = [
            'to' => $starter->actorId(),
            'body' => 'The first part is ready.',
        ];

        $this->asActor($started, fn () => JournalServer::tool(CreateMessageTool::class, $message)->assertHasNoErrors());

        $refusal = __('inboxes.inbox_refused.recipient_unavailable', ['recipient_id' => $starter->actorId()]);

        $this->asActor($stranger, fn () => JournalServer::tool(CreateMessageTool::class, $message)
            ->assertHasErrors([$refusal]));

        $this->assertDatabaseCount('messages', 1);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $started->actorId(),
        ]);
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
