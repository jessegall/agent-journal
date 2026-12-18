<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\MessageReactionResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Support\Collection;

/**
 * What belongs to a window of messages of an inbox for one viewer: the messages they answer, which the viewer has not
 * read, which of them have a reply to the viewer, and their uploads and reactions.
 */
final class MessageWindow extends JournalDto
{
    /**
     * @param  Collection<int, MessageResource>  $repliedMessages  the messages the window's messages reply to
     * @param  list<string>  $unreadIds  the window's messages the viewer has not read
     * @param  list<string>  $repliedIds  the window's messages that have a reply to the viewer
     * @param  Collection<int, UploadResource>  $uploads
     * @param  Collection<int, MessageReactionResource>  $reactions
     */
    public function __construct(
        public readonly Collection $repliedMessages,
        public readonly array $unreadIds,
        public readonly array $repliedIds,
        public readonly Collection $uploads,
        public readonly Collection $reactions,
    ) {}

    /**
     * What belongs to the messages of the inbox for the viewer, read at once.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $viewer
     * @param  list<string>  $messageIds
     * @return self
     */
    public static function ofInbox(Inbox $inbox, Actor $viewer, array $messageIds): self
    {
        $window = $inbox->getMessages($messageIds);
        $repliedMessageIds = $window->flatMap->repliedMessageIds()->unique()->values()->all();
        $replies = $inbox->getReceivedReplies($viewer, $messageIds);

        return self::from([
            'repliedMessages' => $inbox->getMessages($repliedMessageIds)->map(self::resourceOf(...)),
            'unreadIds' => $inbox->messagesAwaitingReaderIds($viewer, $messageIds),
            'repliedIds' => $replies->flatMap->repliedMessageIds()->unique()->values()->all(),
            'uploads' => $inbox->getUploadsOfMessages($messageIds)->map(self::resourceOf(...)),
            'reactions' => $inbox->getReactionsOfMessages($messageIds)->map(self::resourceOf(...)),
        ]);
    }

    /**
     * The resource of a record of the inbox.
     */
    private static function resourceOf(
        Message|Upload|MessageReaction $record,
    ): MessageResource|UploadResource|MessageReactionResource {
        return $record->asResource();
    }
}
