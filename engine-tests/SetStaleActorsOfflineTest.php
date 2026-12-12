<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Presence\Commands\UpdateActorPresence\UpdateActorPresenceCommand;
use App\Engine\Presence\Listeners\SetStaleActorsOffline;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;

#[EngineTest(SetStaleActorsOffline::class)]
final class SetStaleActorsOfflineTest extends EngineTestCase
{
    public function test_the_worker_loop_takes_an_actor_offline_after_the_configured_minutes_once_a_minute(): void
    {
        config(['journal.presence.offline_after_minutes' => 15]);
        $actorId = $this->actor()->getKey();
        $this->dispatch(new UpdateActorPresenceCommand($actorId));
        $this->travel(16)->minutes();

        Event::dispatch(new Looping('redis', 'default'));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => false]);
    }
}
