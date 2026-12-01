<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RunSession\RunSessionCommand;
use App\Agents\Exceptions\ProfileRefused;
use App\Bus\Enums\CommandEntry;
use App\Models\Agents\AgentSession;
use App\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use App\Values\ProfileKey;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker runs a turn of the agent's live session; a session started from a profile revision that was
 * retired takes no new turn, and an agent with no live session runs nothing.
 */
#[TestsCommand(RunSessionCommand::class)]
final class RunSessionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_of_a_retired_revision_takes_no_turn(): void
    {
        $agent = $this->journal->owner()->installProfiles()->createAgent('Main');
        $this->journal->asOwner(new RevokeProfilesCommand([ProfileKey::from('agent')]));
        $this->expectException(ProfileRefused::class);

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new RunSessionCommand($agent->id, 'Go on.'));
    }

    public function test_an_agent_with_no_live_session_runs_nothing(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new RunSessionCommand($agent->id, 'Go on.'));

        $this->assertNull(AgentSession::findLiveOf($agent->id));
    }
}
