<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\AgentMessageData;
use Domain\Chat\Data\AgentMessageEntryData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\Dto\MessageBox;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryQuote;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Makes the entry of each box of messages between agents, which opens them beside the chat.
 */
final readonly class AgentMessageEntryFactory implements MarkEntryFactory
{
    /**
     * The characters a box shows of a message.
     */
    private const int BOX_CHARACTERS = 280;

    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, MessageBox>  $boxes  by the id of their mark
     */
    public function __construct(private EntryAuthorList $authors, private array $boxes) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<AgentMessageEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return Option::fromArraysValue($this->boxes, $mark->id)->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with what its box holds, by the writer and at the time of the newest message.
     */
    private function entryWith(ChatMark $mark, MessageBox $box): AgentMessageEntryData
    {
        $newest = $box->newest;

        $href = route('chats.agent-messages.show', [
            'inbox' => $mark->inbox_id,
            'record' => $newest->inboxId,
            AgentMessagesRequest::OPENED_MESSAGE => $newest->id,
        ], absolute: false);

        $writer = $this->authors->authorOf($newest->actorId);
        $shown = $this->shownOf($box);
        $source = RecordReference::to(Message::class, $newest->id);

        return AgentMessageEntryData::from([
            ...$this->authors->valuesOf($mark),
            'actorId' => $newest->actorId,
            'author' => $writer,
            'text' => ChatReplyData::startOf($newest->body, self::BOX_CHARACTERS),
            'at' => $newest->createdAt->toIso8601String(),
            'box' => $shown,
            'href' => $href,
            'quote' => EntryQuote::ofTalk($writer, $shown->recipients, $source, new Some($newest->body)),
        ]);
    }

    /**
     * What the box shows beside its newest message.
     */
    private function shownOf(MessageBox $box): AgentMessageData
    {
        $newest = $box->newest;
        $recipientIds = array_values(array_diff($box->memberIds, [$newest->actorId]));

        return AgentMessageData::from([
            'inboxId' => $newest->inboxId,
            'recipients' => array_map($this->authors->authorOf(...), $recipientIds),
            'previous' => $box->previous->map($this->authors->replyOf(...)),
            'count' => $box->count,
            'fileNames' => $newest->attachedUploads()->pluck('name')->values()->all(),
            'isLast' => $box->isLast,
        ]);
    }
}
