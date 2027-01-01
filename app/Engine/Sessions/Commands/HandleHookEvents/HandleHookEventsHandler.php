<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\HandleHookEvents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\Hours\HandledHookTimer;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\HookLineCache;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use Generator;
use Psr\Log\LoggerInterface;

#[Handles(HandleHookEventsCommand::class)]
final readonly class HandleHookEventsHandler extends CommandHandler
{
    /**
     * The most hooks handled in one go, so the next hook of the agent never waits long for them.
     */
    private const int HOOK_LIMIT = 50;

    public function __construct(
        private CommandBus $commands,
        private CurrentRun $currentRun,
        private HookEventLog $events,
        private ToolUseReader $toolUses,
        private HandledHookTimer $timer,
        private HookLineCache $lines,
        private ShellSegmentCache $segments,
        private CommandStartCounter $starts,
        private ShellSegmentTokenValidator $reporters,
        private LoggerInterface $log,
    ) {}

    /**
     * Gives the hooks of the first run that waits to the states of the actor, records them and lets go of them in one
     * transaction, so each call is known at every moment. The reports of its shell lines are recorded after the commit.
     * What came from a run that is gone is only let go of.
     *
     * @param  HandleHookEventsCommand  $command
     * @return Generator<int, RecordShellSegmentRunsCommand, mixed, int>
     */
    public function handle(HandleHookEventsCommand $command): Generator
    {
        $events = $this->events->waitingFor($command->actorId, self::HOOK_LIMIT);

        if ($events === []) {
            return 0;
        }

        $this->keepLines($events);

        // All of them came from one run.
        $run = DriverRun::findById($events[0]->runId);
        $recorded = array_values(array_filter($events, static fn (HookEvent $event): bool => $event->report->isEmpty()));

        if ($run->isEmpty()) {
            $this->log->warning('Hooks of a run that is gone are let go of.', [
                'run' => $events[0]->runId,
                'count' => count($events),
            ]);
        }

        if ($recorded !== []) {
            foreach ($run as $found) {
                $this->listen($found, $recorded);
            }
        }

        $reports = $run->map(fn (DriverRun $found): array => $this->reportsOf($found->asResource(), $events));

        $this->events->forget($events);

        // After the commit, as this one can be done again and what a report says counts once.
        foreach ($reports->getOrElse([]) as $report) {
            yield new RecordShellSegmentRunsCommand($report);
        }

        return count($events);
    }

    /**
     * Enters the run as a request of it does, gives its hooks to the states, and records them with the refusals.
     *
     * @param  DriverRun  $run
     * @param  non-empty-list<HookEvent>  $events
     */
    private function listen(DriverRun $run, array $events): void
    {
        $this->currentRun->enter($run->asResource());

        $place = CommandPlace::ofRun($run->execution_host, $run->type);

        $this->starts->keepActorPlace($run->actor_id, $place);

        $observed = array_map($this->entryIn($run, ?), $events);
        $record = new RecordHookCallsCommand($run->id, $observed);

        foreach ($record->calls() as $call) {
            $this->keepSegments($run->actor_id, $call);
        }

        if ($record->calls() !== []) {
            $this->commands->dispatch(new ListenHooksCommand($run->actor_id, $record->calls()));
        }

        $this->commands->dispatch($record);
    }

    /**
     * The reports on the shell lines of the run, without one about a line of another.
     *
     * @param  DriverRunResource  $run
     * @param  list<HookEvent>  $events
     * @return list<RecordShellSegmentRunsData>
     */
    private function reportsOf(DriverRunResource $run, array $events): array
    {
        $reports = [];

        foreach ($events as $event) {
            foreach ($event->report as $report) {
                if ($this->reporters->acceptsRun($report->segmentIds(), $run)) {
                    $reports[] = $report;
                }
            }
        }

        return $reports;
    }

    /**
     * Keeps the shell lines the hooks brought, so nothing that handles them reads one again.
     *
     * @param  list<HookEvent>  $events
     */
    private function keepLines(array $events): void
    {
        foreach ($events as $event) {
            foreach ($event->line as $line) {
                $this->lines->add($line);
            }
        }
    }

    /**
     * Keeps the parts of a shell line that runs in the wrapper already, so their times can be recorded.
     */
    private function keepSegments(string $actorId, HookCall $call): void
    {
        if ($call->givenSegments === []) {
            return;
        }

        $folder = $call->workingFolder();

        $segments = array_map(
            static fn (WrappedSegmentData $segment): WrappedSegmentData => $segment->withoutFolders($folder),
            $call->givenSegments,
        );

        foreach ($call->shellCall->flatMap(static fn (ShellCall $shell): Option => $shell->toolCallId) as $toolCallId) {
            $this->segments->register($actorId, $toolCallId, $segments);
        }
    }

    /**
     * What is recorded for the event: the refusal it holds, or else its hook.
     */
    private function entryIn(DriverRun $run, HookEvent $event): ObservedHookCall|ToolRefusalData
    {
        return $event->refusal->getOrCall(fn (): ObservedHookCall => $this->observedIn($run, $event));
    }

    /**
     * The call of the hook with the response it got, whose wait goes to the times of the hour.
     */
    private function observedIn(DriverRun $run, HookEvent $event): ObservedHookCall
    {
        $observed = new ObservedHookCall($this->callOf($event, $run), $event->response);

        foreach ($event->wait as $wait) {
            $this->timer->note($run->actor_id, $run->driver::key(), $observed, $wait);
        }

        return $observed;
    }

    /**
     * The call as its driver reports it, with the id and the texts of the response it got.
     */
    private function callOf(HookEvent $event, DriverRun $run): HookCall
    {
        $reported = $run->hooks()->callOf($event->payload, $run->working_folder);

        $call = $this->toolUses->withToolUse($reported);

        foreach ($event->wait as $wait) {
            $call = $call->withArrival($wait->arrivedAt());
        }

        return $call->fromRun($run->id, canHoldStop: ! $run->isObserved())
            ->withoutTextsBefore($run->created_at)
            ->withHookId($event->hookId)
            ->withGivenResponse($event->textKeys, $event->segments, $event->response->decision, $event->refusalKeys);
    }
}
