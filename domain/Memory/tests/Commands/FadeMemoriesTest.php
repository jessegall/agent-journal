<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Events\MemoriesFaded;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\Tests\Support\FillsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FadeMemoriesCommand::class)]
final class FadeMemoriesTest extends EngineTestCase
{
    use FillsMemories;

    public function test_each_memory_loses_a_weight_and_one_at_zero_fades(): void
    {
        $actor = $this->actor();
        $heavy = $this->memory($actor, 7);
        $last = $this->memory($actor, 0);

        $this->recordEvents();

        $this->dispatch(new FadeMemoriesCommand($actor->actorId()));

        $this->assertDatabaseHas('memories', [
            'id' => $heavy->id,
            'weight' => 6,
            'status' => MemoryStatus::Active->value,
        ]);

        $this->assertDatabaseHas('memories', [
            'id' => $last->id,
            'weight' => 0,
            'status' => MemoryStatus::Faded->value,
        ]);

        $this->assertRaised(MemoriesFaded::class, fn (MemoriesFaded $event) => $event->fadedIds === [$last->id]);
    }

    public function test_a_permanent_memory_keeps_its_weight_and_never_fades(): void
    {
        $actor = $this->actor();
        $memory = $this->memory($actor, 0);

        $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(status: MemoryStatus::Permanent)),
            ),
        );

        $this->dispatch(new FadeMemoriesCommand($actor->actorId()));

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'weight' => 0,
            'status' => MemoryStatus::Permanent->value,
        ]);
    }

    public function test_a_memory_of_another_actor_is_left_alone(): void
    {
        $different = $this->memory($this->actor(), 4);
        $actor = $this->actor();

        $this->dispatch(new FadeMemoriesCommand($actor->actorId()));

        $this->assertDatabaseHas('memories', [
            'id' => $different->id,
            'weight' => 4,
        ]);
    }

    public function test_an_actor_with_more_memories_than_one_query_gives_has_each_of_them_faded_once(): void
    {
        $actor = $this->actor();

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->fillWithMemories($actor, QueryLimit::RECORD_LIMIT + 1);

        $weightBefore = (int) Memory::query()->sum('weight');

        $this->dispatch(new FadeMemoriesCommand($actor->actorId()));

        $this->assertSame($weightBefore - QueryLimit::RECORD_LIMIT - 1, (int) Memory::query()->sum('weight'));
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
