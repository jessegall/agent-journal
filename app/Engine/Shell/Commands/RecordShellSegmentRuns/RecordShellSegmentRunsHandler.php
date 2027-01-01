<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentRuns;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\ExitCodeReader;
use App\Engine\Shell\Jobs\EndStoppedLine;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Generator;

#[Handles(RecordShellSegmentRunsCommand::class)]
final readonly class RecordShellSegmentRunsHandler extends CommandHandler
{
    public function __construct(
        private ShellSegmentCache $segments,
        private ExitCodeReader $exitCodes,
        private CommandStartCounter $starts,
    ) {}

    /**
     * Records what the report says that was not known yet, as a later report repeats an earlier one: the start of each
     * segment that still runs, and every stop. The stops of one actor go out together, each with the job that ends the
     * lines that were asked to end.
     *
     * @param  RecordShellSegmentRunsData  $data
     * @return Generator<mixed, ShellSegmentStarted|LineSegmentsStopped|EndStoppedLine>
     */
    public function handle(RecordShellSegmentRunsData $data): Generator
    {
        $actorIds = $this->segments->actorsOf($data->segmentIds());
        $exitCodes = [];
        $isEnding = [];
        $started = [];

        foreach ($data->runs as $run) {
            foreach ($this->segments->segment($run->segment) as $known) {
                if (! $known->isStartedSince($run) && ! $known->isOfJournal) {
                    $actorId = $actorIds[$run->segment];

                    $started[] = new CountedStart($run->segment, $actorId, $run->startedAt, (string) $run->startedAt);
                }

                yield from $this->recordStart($run, $known);

                foreach ($run->stoppedAt->filterNot($known->isStoppedSince(...)) as $stoppedAt) {
                    // The segments of a line are of one tool call, so this asks once for a report.
                    $isEnding[$known->callId] ??= $this->exitCodes->isStopRequested($known->callId);

                    $exitCode = ExitCodeReader::codeIn($isEnding[$known->callId], $run->exitCode);

                    $this->segments->stop($run->segment, $stoppedAt, $exitCode);

                    $exitCodes[$actorIds[$run->segment]][$run->segment] = $exitCode;
                }
            }
        }

        $this->starts->count($started);

        $endingCallIds = array_keys(array_filter($isEnding));

        foreach ($exitCodes as $actorId => $stopped) {
            yield new LineSegmentsStopped($actorId, $stopped, $endingCallIds);
            yield new EndStoppedLine($endingCallIds);
        }
    }

    /**
     * Records a start that is newer than what is known of the segment.
     *
     * @param  ShellSegmentRunData  $run
     * @param  ShellSegmentTime  $known
     * @return Generator<mixed, ShellSegmentStarted>
     */
    private function recordStart(ShellSegmentRunData $run, ShellSegmentTime $known): Generator
    {
        if ($known->isStartedSince($run)) {
            return;
        }

        $this->segments->start($run->segment, $run->startedAt);

        if ($run->stoppedAt->isEmpty()) {
            yield new ShellSegmentStarted($run->segment);
        }
    }
}
