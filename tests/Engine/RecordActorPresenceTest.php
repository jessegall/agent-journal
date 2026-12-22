<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Events\ActorPresenceUpdated;
use App\Engine\Presence\Models\ActorPresence;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordActorPresenceCommand::class)]
final class RecordActorPresenceTest extends EngineTestCase
{
    public function test_an_actors_first_sign_brings_it_online(): void
    {
        $actorId = $this->actor()->actorId();

        $this->recordEvents();

        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $actorId,
            'is_online' => true,
        ]);

        $this->assertRaised(
            ActorPresenceUpdated::class,
            fn (ActorPresenceUpdated $updated): bool => $updated->actorId === $actorId && $updated->isOnline,
        );
    }

    public function test_a_later_sign_moves_the_time_on_without_raising_the_actor_online_again(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->travel(5)->minutes();
        $this->recordEvents();

        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $presence = ActorPresence::query()->forActor($actorId)->firstOrFail();

        $this->assertSame(now()->getTimestamp(), $presence->last_sign_at->getTimestamp());
        $this->assertNotRaised(ActorPresenceUpdated::class);
    }
}
