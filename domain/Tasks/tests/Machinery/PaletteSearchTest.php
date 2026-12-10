<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery;

use App\Http\Palette\Data\PaletteHitData;
use App\Http\Palette\Data\SearchInput;
use App\Http\Palette\PaletteSearch;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The palette's search finds a task by the words of its title; words too short to search find nothing and say so.
 */
#[TestsMachinery(PaletteSearch::class)]
final class PaletteSearchTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TASK_TITLE = 'Rotate the signing keys';

    public function test_a_task_is_found_by_the_words_of_its_title(): void
    {
        $this->journal->owner();
        $this->tasks()->createTask(self::TASK_TITLE);
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $found = $this->app->make(PaletteSearch::class)(SearchInput::validateAndCreate(['query' => 'signing keys']));

        $titles = array_map(fn (PaletteHitData $hit) => $hit->title, $found->hits);
        $this->assertContains(self::TASK_TITLE, $titles);
    }

    public function test_words_too_short_to_search_find_nothing(): void
    {
        $this->journal->owner();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $found = $this->app->make(PaletteSearch::class)(SearchInput::validateAndCreate(['query' => 'a']));

        $this->assertSame([], $found->hits);
        $this->assertNotNull($found->reason);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
