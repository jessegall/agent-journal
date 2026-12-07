<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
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

#[Scoped(SegmentRun::class, new PredicateScope('assessmentBatch', new Bind('processRunId')))]

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::Application, 'watched process supervisor')]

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
        $batch = $this->decodedEvents($command->events);

        $this->applyEvents($processRun, $events, $batch);

        foreach ($this->runs->resolve() as $ended) {
            yield new AssessSegmentOutputCommand($ended->id);
        }

        $this->publishSettlement($processRun, $batch);

        return count($batch);
    }

    /** @return list<RunEvent> */
    private function decodedEvents(string $json): array
    {
        return RunEventBatch::from(json_decode($json, true, flags: JSON_THROW_ON_ERROR))->events;
    }

    /** @param list<RunEvent> $batch */
    private function applyEvents(ProcessRun $processRun, RunEventSink $events, array $batch): void
    {
        foreach ($batch as $event) {
            if ($event->type === RunEventType::Heartbeat) {
                $processRun->recordHeartbeat();

                continue;
            }

            $event->applyTo($events->at($event->sequence));
        }
    }

    /** @param list<RunEvent> $batch */
    private function publishSettlement(ProcessRun $processRun, array $batch): void
    {
        if ($this->hasTerminalEvent($batch)) {
            foreach ($processRun->segmentsAtMost(ProcessRun::SEGMENT_LIMIT) as $segment) {
                $this->updates->settled($segment);
            }
        }
    }

    /** @param list<RunEvent> $batch */
    private function hasTerminalEvent(array $batch): bool
    {
        return array_any($batch, fn (RunEvent $event) => $event->type->isTerminal());
    }
}
