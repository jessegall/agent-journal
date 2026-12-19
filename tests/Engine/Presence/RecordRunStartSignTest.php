<?php

declare(strict_types=1);

namespace Tests\Engine\Presence;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Presence\Listeners\RecordRunStartSign;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;

#[ListenerTest(RecordRunStartSign::class)]
final class RecordRunStartSignTest extends EngineTestCase
{
    public function test_a_started_run_in_the_agents_container_brings_its_actor_online(): void
    {
        $actorId = $this->actor()->actorId();

        $this->startRun($actorId, StreamJsonDriver::class, 'first');

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $actorId,
            'is_online' => true,
        ]);
    }

    public function test_a_run_on_the_users_machine_waits_for_its_own_sign(): void
    {
        $actorId = $this->actor()->actorId();

        $this->startRun($actorId, TerminalDriver::class, 'first');

        $this->assertDatabaseMissing('actor_presences', ['actor_id' => $actorId]);
    }

    public function test_a_later_run_moves_the_last_sign_on(): void
    {
        $actorId = $this->actor()->actorId();

        $this->startRun($actorId, StreamJsonDriver::class, 'first');
        $this->travel(5)->minutes();
        $this->startRun($actorId, StreamJsonDriver::class, 'second');

        $presence = ActorPresence::query()->forActor($actorId)->firstOrFail();

        $this->assertSame(now()->getTimestamp(), $presence->last_sign_at->getTimestamp());
    }

    /**
     * Starts a run of the actor on the driver, with its own token.
     *
     * @param  string  $actorId
     * @param  class-string<Driver>  $driver
     * @param  string  $token
     * @return void
     */
    private function startRun(string $actorId, string $driver, string $token): void
    {
        $tokenHash = DriverRun::hashOf($token);

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, $driver, workingFolder: None::create()));
    }
}
