<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Domains\ChronologicalPosition;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\ChatAttachmentData;
use Domain\Chat\Data\ChatMessageEntryData;
use Domain\Chat\Data\ChatReactionData;
use Domain\Chat\Data\MessageDeliveryData;
use Domain\Chat\Data\WrittenPlaceData;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryRecordList;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Support\WrittenPlaceReader;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * Makes the entry of each message of a chat, its Markdown text drawn as safe HTML.
 */
final readonly class MessageEntryFactory
{
    /**
     * @param  EntryAuthorList  $authors
     * @param  EntryRecordList  $records
     * @param  array<string, string>  $shownTexts  the text each message shows, by its id
     * @param  bool  $isAgentAway  whether the chat's agent is away
     * @param  list<string>  $missedIds  the replies to the viewer and the important messages that were not on the screen yet
     */
    public function __construct(
        private EntryAuthorList $authors,
        private EntryRecordList $records,
        private array $shownTexts,
        private bool $isAgentAway,
        private array $missedIds,
        private WrittenPlaceReader $writtenPlaces,
    ) {}

    /**
     * The entry of the message.
     */
    public function entryOf(MessageContract $message): ChatMessageEntryData
    {
        $places = $this->writtenPlaces->placesIn($message->body);
        $shownText = self::withLinks($this->shownTexts[$message->id], $places);

        return ChatMessageEntryData::from([
            'id' => $message->id,
            'position' => ChronologicalPosition::at($message->createdAt, $message->id)->toText(),
            'at' => $message->createdAt->toIso8601String(),
            'actorId' => $message->actorId,
            'author' => $this->authors->authorOf($message->actorId),
            'isByViewer' => $this->authors->isViewer($message->actorId),
            'text' => $message->body,
            'html' => SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            'textBlocks' => TextBlockData::listOf($shownText, $message->id, LineBreakStyle::Kept),
            'replyTo' => $message->quotedMessage()->map($this->authors->replyOf(...)),
            'delivery' => MessageDeliveryData::of(MessageDelivery::of($message, $this->isAgentAway)),
            'attachments' => ChatAttachmentData::collect($message->attachedUploads())->values()->all(),
            'reactions' => $this->reactionsOf($message),
            'records' => $this->records->madeOf($message),
            'isEdited' => $message->version > 1,
            'requestsAnswer' => $message->requestsAnswer,
            'isImportant' => $message->isImportant,
            'isNarration' => $message->isNarration,
            'isMissed' => in_array($message->id, $this->missedIds, true),
            'writtenFor' => $message->writtenForActorId->map($this->authors->authorOf(...)),
            'places' => $places,
        ]);
    }

    /**
     * The text with each line that names a place made a link to it.
     *
     * @param  string  $text
     * @param  list<WrittenPlaceData>  $places
     * @return string
     */
    private static function withLinks(string $text, array $places): string
    {
        foreach ($places as $place) {
            $label = addcslashes($place->label, '\\[]*_`<>');
            $text = str_replace($place->line, "[{$label}]({$place->href})", $text);
        }

        return $text;
    }

    /**
     * The reactions under a message, one for each emoji given, in the order of the journal's set.
     *
     * @param  MessageContract  $message
     * @return list<ChatReactionData>
     */
    private function reactionsOf(MessageContract $message): array
    {
        $given = $message->givenReactions();
        $reactions = [];

        foreach (Reaction::cases() as $reaction) {
            $giverIds = $given
                ->filter(static fn (MessageReactionContract $one): bool => $one->reaction === $reaction)
                ->map(static fn (MessageReactionContract $one): string => $one->actorId);

            if ($giverIds->isNotEmpty()) {
                $reactions[] = ChatReactionData::from([
                    'reaction' => $reaction->value,
                    'count' => $giverIds->count(),
                    'isViewers' => $giverIds->contains($this->authors->isViewer(...)),
                ]);
            }
        }

        return $reactions;
    }
}
