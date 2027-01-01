<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentSignal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\ExitCodeReader;
use App\Engine\Shell\Jobs\FinishBackgroundProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Generator;

#[Handles(RecordShellSegmentSignalCommand::class)]
final readonly class RecordShellSegmentSignalHandler extends CommandHandler
{
    public function __construct(
        private ShellSegmentCache $segments,
        private ExitCodeReader $exitCodes,
        private CommandStartCounter $starts,
    ) {}

    /**
     * Records the segment's start, or its stop and exit code, and raises the matching event. A stop also yields the job
     * that finishes the segment when it is a background process.
     *
     * @param  RecordShellSegmentSignalCommand  $command
     * @param  RecordShellSegmentSignalData  $data
     * @return Generator<mixed, ShellSegmentStarted|ShellSegmentStopped|FinishBackgroundProcess>
     */
    public function handle(RecordShellSegmentSignalCommand $command, RecordShellSegmentSignalData $data): Generator
    {
        if ($data->signal->is(ShellSegmentSignal::Started)) {
            $this->countStart($command->segmentId, $data->at);

            $this->segments->start($command->segmentId, $data->at);

            $process = Process::query()->runningInBackground()->whereKey($command->segmentId)
                ->awaitingStart()->option();

            $process->ifDefined(static fn (Process $running) => $running->recordStart());

            yield new ShellSegmentStarted($command->segmentId);

            return;
        }

        $exitCode = $this->exitCodes->codeOf($command->segmentId, $data->exitCode);

        $this->segments->stop($command->segmentId, $data->at, $exitCode);

        $actorId = $this->segments->actorOf($command->segmentId);

        yield new ShellSegmentStopped($command->segmentId, $exitCode, $actorId);

        yield new FinishBackgroundProcess($command->segmentId, $exitCode);
    }

    /**
     * Counts the start of a command of an agent. A start is the same one as long as the segment did not stop since.
     */
    private function countStart(string $segmentId, float $at): void
    {
        $known = $this->segments->segment($segmentId)->filterNot(self::isOfJournal(...));

        foreach ($known as $time) {
            foreach ($this->segments->actorOf($segmentId) as $actorId) {
                $execution = 'after:'.$time->stoppedAt->getOrElse(0.0);

                $this->starts->count([new CountedStart($segmentId, $actorId, $at, $execution)]);
            }
        }
    }

    /**
     * Whether the journal runs the segment for itself.
     *
     * @param  ShellSegmentTime  $time
     * @return bool
     */
    private static function isOfJournal(ShellSegmentTime $time): bool
    {
        return $time->isOfJournal;
    }
}
