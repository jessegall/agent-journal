<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Events\ActorCreated;

#[CommandTest(CreateActorCommand::class)]
final class CreateActorTest extends EngineTestCase
{
    public function test_an_actor_is_made_with_a_fresh_id(): void
    {
        $this->recordEvents();

        $actor = $this->dispatch(new CreateActorCommand());

        $this->assertDatabaseHas('actors', ['id' => $actor->id]);
        $this->assertRaised(ActorCreated::class, fn (ActorCreated $event) => $event->actorId === $actor->id);
    }
}
