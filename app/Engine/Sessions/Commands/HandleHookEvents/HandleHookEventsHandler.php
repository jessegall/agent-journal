<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\HandleHookEvents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\Hours\HandledHookTimer;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Lines\HookLineCache;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\StackLock;
use App\Mcp\ToolUseReader;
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
        private HookEventLog $events,
        private StackLock $lock,
        private ToolUseReader $toolUses,
        private HandledHookTimer $timer,
        private HookLineCache $lines,
    ) {}

    /**
     * Gives the hooks to the states of the actor, lets go of them, and has them recorded after the commit. A hook whose
     * run is gone is only let go of.
     *
     * @param  HandleHookEventsCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, RecordHookCallsCommand, mixed, int>
     */
    public function handle(HandleHookEventsCommand $command, Actor $actor): Generator
    {
        $this->lock->acquire($actor);

        $events = $this->events->waitingFor($command->actorId, self::MOST);

        $this->keepLines($events);

        $observed = $this->observedByRun($events);

        if ($observed !== []) {
            $this->commands->dispatch(new ListenHooksCommand($command->actorId, self::callsOf($observed)));
        }

        $this->events->forget($events);

        foreach ($observed as $runId => $ofRun) {
            yield new RecordHookCallsCommand($runId, $ofRun);
        }

        return count($events);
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
     * The calls of the hooks with the response each got, by the id of their run.
     *
     * @param  list<HookEvent>  $events
     * @return array<string, non-empty-list<ObservedHookCall>>
     */
    private function observedByRun(array $events): array
    {
        $runs = DriverRun::query()->findMany(array_unique(array_column($events, 'runId')))->keyBy('id');
        $observed = [];

        foreach ($events as $event) {
            foreach (Option::fromValue($runs->get($event->runId)) as $run) {
                $call = new ObservedHookCall($this->callOf($event, $run), $event->response);

                $observed[$run->id][] = $call;

                foreach ($event->wait as $wait) {
                    $this->timer->note($run->actor_id, $run->driver::key(), $call, $wait);
                }
            }
        }

        return $observed;
    }

    /**
     * The calls of all runs, one after the other.
     *
     * @param  array<string, non-empty-list<ObservedHookCall>>  $observed
     * @return list<HookCall>
     */
    private static function callsOf(array $observed): array
    {
        $all = array_merge(...array_values($observed));

        return array_column($all, 'call');
    }

    /**
     * The call as its driver reports it, with the id and the texts of the response it got.
     */
    private function callOf(HookEvent $event, DriverRun $run): HookCall
    {
        $reported = $run->hooks()->callOf($event->payload, $run->working_folder);

        return $this->toolUses->withToolUse($reported)
            ->fromRun($run->id, canHoldStop: ! $run->isObserved())
            ->withoutTextsBefore($run->created_at)
            ->withHookId($event->hookId)
            ->withGivenResponse($event->textKeys, $event->segments);
    }
}
