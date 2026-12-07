<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Fixtures;

use Domain\Memory\Commands\EditMemory\EditMemoryCommand;
use Domain\Memory\Commands\RemoveMemory\RemoveMemoryCommand;
use Domain\Memory\Exceptions\MemoryRevisionChanged;
use Domain\Memory\Tests\TestCase;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\RefreshHookDatabase;

/**
 * A memory arranged through the journal keeps its text, weight and revision together: a stale edit conflicts and the
 * newer text survives.
 */
final class MemoryFixturesTest extends TestCase
{
    private const string FIRST_TEXT = 'First words.';

    private const string NEWER_TEXT = 'Newer words.';

    use RefreshHookDatabase;

    public function test_a_stale_edit_conflicts_and_the_newer_text_and_its_revision_survive(): void
    {
        $memories = $this->journal->owner()->agent('Keeper', 'read-only-subagent')->fixtures(MemoryFixtureBuilder::class)
            ->memory('Plan', 'Keeper', self::FIRST_TEXT, 4)
            ->assertRevision('Plan', revision: 1, weight: 4, text: self::FIRST_TEXT);

        $id = $memories->memoryCalled('Plan')->id;

        $this->journal->runAs('Keeper', new EditMemoryCommand($id, 1, self::NEWER_TEXT, 9));

        $this->journal->assertRefused(
            MemoryRevisionChanged::class,
            fn () => $this->journal->runAs('Keeper', new EditMemoryCommand($id, 1, 'Stale words.', null))->get()->id,
        );

        $memories->assertRevision('Plan', revision: 2, weight: 9, text: self::NEWER_TEXT);
    }

    public function test_a_created_memory_is_given_back_and_still_found_by_its_name(): void
    {
        $memories = $this->journal->owner()->agent('Keeper', 'read-only-subagent')->fixtures(MemoryFixtureBuilder::class);

        $this->assertTrue(
            $memories->createMemory('Plan', 'Keeper', self::FIRST_TEXT)->is($memories->memoryCalled('Plan')),
        );
    }

    public function test_a_removed_memory_is_forgotten_and_a_kept_one_is_not(): void
    {
        $memories = $this->journal->owner()->agent('Keeper', 'read-only-subagent')->fixtures(MemoryFixtureBuilder::class)
            ->memory('Plan', 'Keeper', self::FIRST_TEXT)
            ->memory('Notes', 'Keeper', 'Other words.');

        $this->journal->runAs('Keeper', new RemoveMemoryCommand($memories->memoryCalled('Plan')->id));

        $memories->assertForgotten('Plan');
        $this->assertThrows(fn () => $memories->assertForgotten('Notes'), AssertionFailedError::class);
    }
}
