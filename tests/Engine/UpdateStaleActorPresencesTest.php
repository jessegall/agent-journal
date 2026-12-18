<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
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
        $this->assertRaised(ActorPresenceWentOffline::class, fn (ActorPresenceWentOffline $event): bool => $event->actorId === $staleActorId && ! $event->isOnline);
    }

    public function test_an_agent_on_the_users_machine_goes_offline_without_asking_for_a_container(): void
    {
        $launcher = $this->mock(ProgramLauncher::class)->shouldIgnoreMissing();
        $actorId = $this->newActor()->getKey();
        $tokenHash = DriverRun::hashOf('terminal-token');

        $launcher->shouldNotReceive('agentContainerStartedAt');

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, workingFolder: None::create()));
        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $this->travel(16)->minutes();

        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => false]);
    }
}
