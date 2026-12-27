<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\HandleHookEvents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\Hours\HandledHookTimer;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Lines\HookLineCache;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\StackLock;
use Generator;

#[Handles(HandleHookEventsCommand::class)]
final readonly class HandleHookEventsHandler extends CommandHandler
{
    /**
     * The most hooks handled in one go, so the next hook of the agent never waits long for them.
     */
    private const int MOST = 50;

    public function __construct(
        private CommandBus $commands,
        private CurrentRun $currentRun,
        private HookEventLog $events,
        private StackLock $lock,
        private ToolUseReader $toolUses,
        private HandledHookTimer $timer,
        private HookLineCache $lines,
    ) {}

    /**
     * Gives the hooks of the first run that waits to the states of the actor, lets go of them, and has them recorded
     * after the commit. A hook whose run is gone is only let go of.
     *
     * @param  HandleHookEventsCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, RecordHookCallsCommand, mixed, int>
     */
    public function handle(HandleHookEventsCommand $command, Actor $actor): Generator
    {
        $this->lock->acquire($actor);

        $events = $this->events->waitingFor($command->actorId, self::MOST);

        if ($events === []) {
            return 0;
        }

        $this->keepLines($events);

        // All of them came from one run.
        $records = DriverRun::findById($events[0]->runId)->map($this->listen(?, $events));

        $this->events->forget($events);

        foreach ($records as $record) {
            yield $record;
        }

        return count($events);
    }

    /**
     * Enters the run as a request of it does, gives its hooks to the states, and returns the command that records them.
     *
     * @param  DriverRun  $run
     * @param  non-empty-list<HookEvent>  $events
     * @return RecordHookCallsCommand
     */
    private function listen(DriverRun $run, array $events): RecordHookCallsCommand
    {
        $this->currentRun->enter($run->asResource());

        $observed = array_map($this->observedIn($run, ?), $events);

        $this->commands->dispatch(new ListenHooksCommand($run->actor_id, array_column($observed, 'call')));

        return new RecordHookCallsCommand($run->id, $observed);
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
            ->withGivenResponse($event->textKeys, $event->segments);
    }
}
