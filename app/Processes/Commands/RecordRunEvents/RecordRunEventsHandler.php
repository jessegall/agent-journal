<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AssessPartOutput\AssessPartOutputCommand;
use App\Processes\Data\RunEvent;
use App\Processes\Data\RunEventBatch;
use App\Processes\Enums\RunEventType;
use App\Processes\Execution\RecordedRunEvents;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\RunUpdates;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use Generator;

#[AtomicChildren('An ended part is assessed in the transaction that records its end.')]
final readonly class RecordRunEventsHandler implements CommandHandler
{
    public function __construct(
        private OutputRecorder $recorder,
        private RunUpdates $updates,
    ) {}

    /**
     * @return Generator<int, AssessPartOutputCommand, mixed, int>
     */
    public function handle(RecordRunEventsCommand $command): Generator
    {
        $processRun = ProcessRun::findForAnyActor($command->processRunId);
        $events = new RecordedRunEvents($processRun, $this->recorder);
        $batch = RunEventBatch::from(json_decode($command->events, true, flags: JSON_THROW_ON_ERROR))->events;

        foreach ($batch as $event) {
            if ($event->type === RunEventType::Heartbeat) {
                $processRun->recordHeartbeat();

                continue;
            }

            $event->applyTo($events->at($event->sequence));
        }

        foreach (PartRun::query()->endedUnassessedOf($processRun)->limit(100)->get() as $ended) {
            yield new AssessPartOutputCommand($ended->id);
        }

        if (array_any($batch, fn (RunEvent $event) => $event->type->isTerminal())) {
            foreach ($processRun->parts()->limit(ProcessRun::PART_LIMIT)->get() as $part) {
                $this->updates->settled($part);
            }
        }

        return count($batch);
    }
}
