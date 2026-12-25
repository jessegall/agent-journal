<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Listeners\DeleteRecordsOfRetiredActor;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Events\ActorRetired;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteRecordsOfRetiredActor::class)]
final class DeleteRecordsOfRetiredActorTest extends EngineTestCase
{
    /**
     * The tables of what the engine keeps for the work of an actor.
     */
    private const array TABLES = ['agent_sessions', 'actor_frames', 'actor_presences'];

    public function test_what_a_retired_actor_worked_with_goes_and_its_runs_stay(): void
    {
        Queue::fake();

        $retired = $this->actor();
        $other = $this->newActor();

        $this->work($retired);
        $this->work($other);

        event(new ActorRetired($retired->actorId()));

        foreach (self::TABLES as $table) {
            $this->assertDatabaseMissing($table, ['actor_id' => $retired->actorId()]);
            $this->assertDatabaseHas($table, ['actor_id' => $other->actorId()]);
        }

        $this->assertDatabaseHas('driver_runs', ['actor_id' => $retired->actorId()]);
    }

    /**
     * Has the actor work: it is online, with a session and frames of its own.
     */
    private function work(Actor $actor): void
    {
        $this->recordSession($actor, StreamJsonDriver::class, "session-{$actor->actorId()}");

        $this->dispatch(new RecordActorPresenceCommand($actor->actorId()));
        $this->dispatch(new PushRootStatesCommand($actor->actorId()));
    }
}
