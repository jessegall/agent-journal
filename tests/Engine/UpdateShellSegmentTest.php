<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(UpdateShellSegmentCommand::class)]
final class UpdateShellSegmentTest extends EngineTestCase
{
    public function test_a_segment_records_its_start_then_its_stop_and_exit_code(): void
    {
        $this->dispatch(new CreateShellSegmentsCommand($this->actor()->getKey(), 'toolu_1', 'npm test', 'npm test', [new WrappedSegmentData('seg_a', 'make')]));
        $this->recordEvents();

        $this->dispatch(new UpdateShellSegmentCommand('seg_a', new UpdateShellSegmentData(ShellSegmentSignal::Started, 100.25)));
        $this->dispatch(new UpdateShellSegmentCommand('seg_a', new UpdateShellSegmentData(ShellSegmentSignal::Stopped, 102.5, 1)));

        $segment = $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_1')[0];
        $this->assertSame([100.25, 102.5, 1], [$segment->startedAt->get(), $segment->stoppedAt->get(), $segment->exitCode->get()]);
        $this->assertSame('make', $segment->text);
        $this->assertRaised(ShellSegmentStarted::class);
        $this->assertRaised(ShellSegmentStopped::class);
    }
}
