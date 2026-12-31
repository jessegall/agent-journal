<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentMessageGate::class)]
final class AgentMessageGateTest extends EngineTestCase
{
    use GuardsAgentMessages;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The refusals raised, in order.
     *
     * @var list<AgentMessageRefused>
     */
    private array $refusals = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(AgentMessageRefused::class, function (AgentMessageRefused $event): void {
            $this->refusals[] = $event;
        });
    }

    public function test_an_agent_is_refused_with_the_guards_words_and_nothing_is_saved(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($agent);

        $this->guardMessagesWith(new RefusingGuard([$inbox->id]));

        $command = new CreateMessageCommand($inbox->id, CreateMessageData::new('Hello'));

        try {
            $this->asActor($agent, fn () => $this->dispatch($command));

            $this->fail('The message was saved.');
        } catch (InboxRefused $refused) {
            $this->assertSame(RefusingGuard::REASON, $refused->getMessage());
        }

        $this->assertDatabaseCount('messages', 0);
        $this->assertCount(1, $this->refusals);
        $this->assertSame($agent->actorId(), $this->refusals[0]->writerId);
        $this->assertSame($inbox->id, $this->refusals[0]->inboxId->get());
        $this->assertSame(RefusingGuard::REASON, $this->refusals[0]->reason);
        $this->assertSame('Hello', $this->refusals[0]->body->get());
        $this->assertSame([$agent->actorId()], $this->refusals[0]->memberIds);
        $this->assertFalse($this->refusals[0]->isAnswered);
    }

    public function test_the_guard_is_asked_for_neither_a_user_nor_the_journal(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($user, $agent);
        $guard = new RefusingGuard([$inbox->id]);

        $this->guardMessagesWith($guard);

        $inboxes = $this->domain(InboxesApi::class);
        $journal = new Some(MessageGuarding::JournalWords);

        $this->asActor($user, fn () => $inboxes->send($inbox->id, 'By a user.'));
        $this->current()->actingAsJournal(fn () => $inboxes->send($inbox->id, 'By the journal.'));
        $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'Words of the journal.', guarding: $journal));

        $this->assertSame([], $guard->asked);
        $this->assertDatabaseCount('messages', 3);
    }

    public function test_the_message_tool_answers_with_the_refusal(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($agent);

        $this->guardMessagesWith(new RefusingGuard([$inbox->id]));

        $this->asActor($agent, function () use ($inbox): void {
            JournalServer::tool(CreateMessageTool::class, [
                'to' => $inbox->id,
                'body' => 'Hello',
            ])->assertHasErrors([RefusingGuard::REASON]);
        });

        $this->assertDatabaseCount('messages', 0);
        $this->assertTrue($this->refusals[0]->isAnswered);
    }

    public function test_an_agent_making_an_inbox_or_adding_to_one_is_asked_too(): void
    {
        $agent = $this->agentActor();
        $other = $this->agentActor();
        $inbox = $this->inboxWith($agent);
        $guard = new RefusingGuard();

        $this->guardMessagesWith($guard);

        $this->asActor($agent, function () use ($inbox, $other): void {
            JournalServer::tool(CreateInboxTool::class, [
                'label' => 'Aside',
                'members' => [$other->actorId()],
            ])
                ->assertHasErrors([RefusingGuard::REASON]);

            JournalServer::tool(AddInboxMemberTool::class, [
                'inbox' => $inbox->id,
                'member' => $other->actorId(),
            ])
                ->assertHasErrors([RefusingGuard::REASON]);

            JournalServer::tool(CreateMessageTool::class, [
                'to' => $other->actorId(),
                'body' => 'Hello',
            ])
                ->assertHasErrors([RefusingGuard::REASON]);
        });

        $this->assertSame(["open {$agent->actorId()}", "add {$agent->actorId()} {$inbox->id} {$other->actorId()}",
            "open {$agent->actorId()}"], $guard->asked);

        $pair = [$agent->actorId(), $other->actorId()];
        $first = $this->refusals[2];

        $this->assertSame($pair, $first->memberIds);
        $this->assertSame('Hello', $first->body->get());
        $this->assertTrue($first->inboxId->isEmpty());
        $this->assertSame($pair, $this->refusals[1]->memberIds);
        $this->assertDatabaseCount('inboxes', 1);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_without_a_guard_nothing_is_read(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($agent);
        $gate = $this->guardMessagesWith();
        $writerId = $agent->actorId();

        DB::enableQueryLog();

        $gate->assertMayOpen($writerId, [$writerId]);
        $gate->assertMayAdd($writerId, $inbox->id, $writerId);

        $this->assertSame([], DB::getQueryLog());
    }
}
