<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Presence\Events\ActorPresenceUpdated;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(UpdateStaleActorPresencesCommand::class)]
final class UpdateStaleActorPresencesTest extends EngineTestCase
{
    public function test_an_actor_without_a_sign_for_the_minutes_goes_offline_and_a_recent_one_stays(): void
    {
        $staleActorId = $this->newActor()->getKey();
        $recentActorId = $this->newActor()->getKey();

        $this->dispatch(new RecordActorPresenceCommand($staleActorId));
        $this->travel(10)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($recentActorId));
        $this->travel(6)->minutes();
        $this->recordEvents();

        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $staleActorId, 'is_online' => false]);
        $this->assertDatabaseHas('actor_presences', ['actor_id' => $recentActorId, 'is_online' => true]);
        $this->assertRaised(ActorPresenceUpdated::class, fn (ActorPresenceUpdated $updated): bool => $updated->actorId === $staleActorId && ! $updated->isOnline);
    }
}
