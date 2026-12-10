<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\MarkProcessRunStopped\MarkProcessRunStoppedCommand;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A run stops with its reason.
 */
#[TestsCommand(MarkProcessRunStoppedCommand::class)]
final class MarkProcessRunStoppedTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_stops_with_its_reason(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');

        $this->journal->asSystem(new MarkProcessRunStoppedCommand($run->id, 'owner-stop'));

        $run->refresh();
        $this->assertSame([LifecycleStatus::Stopped, 'owner-stop'], [$run->lifecycle, $run->stop_reason]);
    }
}
