<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Chat\Commands\MarkAgentChange\MarkAgentChangeCommand;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Chat\Support\AgentChangeWriter;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * Shows in the chat of an agent and its user that the agent runs on another account, model or effort now.
 */
final readonly class ShowAgentChange
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private AgentUserChat $userChat,
        private AgentChangeWriter $words,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Puts the change above the message it was first used for, or at the end when the agent used it for work elsewhere;
     * nothing for an agent that has no chat with a user.
     */
    public function handle(AgentChoiceTaken|BusyTurnMoved $taken): void
    {
        $change = $this->changeOf($taken);

        foreach ($this->userChat->of($this->actors->actorOf($taken->actorId)) as $chatId) {
            $messageAt = $taken->firstMessageId
                ->filter(static fn (): bool => $chatId === $taken->inboxId)
                ->flatMap($this->writtenAt($chatId, ?));

            foreach ($change as $shown) {
                $this->current->actingAs(
                    $taken->actorId,
                    fn (): mixed => $this->commands->dispatch(
                        new MarkAgentChangeCommand($chatId, $shown, $messageAt),
                    ),
                );
            }
        }
    }

    /**
     * The change in words: what the agent runs on from now on, or what its turn goes on with as its provider is busy.
     *
     * @param  AgentChoiceTaken|BusyTurnMoved  $taken
     * @return Option<AgentChangeData>
     */
    private function changeOf(AgentChoiceTaken|BusyTurnMoved $taken): Option
    {
        if ($taken instanceof BusyTurnMoved) {
            return $this->words->busyTurnOf($taken->busy, $taken->next);
        }

        return $this->words->changeOf($taken->previous, $taken->choice, AgentChangeState::Ready);
    }

    /**
     * When the message was written; none for one that is gone.
     *
     * @param  string  $chatId
     * @param  string  $messageId
     * @return Option<CarbonInterface>
     */
    private function writtenAt(string $chatId, string $messageId): Option
    {
        $filters = MessageFilters::inInbox($chatId)->only([$messageId]);
        $headers = $this->inboxes->findMessages($filters, new MessageHeaders());

        return Option::fromValue($headers->first())
            ->map(static fn (MessageHeader $header): CarbonInterface => $header->createdAt);
    }
}
