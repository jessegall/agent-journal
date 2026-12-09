<?php

declare(strict_types=1);

namespace Tests\Machinery\Actors;

use App\Actors\ActorAttention;
use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Sessions\Models\TurnDispatch;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Asking an agent to look at what is new queues a run for an agent whose session runs or was ended, and none for an
 * agent that never ran.
 */
#[TestsMachinery(ActorAttention::class)]
final class ActorAttentionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_agent_whose_session_was_ended_gets_a_run(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $this->journal->asOwner(new StopAgentCommand($agent->id));

        $this->attend($agent->id, 'Main');

        $dispatch = TurnDispatch::query()->sole();
        $this->assertSame($agent->id, $dispatch->request?->agentId);
    }

    public function test_an_agent_that_never_ran_gets_none(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');

        $this->attend($agent->id, 'Main');

        $this->assertSame(0, TurnDispatch::query()->count());
    }

    /**
     * Asks for the agent's attention for a message the owner posts to its inbox.
     */
    private function attend(string $agentId, string $agentName): void
    {
        $inbox = $this->journal->inboxCalled($agentName);
        $message = $this->journal->postMessage('Owner', $inbox, 'Look at this.');

        $this->app->make(ActorAttention::class)->request(
            ActorReference::forAgent($agentId),
            AttentionOrigin::message($message->id),
        );
    }
}
