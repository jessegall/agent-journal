<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Exceptions\MemoryRefused;
use Domain\Memory\MemoryStore;
use Domain\Memory\Resources\MemoryResource;

#[Tests(WeighMemoriesCommand::class)]
final class WeighMemoriesTest extends EngineTestCase
{
    public function test_every_memory_gets_its_weight_and_one_event_names_them_all(): void
    {
        $actor = $this->actor();
        $first = $this->memory($actor, 5);
        $second = $this->memory($actor, 5);
        $this->recordEvents();

        $this->dispatch(new WeighMemoriesCommand($actor->getKey(), [
            $first->id,
            $second->id,
        ], WeighMemoriesData::from(['weights' => [$first->id => 9, $second->id => 0]])));

        $this->assertDatabaseHas('memories', ['id' => $first->id, 'weight' => 9]);
        $this->assertDatabaseHas('memories', ['id' => $second->id, 'weight' => 0]);

        $this->assertRaised(MemoriesWeighed::class, fn (MemoriesWeighed $event) => $event->memoryIds === [
            $first->id,
            $second->id,
        ]);
    }

    public function test_a_weight_above_nine_is_refused(): void
    {
        $actor = $this->actor();
        $memory = $this->memory($actor, 5);
        $command = new WeighMemoriesCommand($actor->getKey(), [$memory->id], WeighMemoriesData::from(['weights' => [$memory->id => 10]]));

        $this->assertThrows(fn () => $this->dispatch($command), MemoryRefused::class);
        $this->assertDatabaseHas('memories', ['id' => $memory->id, 'weight' => 5]);
    }

    public function test_a_memory_of_another_actor_is_refused(): void
    {
        $owner = $this->actor();
        $memory = $this->memory($owner, 5);
        $command = new WeighMemoriesCommand($this->newActor()->getKey(), [$memory->id], WeighMemoriesData::from(['weights' => [$memory->id => 1]]));

        $this->assertThrows(fn () => $this->dispatch($command), MemoryRefused::class);
    }

    private function memory(Actor $actor, int $weight): MemoryResource
    {
        return $this->domain(MemoryStore::class)->create($actor, CreateMemoryData::from([
            'text' => 'Run only the domain tests.',
            'weight' => $weight,
        ]));
    }
}
