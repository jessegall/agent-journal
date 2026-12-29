<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reply to the viewer that was not on the screen yet: when it came and the start of its text.
 */
#[TypeScript]
final class MissedReplyData extends JournalData
{
    private const int SHOWN_CHARACTERS = 140;

    /**
     * @param  string  $id
     * @param  string  $position  its place in the chat, a text that sorts as the entries do
     * @param  CarbonInterface  $at
     * @param  string  $text
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $position,
        public readonly CarbonInterface $at,
        public readonly string $text,
    ) {}

    /**
     * The line of the message in the list, by its entry.
     */
    public static function fromEntry(ChatMessageEntryData $entry): self
    {
        return self::from([
            'id' => $entry->id,
            'position' => $entry->position,
            'at' => CarbonImmutable::parse($entry->at),
            'text' => ChatReplyData::startOf($entry->text, self::SHOWN_CHARACTERS),
        ]);
    }

    /**
     * The line of the message in the list.
     */
    public static function fromMessage(MessageContract $message): self
    {
        return self::from([
            'id' => $message->id,
            'position' => ChronologicalPosition::at($message->createdAt, $message->id)->toText(),
            'at' => $message->createdAt,
            'text' => ChatReplyData::startOf($message->body, self::SHOWN_CHARACTERS),
        ]);
    }
}
