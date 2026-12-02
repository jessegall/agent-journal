<?php

declare(strict_types=1);

namespace Tests\Machinery\Actors;

use App\Actors\ActorAttention;
use App\Actors\AttentionOrigin;
use App\Actors\AttentionOutcome;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Jobs\RunSession;
use App\Support\ActorReference;
use Illuminate\Support\Facades\Bus;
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

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([RunSession::class]);
    }

    public function test_an_agent_whose_session_was_ended_gets_a_run(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $this->journal->asOwner(new StopAgentCommand($agent->id));

        $outcome = $this->attend($agent->id);

        $this->assertNotNull($outcome->requestId);
        Bus::assertDispatched(RunSession::class, fn (RunSession $run) => $run->request->agentId === $agent->id);
    }

    public function test_an_agent_that_never_ran_gets_none(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');

        $outcome = $this->attend($agent->id);

        $this->assertNull($outcome->requestId);
        Bus::assertNotDispatched(RunSession::class);
    }

    private function attend(string $agentId): AttentionOutcome
    {
        return $this->app->make(ActorAttention::class)->request(
            ActorReference::forAgent($agentId),
            AttentionOrigin::message('01m8message00000000000000a'),
        );
    }
}
