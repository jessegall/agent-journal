<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Mcp\Contracts\OverviewExtension;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Adds the messages a record comes from to its overview, whole; those of a chat the reader is not in are left out.
 */
final readonly class MessagesOverviewExtension implements OverviewExtension
{
    public function __construct(
        private LinkReader $links,
        private ActorNameReader $names,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fieldsOf(RecordReference $record): array
    {
        $messages = Message::queryUnder(Inbox::query())
            ->whereKey($this->links->idsWithSubject($record, Message::class))
            ->inInboxOf($this->current->actor())
            ->oldestFirst()
            ->get();

        $names = $this->names->namesOfOwners($messages);

        return [
            'messages' => $messages->map(static fn (Message $message): array => [
                'message' => RecordReference::to(Message::class, $message->id)->toText(),
                'number' => $message->number,
                'from' => $names[$message->actor_id],
                'at' => $message->created_at,
                'text' => $message->body,
            ])->values()->all(),
        ];
    }
}
