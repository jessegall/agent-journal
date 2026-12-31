<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\MessageLinkReader;
use Domain\Chat\Support\PinSpaceReader;
use Domain\Core\Agents\Contracts\AgentActorType;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\LazyCollection;

/**
 * Pins the links outside the journal that an agent gives its user, so the user finds them at the top of the chat.
 */
final readonly class PinMessageLinks
{
    /**
     * The most links of one message that are pinned, so a list of sources leaves room for the other pins.
     */
    private const int MESSAGE_LINK_LIMIT = 3;

    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private MessageLinkReader $links,
        private PinSpaceReader $spaces,
        private CurrentActor $current,
        private CommandBus $commands,
        private AgentActorType $agents,
        private ChatMemberCache $members,
    ) {}

    /**
     * Pins the links of a message an agent wrote in a chat with a user.
     */
    public function handle(MessageCreated $created): void
    {
        $userIds = $this->members->idsOf($created->inboxId);

        // A writer among the users is no agent, which the kept list says without a read.
        $isNoAgents = $userIds === [] || in_array($created->writerId, $userIds, true);

        if ($isNoAgents || ! $this->agents->includesId($created->writerId)) {
            return;
        }

        $writer = $this->actors->actorOf($created->writerId);

        foreach ($this->inboxes->findMessageById($created->messageId) as $message) {
            $isNew = $this->isNew(?, $created->inboxId, $message);
            $candidates = new LazyCollection($this->links->pinsOf($message->body));
            $pins = $candidates->filter($isNew)->take(self::MESSAGE_LINK_LIMIT)->all();

            if ($pins === []) {
                continue;
            }

            $inbox = $this->inboxes->findOrFailById($created->inboxId);

            // The pin made last stands first, so the first link of the message is pinned last.
            foreach (array_reverse($pins) as $pin) {
                $this->current->actingAs($created->writerId, fn () => $this->pin($inbox, $writer, $pin));
            }
        }
    }

    /**
     * Whether the chat has no pin of the link and its writer did not give it there before, so a pin the user closed
     * stays away.
     */
    private function isNew(CreateChatPinData $pin, string $inboxId, MessageContract $message): bool
    {
        $filters = MessageFilters::inInbox($inboxId)
            ->writtenWith($message->actorId, $pin->destination)
            ->before(ChronologicalPosition::at($message->createdAt, $message->id))
            ->first(1);

        return ChatPin::query()->opening($inboxId, $pin->destination)->doesntExist()
            && ! $this->inboxes->messageExists($filters);
    }

    /**
     * Pins the link; when the agents have no room left, it takes the place of the link its writer pinned longest ago,
     * and is left out when none of the writer's pins is a link.
     */
    private function pin(InboxContract $inbox, Actor $writer, CreateChatPinData $pin): void
    {
        $space = $this->spaces->spaceFor($writer, $inbox, $pin->destination);

        if ($space->isFilledByAgents()) {
            $replaced = $space->oldestOwnLink();

            if ($replaced->isEmpty()) {
                return;
            }

            $old = ChatPin::query()->opening($inbox->id, $replaced->get())->sole();

            $this->commands->dispatch(new DeleteChatPinCommand($inbox->id, $old->id));
        }

        $this->commands->dispatch(new CreateChatPinCommand($inbox->id, $pin));
    }
}
