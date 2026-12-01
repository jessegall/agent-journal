<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Enums\CommandEntry;
use App\Models\Agents\AgentSession;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker starts a new session for an agent whose session was ended, like its last one, before its turn; an
 * agent with a session running, or one that never ran, is left as it is.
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

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session resume', new ResumeAgentCommand($agent->id));

        $resumed = AgentSession::findLiveOf($agent->id);
        $this->assertNotNull($resumed);
        $this->assertNotSame($ended?->id, $resumed->id);
        $this->assertSame(
            [$ended?->driver_key, $ended?->account_id, $ended?->model, $ended?->effort],
            [$resumed->driver_key, $resumed->account_id, $resumed->model, $resumed->effort],
        );
    }

    public function test_a_running_session_is_kept(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $running = AgentSession::findLiveOf($agent->id);

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session resume', new ResumeAgentCommand($agent->id));

        $this->assertSame($running?->id, AgentSession::findLiveOf($agent->id)?->id);
    }

    public function test_an_agent_that_never_ran_starts_nothing(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session resume', new ResumeAgentCommand($agent->id));

        $this->assertNull(AgentSession::findLatestOf($agent->id));
    }
}
