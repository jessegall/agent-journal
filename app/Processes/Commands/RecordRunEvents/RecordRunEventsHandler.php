<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use App\Processes\Data\RunEvent;
use App\Processes\Data\RunEventBatch;
use App\Processes\Enums\RunEventType;
use App\Processes\Execution\RunEventSink;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdateSender;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

#[Scoped(SegmentRun::class, new PredicateScope('assessmentBatch', new Bind('processRunId')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RecordRunEventsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     * @param  SegmentRunResolver<Collection<int, SegmentRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock]
        private ProcessRunResolver $run,

        #[Resolve(Resolve::COLLECTION)]
        private SegmentRunResolver $runs,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,
        private RunUpdateSender $updates,

    ) {}

    /**
     * @return Generator<int, AssessSegmentOutputCommand, mixed, int>
     */
    public function handle(RecordRunEventsCommand $command): Generator
    {
        $processRun = $this->run->resolve();
        $events = new RunEventSink($processRun, $this->recorder);
        $batch = RunEventBatch::from(json_decode($command->events, true, flags: JSON_THROW_ON_ERROR))->events;

        foreach ($batch as $event) {
            if ($event->type === RunEventType::Heartbeat) {
                $processRun->recordHeartbeat();

                continue;
            }

            $event->applyTo($events->at($event->sequence));
        }

        foreach ($this->runs->resolve() as $ended) {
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
