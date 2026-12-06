<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker starts a new session for an agent whose session was ended, like its last one, before its turn; an
 * agent with a session running keeps it.
 */
#[TestsCommand(ResumeAgentCommand::class)]
final class ResumeAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_ended_agent_gets_a_new_session_like_its_last(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $ended = AgentSessionResolver::latestFor($agent->id)->optional()->resolve()->getOrElse(null);
        $this->journal->asOwner(new StopAgentCommand($agent->id));

        $request = $this->resume(TurnRequest::forSession($ended ?? $this->fail('No session.'), 'Go on.', []));

        $resumed = AgentSessionResolver::liveFor($agent->id)->optional()->resolve()->getOrElse(null);
        $this->assertNotNull($resumed);
        $this->assertNotSame($ended->id, $resumed->id);
        $this->assertSame($resumed->id, $request->sessionId);
        $this->assertSame(
            [$ended->driver_key->key, $ended->account_id, $ended->model, $ended->effort],
            [$resumed->driver_key->key, $resumed->account_id, $resumed->model, $resumed->effort],
        );
    }

    public function test_a_running_session_is_kept(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $running = AgentSessionResolver::liveFor($agent->id)->optional()->resolve()->getOrElse(null);

        $this->resume(TurnRequest::forSession($running ?? $this->fail('No session.'), 'Go on.', []));

        $this->assertSame($running->id, AgentSessionResolver::liveFor($agent->id)->optional()->resolve()->getOrElse(null)?->id);
    }

    private function resume(TurnRequest $request): TurnRequest
    {
        return $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session resume', new ResumeAgentCommand($request))->get();
    }
}
