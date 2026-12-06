<?php

declare(strict_types=1);

namespace Tests\Machinery\Hooks;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Models\PendingAgentMessage;
use App\Drivers\Hooks\Pipes\Answer\HandOverWaitingMessages;
use App\Resolvers\Agents\PendingAgentMessageResolver;
use App\States\AgentState;
use App\States\StartPayloads\OutputStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A message that waited for the agent is handed over at its next hook and stops waiting only once the saved reply
 * held its lines.
 */
#[TestsMachinery(HandOverWaitingMessages::class)]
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

        $this->assertSame(0, PendingAgentMessageResolver::countFor($writer)->resolve());
    }

    private function outputState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new OutputStart('run-1', $this->journal->agentCalled('Writer')->id, 1));
    }
}
