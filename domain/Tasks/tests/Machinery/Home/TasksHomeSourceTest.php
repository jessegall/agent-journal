<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery\Home;

use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Support\TasksHomeSource;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Home lists each blocked task as an item that needs the owner, and counts the tasks finished this week.
 */
#[TestsMachinery(TasksHomeSource::class)]
final class TasksHomeSourceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_blocked_task_needs_the_owner_and_a_finished_one_counts_for_the_week(): void
    {
        $this->journal->owner();
        $this->tasks()->taskIn('Wire the dock', TaskStatus::Blocked)->finishedTask('Ship the page');
        $blocked = $this->tasks()->taskCalled('Wire the dock');
        $source = $this->app->make(TasksHomeSource::class);

        $needs = $source->needs();
        $address = route('tasks.task', ['task' => $blocked->number], false);

        $this->assertSame([[$address, Tone::Warn]], array_map($this->addressAndTone(...), $needs));
        $this->assertSame('1', $source->figures()[0]->value);
    }

    public function test_with_no_blocked_task_nothing_needs_the_owner(): void
    {
        $this->journal->owner();
        $this->tasks()->taskIn('Wire the dock', TaskStatus::Open);

        $this->assertSame([], $this->app->make(TasksHomeSource::class)->needs());
    }

    /**
     * @return array{string, Tone}
     */
    private function addressAndTone(HomeNeedData $need): array
    {
        return [$need->href, $need->tone];
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
