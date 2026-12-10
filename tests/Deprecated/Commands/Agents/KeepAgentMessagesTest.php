<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Commands\KeepAgentMessages\KeepAgentMessagesCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\PendingAgentMessage;
use App\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The messages a hook left for an agent that went idle wait for its next turn, and the agent is asked for that turn.
 */
#[TestsCommand(KeepAgentMessagesCommand::class)]
final class KeepAgentMessagesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_messages_wait_and_the_agent_is_asked_for_a_turn(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $this->journal->asOwner(new StopAgentCommand($agent->id));
        $actor = ActorReference::forAgent($agent->id);
        $messages = ['Read the plan.', 'Then start phase one.'];

        $this->journal->asSystem(new KeepAgentMessagesCommand($actor, AttentionOrigin::agentMessages('hook-1'), $messages));

        $kept = PendingAgentMessage::query()->where('actor_id', $agent->id)->pluck('lines')->flatten()->all();
        $this->assertEqualsCanonicalizing($messages, $kept);
        $this->assertSame($agent->id, TurnDispatch::query()->sole()->request?->agentId);
    }
}
