<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Enums\TurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A turn request is bound to the agent's running session and admitted in one step: the first reserves the turn, the
 * next waits behind it.
 */
#[TestsCommand(PrepareAgentTurnCommand::class)]
final class PrepareAgentTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_first_request_reserves_the_turn_and_the_next_waits(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentSessionResolver::liveFor($agent->id)->optional()->resolve()->getOrElse(null) ?? $this->fail('The agent runs no session.');

        $first = $this->prepare(TurnRequest::forSession($session, 'Go on.', []));
        $second = $this->prepare(TurnRequest::forSession($session, 'And then.', []));

        $this->assertSame([TurnAdmission::Admitted, TurnAdmission::Busy], [$first, $second]);
        $this->assertSame(TurnStatus::Starting, $session->refresh()->turn_status);
    }

    private function prepare(TurnRequest $request): TurnAdmission
    {
        return $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'turn preparation',
            new PrepareAgentTurnCommand($request),
        )->get();
    }
}
