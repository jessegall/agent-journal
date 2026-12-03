<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Drivers\Exceptions\TerminalStartRefused;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\RunSession\RunSessionCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker runs an admitted turn; a session started from a profile revision that was retired takes no new
 * turn, and a turn past its reservation starts nothing.
 */
#[TestsCommand(RunSessionCommand::class)]
final class RunSessionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_of_a_retired_revision_is_stopped_and_takes_no_turn(): void
    {
        $agent = $this->journal->owner()->installProfiles()->createAgent('Main');
        $request = $this->admitted($agent->id);
        $this->journal->asOwner(new RevokeProfilesCommand([ProfileKey::fromString('agent')]));

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new RunSessionCommand($request->id));

        $this->assertNull(AgentSession::findLiveOf($agent->id));
        $this->assertNotSame(SessionTurnStatus::Running, SessionTurn::findOfRequest($request->id)?->status);
    }

    public function test_a_turn_past_its_reservation_starts_nothing(): void
    {
        $request = $this->admitted($this->journal->owner()->createAgent('Main')->id);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($request->id));

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new RunSessionCommand($request->id));

        $this->assertSame(SessionTurnStatus::Failed, SessionTurn::findOfRequest($request->id)?->status);
    }

    public function test_the_journal_runs_no_turn_of_a_terminal_chat(): void
    {
        $session = $this->journal->owner()->installProfiles()->idleAgent('Chat')
            ->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $request = $this->admitted($session->agent_id);
        $this->expectException(TerminalStartRefused::class);

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new RunSessionCommand($request->id));
    }

    private function admitted(string $agentId): TurnRequest
    {
        $session = AgentSession::findLiveOf($agentId) ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));

        return $request;
    }
}
