<?php

declare(strict_types=1);

namespace Domain\Chat\Repositories\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Dtos\MessageView;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Resolvers\MessagePinResolver;
use Domain\Chat\Support\Exceptions\MessageMissing;
use Illuminate\Support\Collection;

/**
 * The asker's pins, newest first, as the messages they point at; a pin whose message the asker can no longer read is
 * left out but kept, so it comes back with access.
 */
final readonly class MessagePinReader
{
    public function __construct(
        private CurrentActor $actors,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
        #[Resolver]
        private MessagePinResolver $messagePinResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
    ) {}

    /**
     * @return list<MessageView>
     */
    public function pinned(int $limit = MessagePin::DEFAULT_LIMIT): array
    {
        $actor = $this->actors->actor();
        $shownLimit = max(1, min($limit, MessagePin::LARGEST_LIMIT));
        $pins = $this->messagePinResolver->newestOwned($actor, $shownLimit)->many()->resolve();
        $messages = $this->pinnedMessagesOf($actor, $pins);
        $views = [];

        foreach ($pins as $pin) {
            $message = $messages[$pin->message_id] ?? null;

            if ($message !== null && $message->inbox_id === $pin->inbox_id) {
                $views[] = MessageView::from(ShownMessage::of($message));
            }
        }

        return $views;
    }

    /**
     * The pinned messages the actor may still read, keyed by id.
     *
     * @param  Collection<int, MessagePin>  $pins
     * @return Collection<string, Message>
     */
    private function pinnedMessagesOf(ActorReference $actor, Collection $pins): Collection
    {
        $ids = array_values($pins->map(static fn (MessagePin $pin) => $pin->message_id)->all());
        $pinnedMessages = $this->messageResolver->inInboxesForAmong($actor, $ids)->many()->resolve();

        return $pinnedMessages->keyBy('id');
    }

    /**
     * @throws MessageMissing
     */
    public function requireIn(string $inboxId, string $messageId): MessageView
    {
        $found = $this->messageResolver->inInboxWithId($inboxId, $messageId)->optional()->resolve();
        $isAttached = $this->inboxMemberResolver->isAttached($inboxId, $this->actors->actor())->resolve();

        if ($found->isEmpty() || ! $isAttached) {
            throw MessageMissing::forId($messageId);
        }

        return MessageView::from(ShownMessage::of($found->get()));
    }
}
