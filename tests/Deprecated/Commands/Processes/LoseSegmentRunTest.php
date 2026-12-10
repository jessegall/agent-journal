<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\LoseSegmentRun\LoseSegmentRunCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A segment nothing more will come from is lost.
 */
#[TestsCommand(LoseSegmentRunCommand::class)]
final class LoseSegmentRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_segment_is_lost(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'cat'));

        $this->journal->asSystem(new LoseSegmentRunCommand($run->id, $segment->id));

        $this->assertSame(LifecycleStatus::Lost, $segment->refresh()->lifecycle);
    }
}
