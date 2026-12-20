<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Validation\ValidationException;

#[CommandTest(WeighMemoriesCommand::class)]
final class WeighMemoriesTest extends EngineTestCase
{
    public function test_every_memory_gets_its_weight_and_one_event_names_them_all(): void
    {
        $actor = $this->actor();
        $first = $this->memory($actor, 5);
        $second = $this->memory($actor, 5);

        $this->recordEvents();

        $weighMemoriesData = WeighMemoriesData::new([
            $first->number => 9,
            $second->number => 0,
        ]);

        $this->dispatch(new WeighMemoriesCommand([$first->id, $second->id], $weighMemoriesData));

        $this->assertDatabaseHas('memories', [
            'id' => $first->id,
            'weight' => 9,
        ]);

        $this->assertDatabaseHas('memories', [
            'id' => $second->id,
            'weight' => 0,
        ]);

        $this->assertRaised(MemoriesWeighed::class, fn (MemoriesWeighed $event) => $event->memoryIds === [
            $first->id,
            $second->id,
        ]);
    }

    public function test_a_weight_above_nine_is_refused(): void
    {
        $actor = $this->actor();
        $memory = $this->memory($actor, 5);

        $this->assertThrows(fn () => $this->dispatch(new WeighMemoriesCommand(
            [$memory->id],
            WeighMemoriesData::new([$memory->number => 10]),
        )), ValidationException::class);

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'weight' => 5,
        ]);
    }

    public function test_a_memory_of_another_actor_is_weighed_too(): void
    {
        $owner = $this->actor();
        $memory = $this->memory($owner, 5);

        $command = new WeighMemoriesCommand(
            [$memory->id],
            WeighMemoriesData::new([$memory->number => 1]),
        );

        $this->actor();

        $this->dispatch($command);

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'weight' => 1,
        ]);
    }

    private function memory(Actor $actor, int $weight): MemoryResource
    {
        return $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: $weight)),
            ),
        );
    }
}
