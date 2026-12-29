<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\KnownTerminalChats;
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
     * Holds the work for the agent, whose driver in the terminal is sent at its next hook. One without a window whose
     * program ended is started again while the terminal it ran in is open.
     */
    #[Override]
    public function deliver(AgentNotice $notice): void
    {
        $this->agents->holdNotice($notice);

        $this->startWhenEnded($notice->actorId());
    }

    /**
     * Holds the text for the agent in the inbox, as any other work for it.
     */
    public function deliverText(string $actorId, string $inboxId, string $text): void
    {
        $this->agents->holdText($actorId, $inboxId, $text);

        $this->startWhenEnded($actorId);
    }

    /**
     * Starts the agent again when its program ended and the terminal it ran in is open.
     */
    private function startWhenEnded(string $actorId): void
    {
        $chats = TerminalChat::query()->forAgent($actorId)->option();

        $chats->filter(static fn (TerminalChat $chat): bool => $chat->canStartAgain())->forAll($this->startAgain(...));
    }

    /**
     * Asks for the agent of the chat to go on where it ran. When that is refused, as when another notice was sooner or
     * its account was taken away, the work stays held.
     */
    private function startAgain(TerminalChat $chat): void
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version);
        $start = fn (): StartedAgent => $this->agents->resume($place, $agent->id, $chat->inbox_id);

        try {
            $this->current->actingAs($chat->agent_actor_id, $start);
        } catch (DomainRefusal $refusal) {
            $this->log->info("Agent {$agent->number} was not started again: {$refusal->getMessage()}");
        }
    }
}
