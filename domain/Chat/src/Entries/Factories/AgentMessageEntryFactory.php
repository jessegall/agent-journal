<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\TalkData;
use Domain\Chat\Data\TalkEntryData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\Dto\MarkedMessage;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryQuote;
use Domain\Chat\Entries\TalkAddress;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Str;
use Override;

/**
 * Makes the entry of each message between agents that are not each other's child, which opens them beside the chat.
 */
final readonly class AgentMessageEntryFactory implements MarkEntryFactory
{
    /**
     * The most characters of the plain words, which a list shows in a line or two.
     */
    private const int TEXT_LIMIT = 300;

    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, MarkedMessage>  $messages  by the id of their mark
     * @param  array<string, string>  $shownTexts  the text each shows, by the id of its mark
     */
    public function __construct(private EntryAuthorList $authors, private array $messages, private array $shownTexts) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<TalkEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return Option::fromArraysValue($this->messages, $mark->id)->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with its message, by its writer and at its time.
     */
    private function entryWith(ChatMark $mark, MarkedMessage $marked): TalkEntryData
    {
        $message = $marked->message;
        $writer = $this->authors->authorOf($message->actorId);
        $readerIds = array_values(array_diff($marked->memberIds, [$message->actorId]));
        $readers = array_map($this->authors->authorOf(...), $readerIds);
        $shownText = $this->shownTextOf($mark, $message);
        $source = RecordReference::to(Message::class, $message->id);

        return TalkEntryData::from([
            ...$this->authors->valuesOf($mark),
            'actorId' => $message->actorId,
            'author' => $writer,
            'at' => $message->createdAt->toIso8601String(),
            'text' => Str::limit(SafeMarkdown::plainTextOf($shownText), self::TEXT_LIMIT, '…'),
            'html' => SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            'textBlocks' => TextBlockData::listOf($shownText, $mark->id, LineBreakStyle::Kept),
            'message' => $this->talkOf($mark, $marked, $writer, $readers),
            'requestsAnswer' => $message->requestsAnswer,
            'answered' => $this->answeredBy($message),
            'href' => TalkAddress::ofAgents($mark->inbox_id, $message->inboxId, $message->id),
            'quote' => EntryQuote::ofTalk($writer, $readers, $source, new Some($message->body)),
        ]);
    }

    /**
     * The words of the message, or the names of its files when it has none.
     */
    private function shownTextOf(ChatMark $mark, MessageContract $message): string
    {
        $text = $this->shownTexts[$mark->id];

        if (filled($text)) {
            return $text;
        }

        return $message->attachedUploads()->pluck('name')->implode(', ');
    }

    /**
     * The message to several agents that it answers; none for any other.
     *
     * @param  MessageContract  $message
     * @return Option<ChatReplyData>
     */
    private function answeredBy(MessageContract $message): Option
    {
        $toSeveral = $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->bulkId->isDefined());

        return $toSeveral->map($this->authors->replyOf(...));
    }

    /**
     * Who the other one is and which way the message went, seen from the agent of the chat.
     *
     * @param  ChatMark  $mark
     * @param  MarkedMessage  $marked
     * @param  ChatAuthorData  $writer
     * @param  list<ChatAuthorData>  $readers
     * @return TalkData
     */
    private function talkOf(ChatMark $mark, MarkedMessage $marked, ChatAuthorData $writer, array $readers): TalkData
    {
        $isIncoming = $marked->message->actorId !== $mark->actor_id;
        $names = implode(', ', array_column($readers, 'name'));

        return TalkData::from([
            'agentId' => new None(),
            'name' => $isIncoming ? $writer->name : $names,
            'agent' => $this->authors->authorOf($mark->actor_id),
            'readers' => $readers,
            'between' => TalkData::betweenOf($marked->memberIds),
            'badge' => new None(),
            'type' => WorkMessageType::Message,
            'isByAssignee' => $isIncoming,
            'title' => new None(),
            'mark' => new None(),
            'changes' => new None(),
            'state' => new None(),
        ]);
    }
}
