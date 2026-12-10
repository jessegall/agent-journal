<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Actors;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Deprecated\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * A message sent to an inbox readies every other agent attached to it: the inbox's reading state goes on the agent's
 * stack in the send's own transaction, and the sender gets none.
 */
#[TestsCommand(RequestActorAttentionCommand::class)]
final class RequestActorAttentionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'messages', 'message_reads'];

    public function test_the_recipient_reads_from_its_stack_and_the_sender_gets_nothing(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Writer')->sharedInbox('Writer', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Writer', 'Planner');

        $id = $this->journal->actAs('Writer')->run(new SendMessageCommand($inbox->id, 'Build it.'))->get()->id;
        $this->journal->asSystem(
            new RequestActorAttentionCommand($this->journal->actorCalled('Planner'), AttentionOrigin::message($id)),
        );

        $states = $this->app->make(StateBuilder::class);
        $plannerReading = $states->make(new InboxReading($inbox->id, $this->journal->agentCalled('Planner')->id));
        $writerReading = $states->make(new InboxReading($inbox->id, $this->journal->agentCalled('Writer')->id));
        $this->journal->stateOn('Planner', $plannerReading, fn (StateHandle $reading) => $reading)
            ->assertNoFrame('Writer', $writerReading);
    }

    public function test_an_agent_whose_session_ended_starts_its_turn_with_the_whole_message_under_its_canonical_tag(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Writer')->sharedInbox('Writer', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Writer', 'Planner');
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->asOwner(new StopAgentCommand($writer->id));
        $message = $this->journal->actAs('Planner')->run(new SendMessageCommand($inbox->id, 'Build it.'))->get();

        $actor = $this->journal->actorCalled('Writer');
        $origin = AttentionOrigin::message($message->id);
        $this->journal->asSystem(new RequestActorAttentionCommand(
            $actor,
            $origin,
        ));

        $sent = $inbox->getMessage($message->id);
        $canonicalInbox = strtoupper($inbox->id);
        $text = AgentText::of('core.messages.numbered_prompt', [
            'inbox' => $canonicalInbox,
            'number' => $sent->number,
            'body' => 'Build it.',
            'message' => $sent->id,
            'reply' => '',
            'attachments' => '',
        ]);
        $expected = $this->app->make(AgentTextRenderer::class)->render($text);
        $newest = TurnDispatch::query()->latest('id')->firstOrFail();
        $this->assertSame($expected, $newest->request?->prompt);
    }

    public function test_an_agent_that_never_ran_gets_no_turn(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');
        $inbox = $this->journal->inboxCalled('Main');
        $message = $this->journal->postMessage('Owner', $inbox, 'Look at this.');

        $actor = ActorReference::forAgent($agent->id);
        $origin = AttentionOrigin::message($message->id);
        $this->journal->asSystem(new RequestActorAttentionCommand(
            $actor,
            $origin,
        ));

        $this->assertSame(0, TurnDispatch::query()->count());
    }
}
