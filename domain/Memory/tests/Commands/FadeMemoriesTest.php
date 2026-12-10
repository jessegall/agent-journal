<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A compaction fades the calling agent's memories: each is one lighter, one at the lightest weight or weighed nought
 * is removed, and another agent's memories stay as they are.
 */
#[TestsCommand(FadeMemoriesCommand::class)]
final class FadeMemoriesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_memory_is_one_lighter_and_the_lightest_and_the_forgotten_are_removed(): void
    {
        $this->journal->owner()->agent('Keeper', 'read-only-subagent')->agent('Other', 'read-only-subagent')->actAs('Keeper');
        $memories = $this->journal->fixtures(MemoryFixtureBuilder::class);
        $heavy = $memories->createMemory('Heavy', 'Keeper', 'The release is on Friday.', 6);
        $light = $memories->createMemory('Light', 'Keeper', 'A tab is open on the docs.', MemoryWeightLimit::Lightest->value);
        $forgotten = $memories->createMemory('Forgotten', 'Keeper', 'An old port number.', 3);
        $others = $memories->createMemory('Others', 'Other', 'Not the keeper\'s memory.', 5);
        $this->journal->run(new WeighMemoriesCommand([new MemoryWeight($forgotten->id, MemoryWeightLimit::Forgotten->value)]));

        $this->journal->run(new FadeMemoriesCommand());

        $this->assertSame(5, $heavy->refresh()->weight);
        $this->assertDatabaseMissing('memories', ['id' => $light->id]);
        $this->assertDatabaseMissing('memories', ['id' => $forgotten->id]);
        $this->assertDatabaseHas('memories', ['id' => $others->id, 'weight' => 5]);
    }
}
