<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use App\Processes\Data\RunEvent;
use App\Processes\Data\RunEventBatch;
use App\Processes\Enums\RunEventType;
use App\Processes\Execution\RunEventSink;
use App\Processes\Models\ProcessRun;
use App\Processes\RunUpdateSender;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('An ended segment is assessed in the transaction that records its end.')]
final readonly class RecordRunEventsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private SegmentRunResolver $segment,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,
        private RunUpdateSender $updates,

    ) {}

    /**
     * @return Generator<int, AssessSegmentOutputCommand, mixed, int>
     */
    public function handle(RecordRunEventsCommand $command): Generator
    {
        $processRun = $this->run->forAnyoneWithId($command->processRunId)->one()->resolve();
        $events = new RunEventSink($processRun, $this->recorder);
        $batch = RunEventBatch::from(json_decode($command->events, true, flags: JSON_THROW_ON_ERROR))->events;

        foreach ($batch as $event) {
            if ($event->type === RunEventType::Heartbeat) {
                $processRun->recordHeartbeat();

                continue;
            }

            $event->applyTo($events->at($event->sequence));
        }

        foreach ($this->segment->endedUnassessedFor($processRun, 100)->many()->resolve() as $ended) {
            yield new AssessSegmentOutputCommand($ended->id);
        }

        if (array_any($batch, fn (RunEvent $event) => $event->type->isTerminal())) {
            foreach ($processRun->segments()->limit(ProcessRun::SEGMENT_LIMIT)->get() as $segment) {
                $this->updates->settled($segment);
            }
        }

        return count($batch);
    }
}
