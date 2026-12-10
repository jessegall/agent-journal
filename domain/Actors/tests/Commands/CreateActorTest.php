<?php

declare(strict_types=1);

namespace Domain\Actors\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Actors\Events\ActorCreated;

#[Tests(CreateActorCommand::class)]
final class CreateActorTest extends EngineTestCase
{
    public function test_an_actor_is_made_with_a_key_of_its_own(): void
    {
        $this->recordEvents();

        $actor = $this->dispatch(new CreateActorCommand($this->actor()->getKey()));

        $this->assertDatabaseHas('actors', ['id' => $actor->key]);
        $this->assertRaised(ActorCreated::class, fn (ActorCreated $event) => $event->actorKey === $actor->key);
    }
}
