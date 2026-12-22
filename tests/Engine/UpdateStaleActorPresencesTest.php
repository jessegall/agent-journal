<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateStaleActorPresencesCommand::class)]
final class UpdateStaleActorPresencesTest extends EngineTestCase
{
    public function test_an_actor_without_a_sign_for_the_minutes_goes_offline_and_a_recent_one_stays(): void
    {
        $staleActorId = $this->newActor()->actorId();
        $recentActorId = $this->newActor()->actorId();

        $this->dispatch(new RecordActorPresenceCommand($staleActorId));
        $this->travel(10)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($recentActorId));
        $this->travel(6)->minutes();
        $this->recordEvents();

        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $staleActorId,
            'is_online' => false,
        ]);

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $recentActorId,
            'is_online' => true,
        ]);

        $this->assertRaised(
            ActorPresenceWentOffline::class,
            fn (ActorPresenceWentOffline $event): bool => $event->actorId === $staleActorId && ! $event->isOnline,
        );
    }

    public function test_a_sign_that_came_after_the_look_keeps_its_actor_online(): void
    {
        $actorId = $this->newActor()->actorId();

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->travel(16)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $this->dispatch(new UpdateStaleActorPresencesCommand(15, []));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => true]);
    }

    public function test_an_agent_found_at_work_beforehand_stays_online(): void
    {
        $actorId = $this->newActor()->actorId();

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->travel(16)->minutes();

        $this->dispatch(new UpdateStaleActorPresencesCommand(15, [$actorId]));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => true]);
    }

    public function test_an_agent_on_the_users_machine_goes_offline_without_asking_for_a_container(): void
    {
        $actorId = $this->newActor()->actorId();
        $tokenHash = DriverRun::hashOf('terminal-token');

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, workingFolder: None::create()));
        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $this->travel(16)->minutes();

        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $actorId,
            'is_online' => false,
        ]);
    }
}
