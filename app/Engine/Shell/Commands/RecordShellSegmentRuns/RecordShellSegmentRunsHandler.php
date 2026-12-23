<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentRuns;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\ExitCodeReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Generator;

#[Handles(RecordShellSegmentRunsCommand::class)]
final readonly class RecordShellSegmentRunsHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments, private ExitCodeReader $exitCodes) {}

    /**
     * Records what the report says that was not known yet, as a later report repeats an earlier one: the start of each
     * segment that still runs, and every stop.
     *
     * @param  RecordShellSegmentRunsCommand  $command
     * @param  RecordShellSegmentRunsData  $data
     * @return Generator<mixed, ShellSegmentStarted|ShellSegmentStopped>
     */
    public function handle(RecordShellSegmentRunsCommand $command, RecordShellSegmentRunsData $data): Generator
    {
        foreach ($data->runs as $run) {
            foreach ($this->segments->segment($run->segment) as $known) {
                yield from $this->recordRun($run, $known);
            }
        }
    }

    /**
     * Records the start and the stop of one run that are newer than what is known of its segment.
     *
     * @param  ShellSegmentRunData  $run
     * @param  ShellSegmentTime  $known
     * @return Generator<mixed, ShellSegmentStarted|ShellSegmentStopped>
     */
    private function recordRun(ShellSegmentRunData $run, ShellSegmentTime $known): Generator
    {
        if (! $known->isStartedSince($run)) {
            $this->segments->start($run->segment, $run->startedAt);

            if ($run->stoppedAt->isEmpty()) {
                yield new ShellSegmentStarted($run->segment);
            }
        }

        foreach ($run->stoppedAt->filterNot($known->isStoppedSince(...)) as $stoppedAt) {
            $exitCode = $this->exitCodes->codeOf($run->segment, $run->exitCode);

            $this->segments->stop($run->segment, $stoppedAt, $exitCode);

            $actorId = $this->segments->actorOf($run->segment);

            yield new ShellSegmentStopped($run->segment, $exitCode, $actorId);
        }
    }
}
