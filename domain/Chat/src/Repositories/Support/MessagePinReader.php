<?php

declare(strict_types=1);

namespace Domain\Chat\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Messages\Dtos\MessageView;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Exceptions\MessageMissing;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Models\MessagePin;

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
    ) {}

    /**
     * @return list<MessageView>
     */
    public function pinned(int $limit = MessagePin::DEFAULT_LIMIT): array
    {
        $actor = $this->actors->actor();

        $pins = MessagePin::query()
            ->ownedBy($actor)
            ->newestPinnedFirst()
            ->limit(max(1, min($limit, MessagePin::LARGEST_LIMIT)))
            ->get();

        $ids = $pins->pluck('message_id')->all();
        $messages = Message::query()->inInboxesOf($actor)->whereKey($ids)->get()->keyBy('id');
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
     * @throws MessageMissing
     */
    public function requireIn(string $inboxId, string $messageId): MessageView
    {
        $message = Message::query()->inInbox($inboxId)->whereKey($messageId)->first();

        if ($message === null || ! $this->inboxMemberResolver->isAttached($inboxId, $this->actors->actor())->resolve()) {
            throw MessageMissing::forId($messageId);
        }

        return MessageView::from(ShownMessage::of($message));
    }
}
