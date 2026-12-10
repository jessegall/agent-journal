<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\StartSegmentRun\StartSegmentRunCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A queued segment starts on its host with its process id.
 */
#[TestsCommand(StartSegmentRunCommand::class)]
final class StartSegmentRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_segment_starts_on_its_host(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'cat'));

        $this->journal->asSystem(new StartSegmentRunCommand($run->id, $segment->id, 'host-1', 42));

        $segment->refresh();
        $this->assertSame([LifecycleStatus::Running, 'host-1', 42], [$segment->lifecycle, $segment->host, $segment->pid]);
    }
}
