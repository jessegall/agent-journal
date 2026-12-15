<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dtos;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Collection;

/**
 * What belongs to a window of messages of an inbox for one viewer: the messages they answer, which the viewer has not
 * read, which of them have a reply to the viewer, and their uploads and reactions.
 */
final class MessageWindow extends JournalDto
{
    /**
     * @param  Collection<int, Message>  $repliedMessages  the messages the window's messages reply to
     * @param  list<string>  $unreadIds  the window's messages the viewer has not read
     * @param  list<string>  $repliedIds  the window's messages that have a reply to the viewer
     * @param  Collection<int, Upload>  $uploads
     * @param  Collection<int, MessageReaction>  $reactions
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
     * @param  list<Message>  $messages
     * @return self
     */
    public static function ofInbox(Inbox $inbox, Actor $viewer, array $messages): self
    {
        $window = new Collection($messages);
        $messageIds = $window->pluck('id')->map(strval(...))->values()->all();
        $repliedMessageIds = $window->flatMap->repliedMessageIds()->unique()->values()->all();
        $replies = $inbox->getReceivedReplies($viewer, $messageIds);

        return self::from([
            'repliedMessages' => $inbox->getMessages($repliedMessageIds),
            'unreadIds' => $inbox->messagesAwaitingReaderIds($viewer, $messageIds),
            'repliedIds' => $replies->flatMap->repliedMessageIds()->unique()->values()->all(),
            'uploads' => $inbox->getUploadsOfMessages($messageIds),
            'reactions' => $inbox->getReactionsOfMessages($messageIds),
        ]);
    }
}
