<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Hooks;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Agents\Models\PendingAgentMessage;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\HandOverWaitingMessage;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * A message that waited for the agent is handed over at its next hook and stops waiting only once the saved reply
 * held its lines.
 */
#[TestsMachinery(HandOverWaitingMessage::class)]
final class HandOverWaitingMessagesTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'pending_agent_messages'];

    public function test_a_waiting_message_the_reply_held_stops_waiting(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = ActorReference::of($this->journal->agentCalled('Writer'));
        PendingAgentMessage::createMany($writer, AttentionOrigin::guidance('guidance-1'), ['Read the brief before you go on.']);

        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->toolFinished('ls', fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(0, PendingAgentMessage::query()->ownedBy($writer)->count());
    }

    private function outputState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new OutputStart('run-1', $this->journal->agentCalled('Writer')->id, 1));
    }
}
