<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Drivers;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Models\SessionTurn;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ReserveContainerStartCommand::class)]
final class ReserveContainerStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_start_digest(): void
    {
        $agent = $this->journal->owner()->createAgent('Writer');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('The agent runs no session.');
        $request = TurnRequest::forSession($session, 'Review the draft.', []);

        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $command = new ReserveContainerStartCommand($request->sessionId, $request->id);
        $this->journal->asSystem($command, 'container start reservation');

        $turn = $session->turns()->find($request->id) ?? $this->fail('No turn was reserved.');
        $digest = $turn->container_start_digest;
        $this->assertIsString($digest);
        $this->assertSame(64, strlen($digest));

        $this->journal->asSystem($command, 'container start reservation');

        $this->assertSame($digest, $turn->refresh()->container_start_digest);
    }

    public function test_a_reserved_turn_keeps_the_session_s_token(): void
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
        $this->journal->asSystem($reservation, 'container start reservation');

        return $session->turns()->findOrFail($request->id);
    }
}
