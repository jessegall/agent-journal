<?php

declare(strict_types=1);

namespace Tests\Commands\Drivers;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Models\AgentSession;
use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Drivers\KeptClaudeDriver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ReserveContainerStartCommand::class)]
final class ReserveContainerStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_start_digest(): void
    {
        $agent = $this->journal->owner()->createAgent('Writer');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('The agent runs no session.');
        $request = TurnRequest::forSession($session, 'Review the draft.', []);

        $this->journal->runAsJournal('turn start', new StartTurnCommand($request));
        $command = new ReserveContainerStartCommand($request->sessionId, $request->id);
        $this->journal->runAsJournal('container start reservation', $command);

        $turn = $session->turns()->find($request->id) ?? $this->fail('No turn was reserved.');
        $digest = $turn->container_start_digest;
        $this->assertIsString($digest);
        $this->assertSame(64, strlen($digest));

        $this->journal->runAsJournal('container start reservation', $command);

        $this->assertSame($digest, $turn->refresh()->container_start_digest);
    }

    public function test_a_turn_s_token_replaces_the_session_s(): void
    {
        Queue::fake();
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');

        $turn = $this->reserved($session, 'Review the draft.');

        $token = $this->app->make(TurnTokenFactory::class)->make($turn->asResource());
        $this->assertSame(SessionToken::digestOf($token), $session->refresh()->sessionToken?->token_hash);
    }

    public function test_a_driver_that_keeps_its_provider_across_turns_keeps_the_session_s_token(): void
    {
        Queue::fake();
        config(['journal.drivers' => array_map($this->keptClaude(...), config('journal.drivers'))]);
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $before = $session->sessionToken?->token_hash;

        $turn = $this->reserved($session, 'Review the draft.');

        $this->assertSame($before, $session->refresh()->sessionToken?->token_hash);
        $this->assertNotNull($turn->container_start_digest);
    }

    /**
     * The driver class the journal runs, with Claude Code replaced by one that takes kept turns.
     */
    private function keptClaude(string $driver): string
    {
        return $driver === ClaudeDriver::class ? KeptClaudeDriver::class : $driver;
    }

    /**
     * A turn of the session whose container start is reserved.
     */
    private function reserved(AgentSession $session, string $prompt): SessionTurn
    {
        $request = TurnRequest::forSession($session, $prompt, []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $reservation = new ReserveContainerStartCommand($session->id, $request->id);
        $this->journal->runAsJournal('container start reservation', $reservation);

        return $session->turns()->findOrFail($request->id);
    }
}
