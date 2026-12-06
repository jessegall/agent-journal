<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker fails a reserved turn whose container could not start, freeing the session for its next turn; a
 * request that was never reserved fails nothing.
 */
#[TestsCommand(FailTurnCommand::class)]
final class FailTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_fails_and_frees_the_session(): void
    {
        $session = AgentSessionResolver::liveOf($this->journal->owner()->createAgent('Main')->id)->optional()->resolve()->getOrElse(null) ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($request->id));

        $this->assertSame(SessionTurnStatus::Failed, SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null)?->status);
        $this->assertSame(TurnStatus::Failed, $session->refresh()->turn_status);
        $this->assertNull(SessionTurnResolver::liveOf($session->id)->optional()->resolve()->getOrElse(null));
    }

    public function test_a_request_never_reserved_fails_nothing(): void
    {
        $this->journal->owner()->createAgent('Main');

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand('01jnoturn000000000000000000'));

        $this->assertSame(TurnStatus::Idle, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }
}
