<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\KnownTerminalChats;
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
     * The driver in the terminal is sent what is held at its next hook. One without a window whose program ended is
     * started again while the terminal it ran in is open.
     */
    #[Override]
    public function deliver(AgentNotice $notice): Option
    {
        return $this->startWhenEnded($notice->actorId());
    }

    /**
     * Holds the text for the agent in the inbox, as any other work for it.
     */
    public function deliverText(TextNotice $notice): void
    {
        $this->events->dispatch(TerminalNewsReported::ofNotice($notice));

        $this->startWhenEnded($notice->agentActorId);
    }

    /**
     * Starts the agent again when its program ended and the terminal it ran in is open, and gives why it could not. One
     * with a window of its own that was closed waits for its user.
     *
     * @param  string  $actorId
     * @return Option<DomainRefusal>
     */
    private function startWhenEnded(string $actorId): Option
    {
        foreach (TerminalChat::query()->forAgent($actorId)->option() as $chat) {
            if ($chat->canStartAgain()) {
                return $this->startAgain($chat);
            }

            if (! $chat->is_connected && $chat->parent_actor_id->isDefined()) {
                return $this->refused($chat->agent_actor_id, TerminalChatRefused::notConnected());
            }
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
