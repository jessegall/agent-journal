<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Commands\SaveHookCall\SaveHookCallCommand;
use App\Agents\Models\AgentStackRecord;
use App\Agents\Models\PendingAgentMessage;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Support\Storage\Data\RecordedReply;
use App\Drivers\Support\Storage\Data\RecordedStepList;
use App\Records\Models\Link;
use App\States\Data\StackTarget;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A hook's answer consumes the waiting messages its reply delivered and records the call linked to its stack.
 */
#[TestsCommand(SaveHookCallCommand::class)]
final class SaveHookCallTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_delivered_message_is_consumed_and_the_call_recorded_and_linked(): void
    {
        $session = $this->journal->idleAgent('Main')->startSession('Main', 'Main')->sessionCalled('Main');
        $target = new StackTarget($session->agent_id, $session->id);
        $stack = AgentStackRecord::query()->authorizedFor($target)->sole();
        $actor = ActorReference::forAgent($session->agent_id);
        [$waiting] = PendingAgentMessage::createMany($actor, AttentionOrigin::agentMessages('hook-0'), ['Read it.']);

        $this->journal->asSystem(new SaveHookCallCommand(
            $stack->id,
            $session->agent_id,
            $session->id,
            'hook-1',
            inputDigest: 'digest',
            reply: RecordedReply::of(ReplyType::Allow, ''),
            steps: RecordedStepList::of([]),
            waitingMessageIds: [$waiting->id],
        ));

        $saved = $stack->fresh();
        $call = $saved?->hookCalls()->sole();
        $this->assertNull(PendingAgentMessage::query()->find($waiting->id));
        $this->assertTrue(Link::query()->where('target_id', $call?->id)->where('source_id', $stack->id)->exists());
    }
}
