<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Events\ActorUpdated;
use Domain\Core\Actors\Models\Actor;

#[CommandTest(UpdateActorCommand::class)]
final class UpdateActorTest extends EngineTestCase
{
    public function test_an_actor_takes_the_name_it_goes_by(): void
    {
        $this->recordEvents();

        $created = $this->dispatch(new CreateActorCommand());

        $this->dispatch(new UpdateActorCommand($created->id, UpdateActorData::from(['name' => '  Ada '])));

        $actor = Actor::query()->findOrFail($created->id);

        $this->assertSame('Ada', $actor->name());
        $this->assertRaised(ActorUpdated::class, fn (ActorUpdated $event): bool => $event->actorId === $created->id);
    }
}
