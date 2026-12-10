<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use Domain\Memory\Commands\ReviseMemory\ReviseMemoryCommand;
use Domain\Memory\Models\Memory;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Revising a memory stores its new text and weight as the next revision, and a value left out stays as it was.
 */
#[TestsCommand(ReviseMemoryCommand::class)]
final class ReviseMemoryTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FIRST_TEXT = 'First words.';

    private const string BETTER_TEXT = 'Better words.';

    private Memory $memory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Keeper', 'read-only-subagent')->actAs('Keeper');
        $this->memory = $this->journal->fixtures(MemoryFixtureBuilder::class)
            ->createMemory('Note', 'Keeper', self::FIRST_TEXT, 4);
    }

    public function test_the_text_and_weight_are_the_next_revision(): void
    {
        $this->journal->run(new ReviseMemoryCommand($this->memory->id, self::BETTER_TEXT, 9));

        $this->assertSame(
            [self::BETTER_TEXT, 9, 2],
            [$this->memory->refresh()->text, $this->memory->weight, $this->memory->revision],
        );
    }

    public function test_a_weight_alone_keeps_the_text(): void
    {
        $this->journal->run(new ReviseMemoryCommand($this->memory->id, null, 7));

        $this->assertSame([self::FIRST_TEXT, 7], [$this->memory->refresh()->text, $this->memory->weight]);
    }
}
