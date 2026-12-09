<?php

declare(strict_types=1);

namespace Tests\Commands\Drivers;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Models\AgentSession;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\Scenario\ScenarioDriver;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use Illuminate\Support\Facades\Queue;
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

    public function test_a_turn_of_a_driver_that_starts_a_container_per_turn_replaces_the_session_s_token(): void
    {
        Queue::fake();
        config(['journal.drivers' => [...config('journal.drivers'), ScenarioDriver::class]]);
        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer', ScenarioDriver::KEY);
        $session = $this->journal->sessionOf('Writer');

        $turn = $this->reserved($session, 'Review the draft.');

        $token = $this->app->make(TurnTokenFactory::class)->make($turn->asResource());
        $this->assertSame(SessionToken::digestOf($token), $session->refresh()->sessionToken?->token_hash);
    }

    public function test_a_driver_that_keeps_its_provider_across_turns_keeps_the_session_s_token(): void
    {
        Queue::fake();
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $before = $session->sessionToken?->token_hash;

        $turn = $this->reserved($session, 'Review the draft.');

        $this->assertSame($before, $session->refresh()->sessionToken?->token_hash);
        $this->assertNotNull($turn->container_start_digest);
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
