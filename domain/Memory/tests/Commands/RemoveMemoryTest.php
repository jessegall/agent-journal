<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Records\Exceptions\RecordUnavailable;
use Domain\Memory\Commands\RemoveMemory\RemoveMemoryCommand;
use Domain\Memory\Models\Memory;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * An agent removes a memory of its own; another agent's memory is not there for it and stays.
 */
#[TestsCommand(RemoveMemoryCommand::class)]
final class RemoveMemoryTest extends TestCase
{
    use RefreshHookDatabase;

    private Memory $memory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()
            ->agent('Keeper', 'read-only-subagent')
            ->agent('Other', 'read-only-subagent')
            ->actAs('Keeper');

        $this->memory = $this->journal->fixtures(MemoryFixtureBuilder::class)
            ->createMemory('Note', 'Keeper', 'Forget me.', 4);
    }

    public function test_an_agent_removes_its_memory(): void
    {
        $removed = $this->journal->run(new RemoveMemoryCommand($this->memory->id))->get()->id;

        $this->assertSame($this->memory->id, $removed);
        $memory = Memory::query()->count();
        $this->assertSame(0, $memory);
    }

    public function test_another_agents_memory_is_not_there_for_it_and_stays(): void
    {
        $this->journal->actAs('Other');

        $this->assertThrows(
            fn () => $this->journal->run(new RemoveMemoryCommand($this->memory->id)),
            RecordUnavailable::class,
        );

        $this->journal->actAs('Keeper');
        $memory = Memory::query()->count();
        $this->assertSame(1, $memory);
    }
}
