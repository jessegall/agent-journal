<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Resources\TurnRequest;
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
        $ended = AgentSession::findLatestOf($agent->id);
        $this->journal->asOwner(new StopAgentCommand($agent->id));

        $request = $this->resume(TurnRequest::forSession($ended ?? $this->fail('No session.'), 'Go on.', []));

        $resumed = AgentSession::findLiveOf($agent->id);
        $this->assertNotNull($resumed);
        $this->assertNotSame($ended?->id, $resumed->id);
        $this->assertSame($resumed->id, $request->sessionId);
        $this->assertSame(
            [$ended?->driver_key, $ended?->account_id, $ended?->model, $ended?->effort],
            [$resumed->driver_key, $resumed->account_id, $resumed->model, $resumed->effort],
        );
    }

    public function test_a_running_session_is_kept(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $running = AgentSession::findLiveOf($agent->id);

        $this->resume(TurnRequest::forSession($running ?? $this->fail('No session.'), 'Go on.', []));

        $this->assertSame($running?->id, AgentSession::findLiveOf($agent->id)?->id);
    }

    private function resume(TurnRequest $request): TurnRequest
    {
        return $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session resume', new ResumeAgentCommand($request));
    }
}
