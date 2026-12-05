<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Processes\Dtos\SegmentKey;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Docking\DockedRun;
use Domain\Chat\Support\RunTails;
use Domain\Chat\Tests\Fixtures\Docking\OpenGate;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * A docked process run says where it stands: starting until its first segment spawns, running after.
 */
#[TestsMachinery(DockedRun::class)]
final class DockedRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_run_shows_starting_until_its_first_segment_spawns_then_running(): void
    {
        $this->journal->owner()->agent('Builder')->actAs('Builder')->admittedProcessRun('Serve', 'sleep 60');

        $starting = $this->stateOf($this->journal->processRunCalled('Serve'));
        $this->journal->runningSegment('Serve', new SegmentKey(1, 1, 'sleep'));
        $running = $this->stateOf($this->journal->processRunCalled('Serve'));

        $this->assertSame(['Starting', 'Running'], [$starting?->text, $running?->text]);
    }

    private function stateOf(ProcessRun $run): StateLabel|null
    {
        $run = ProcessRun::query()->acrossActors()->withAllSegments()->whereKey($run->id)->sole();
        $printed = $this->app->make(RunTails::class)->of($run, ConsoleOutput::LINE_LIMIT);
        $context = new OpenGate()->contextFor($this->journal->actorCalled('Owner'));

        return new DockedRun($run, $printed)->composeDockCard($context)->header->state;
    }
}
