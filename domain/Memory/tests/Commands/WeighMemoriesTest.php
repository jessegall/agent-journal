<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Records\Exceptions\RecordUnavailable;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\Models\Memory;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * An agent weighs its memories again in one call: each takes its new weight, nought included, and the whole call is
 * refused when a memory is not its own, with nothing weighed then.
 */
#[TestsCommand(WeighMemoriesCommand::class)]
final class WeighMemoriesTest extends TestCase
{
    use RefreshHookDatabase;

    private Memory $first;

    private Memory $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()
            ->agent('Keeper', 'read-only-subagent')
            ->agent('Other', 'read-only-subagent')
            ->actAs('Keeper');

        $memories = $this->journal->fixtures(MemoryFixtureBuilder::class);
        $this->first = $memories->createMemory('First', 'Keeper', 'Port 8080 is the gateway.', 4);
        $this->second = $memories->createMemory('Second', 'Keeper', 'The deploy waits on the build.', 7);
    }

    public function test_each_memory_takes_its_new_weight_in_one_call_and_nought_is_allowed(): void
    {
        $weighed = $this->journal->run(new WeighMemoriesCommand([
            new MemoryWeight($this->first->id, 9),
            new MemoryWeight($this->second->id, MemoryWeightLimit::Forgotten->value),
        ]))->get();

        $this->assertSame(2, $weighed);
        $this->assertSame([9, 0], [$this->first->refresh()->weight, $this->second->refresh()->weight]);
    }

    public function test_another_agents_memory_refuses_the_whole_call_and_keeps_every_weight(): void
    {
        $this->journal->actAs('Other');

        $this->assertThrows(
            fn () => $this->journal->run(new WeighMemoriesCommand([new MemoryWeight($this->first->id, 1)])),
            RecordUnavailable::class,
        );

        $this->assertSame(4, $this->first->refresh()->weight);
    }
}
