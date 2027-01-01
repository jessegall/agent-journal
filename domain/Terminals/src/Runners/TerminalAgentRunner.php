<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\RetryFirstStart\RetryFirstStartCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Jobs\EndLostProgramRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\KnownTerminalChats;
use Domain\Terminals\Support\LostPrograms;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalRunEnder;
use Domain\Terminals\Support\WakingWriters;
use Illuminate\Contracts\Bus;
use Illuminate\Contracts\Events\Dispatcher;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Runs the agents of chats started in a linked folder in the terminal on the user's machine, never in a container: work
 * for them waits until the driver in the terminal takes it up.
 */
final readonly class TerminalAgentRunner implements AgentRunner
{
    public function __construct(
        private AgentsApi $agents,
        private CurrentActor $current,
        private LoggerInterface $log,
        private KnownTerminalChats $chats,
        private Dispatcher $events,
        private CommandBus $commands,
        private WakingWriters $writers,
        private DriverRunStore $runs,
        private TerminalRunEnder $ender,
        private MachinePresence $presence,
        private LostPrograms $lost,
        private Bus\Dispatcher $jobs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return $this->chats->ofAgent($actorId)->isNotEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claimedAmong(array $actorIds): array
    {
        return TerminalChat::query()->forAgents($actorIds)->textsOf('agent_actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function aboutToStartAmong(array $actorIds): array
    {
        return TerminalChat::query()->forAgents($actorIds)->wantingStart()->get()
            ->filter(fn (TerminalChat $chat): bool => $chat->machineToStartOn()->filter($this->presence->isHere(...))
                ->isDefined())
            ->pluck('agent_actor_id')
            ->values()
            ->all();
    }

    /**
     * One whose program never began a turn did not drop out of work: why it could not start is reported at once, unless
     * it was being started again after an earlier drop-out.
     */
    #[Override]
    public function canRestart(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->isRestartedWhenDroppedOut())
            ->filter(fn (TerminalChat $chat): bool => $chat->hasBegunTurn() || $this->isBeingRestarted($actorId))
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canRestartNow(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->isStartableByNewTry())
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takesUp(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(fn (TerminalChat $chat): bool => $chat->is_connected
                || $chat->canStartAgain()
                || $this->canStartOnItsMachine($chat))
            ->isDefined();
    }

    /**
     * The driver in the terminal is sent what is held at its next hook. One without a window whose program ended is
     * started again while the terminal it ran in is open.
     */
    #[Override]
    public function deliver(AgentNotice $notice): Option
    {
        return $this->startWhenEnded($notice->actorId(), $notice->writerIds(), self::inboxOf($notice));
    }

    /**
     * The open run ends with the reason, which frees its place and notifies the agent that waits for its work. A
     * machine that still runs its program gets word to stop it, as the run is over. A run in a user's own terminal goes
     * on.
     */
    #[Override]
    public function endLateStart(string $actorId, string $reason): void
    {
        if ($this->isInUsersTerminal($actorId)) {
            return;
        }

        foreach ($this->runs->findFirst(DriverRunFilters::byActors($actorId)->open()) as $run) {
            $this->ender->endRun($run, $reason);
        }
    }

    /**
     * Holds the text for the agent in the inbox, as any other work for it.
     */
    public function deliverText(TextNotice $notice): void
    {
        $this->events->dispatch(TerminalNewsReported::ofNotice($notice));

        $this->startWhenEnded($notice->agentActorId, $notice->writerIds(), new Some($notice->inboxId));
    }

    /**
     * Whether the closed chat may start without a terminal and its machine is here to do so.
     */
    private function canStartOnItsMachine(TerminalChat $chat): bool
    {
        return $chat->mayStartWithoutTerminal()
            && $chat->machine_mark->filter($this->presence->isHere(...))->isDefined();
    }

    /**
     * Whether the agent's chat is one a user opened in a terminal of their own.
     */
    private function isInUsersTerminal(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->isInUsersTerminal())
            ->isDefined();
    }

    /**
     * Whether the agent dropped out earlier and has not come back.
     */
    private function isBeingRestarted(string $actorId): bool
    {
        return $this->agents->exists(AgentFilters::forActors($actorId)->droppedOut());
    }

    /**
     * The inbox the notice is about, when it names one.
     *
     * @param  AgentNotice  $notice
     * @return Option<string>
     */
    private static function inboxOf(AgentNotice $notice): Option
    {
        if ($notice instanceof TextNotice) {
            return new Some($notice->inboxId);
        }

        return $notice->messageInboxId();
    }

    /**
     * Starts the agent again when its program ended and the terminal it ran in is open, and gives why it could not. For
     * one whose own terminal is closed it keeps that work waits, which a program on its machine takes up, when what
     * came in the inbox may start it.
     *
     * @param  string  $actorId
     * @param  Option<string>  $inboxId  where the work is; none for the chat's own inbox
     * @param  list<string>  $writerIds  who wrote the work; empty for the journal's own
     * @return Option<DomainRefusal>
     */
    private function startWhenEnded(string $actorId, array $writerIds, Option $inboxId = new None()): Option
    {
        foreach (TerminalChat::query()->forAgent($actorId)->option() as $chat) {
            // Only a program of its machine gives an agent its first run; a message after Stop has it wait again.
            if ($chat->awaits_first_start) {
                $isStopped = $chat->start_wanted_since->isEmpty() && $chat->start_failure->isEmpty();

                if ($isStopped && $this->writers->mayWake($chat, $inboxId->getOrElse($chat->inbox_id), $writerIds)) {
                    return $this->waitAgain($chat);
                }

                return new None();
            }

            if ($chat->is_connected) {
                if (! $chat->isOpen()) {
                    $this->endOrAwait($chat, $inboxId->getOrElse($chat->inbox_id));
                }

                return new None();
            }

            if ($chat->mayStartWithoutTerminal() || $chat->waitsForOneOpening()) {
                if ($this->writers->mayWake($chat, $inboxId->getOrElse($chat->inbox_id), $writerIds)) {
                    $this->commands->dispatch(new WantTerminalStartCommand($chat->id));
                }

                return new None();
            }

            if ($chat->canStartAgain()) {
                return $this->startAgain($chat);
            }

            if ($chat->launcherActorId()->isDefined()) {
                return $this->refused($chat->agent_actor_id, TerminalChatRefused::notConnected());
            }
        }

        return new None();
    }

    /**
     * Ends the run of a quiet chat whose program is lost. Otherwise the inbox says which machine the work waits for, and
     * on a machine that only just came back the run ends once every program there had time to give its sign.
     */
    private function endOrAwait(TerminalChat $chat, string $inboxId): void
    {
        $resource = $chat->asResource();

        if ($this->lost->isLost($resource)) {
            $this->commands->dispatch(new EndQuietTerminalRunCommand($chat->id));

            return;
        }

        $this->agents->awaitMachineStart($chat->agent_actor_id, $inboxId, $chat->machine_name);

        foreach ($this->lost->secondsUntilLost($resource) as $seconds) {
            $this->jobs->dispatch(new EndLostProgramRun($chat->id)->delay($seconds));
        }
    }

    /**
     * Has the chat wait for its first program again. When that is refused, as when its folder was unlinked, the work
     * stays held.
     *
     * @param  TerminalChat  $chat
     * @return Option<DomainRefusal>
     */
    private function waitAgain(TerminalChat $chat): Option
    {
        try {
            $this->commands->dispatch(new RetryFirstStartCommand($chat->id));
        } catch (DomainRefusal $refusal) {
            return $this->refused($chat->agent_actor_id, $refusal);
        }

        return new None();
    }

    /**
     * Asks for the agent of the chat to go on where it ran. When that is refused, as when another notice was sooner or
     * its account was taken away, the work stays held.
     *
     * @param  TerminalChat  $chat
     * @return Option<DomainRefusal>
     */
    private function startAgain(TerminalChat $chat): Option
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version);
        $start = $this->agents->resume($place, $agent->id, $chat->inbox_id, ...);

        try {
            $this->current->actingAs($chat->agent_actor_id, $start);
        } catch (DomainRefusal $refusal) {
            return $this->refused($chat->agent_actor_id, $refusal);
        }

        return new None();
    }

    /**
     * Writes in the system log why the program of the agent was not started again, and gives that back.
     *
     * @param  string  $actorId
     * @param  DomainRefusal  $refusal
     * @return Option<DomainRefusal>
     */
    private function refused(string $actorId, DomainRefusal $refusal): Option
    {
        $this->log->warning("An agent was not started again: {$refusal->getMessage()}", [
            'agent' => $actorId,
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);

        return new Some($refusal);
    }
}
