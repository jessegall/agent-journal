<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\Attributes\AsGiven;
use App\Engine\Data\JournalDto;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Carbon\CarbonInterface;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Illuminate\Support\Collection;

/**
 * One page of a chat: its messages and marks in their order, the entry just before it, and whether there are newer ones.
 */
final class ChatEntryPage extends JournalDto
{
    /**
     * @param  Collection<int, covariant MessageHeader|ChatMark>  $records
     * @param  Option<ChronologicalPosition>  $previous  none when the page begins at the start of the chat
     * @param  bool  $hasNewer
     */
    public function __construct(
        #[AsGiven]
        public readonly Collection $records,
        public readonly Option $previous,
        public readonly bool $hasNewer,
    ) {}

    /**
     * The ids of the messages of the page.
     *
     * @return list<string>
     */
    public function messageIds(): array
    {
        return $this->records->whereInstanceOf(MessageHeader::class)->pluck('id')->values()->all();
    }

    /**
     * The version of each message of the page, by the message's id.
     *
     * @return array<string, int>
     */
    public function messageVersions(): array
    {
        return $this->records->whereInstanceOf(MessageHeader::class)->pluck('version', 'id')->all();
    }

    /**
     * The ids of the messages and marks of the page.
     *
     * @return list<string>
     */
    public function recordIds(): array
    {
        return $this->records->pluck('id')->values()->all();
    }

    /**
     * The same page with only the messages and marks of these ids.
     *
     * @param  list<string>  $ids
     * @return self
     */
    public function keeping(array $ids): self
    {
        $records = $this->records->whereIn('id', $ids)->values();

        return new self($records, $this->previous, $this->hasNewer);
    }

    /**
     * The same page with only the marks whose line shows records outside them, which change while the mark stays as it is.
     */
    public function recordLines(): self
    {
        $marks = $this->marks()->filter(
            static fn (ChatMark $mark): bool => $mark->type->isOneOf(...ChatMarkType::recordTypes()),
        );

        return $this->keeping($marks->pluck('id')->values()->all());
    }

    /**
     * Whether no entry made at the time or after it stands before the page: the page begins the chat, or its first
     * entry was made before the time.
     */
    public function holdsEverythingSince(CarbonInterface $time): bool
    {
        $isFirstOlder = Option::fromValue($this->records->first())
            ->map(self::createdAtOf(...))
            ->filter($time->greaterThan(...))
            ->isDefined();

        return $this->previous->isEmpty() || $isFirstOlder;
    }

    /**
     * The marks of the page.
     *
     * @return Collection<int, ChatMark>
     */
    public function marks(): Collection
    {
        return $this->records->whereInstanceOf(ChatMark::class)->values();
    }

    /**
     * The records the marks of the page show or open.
     *
     * @return list<RecordReference>
     */
    public function shownRecords(): array
    {
        return $this->marks()
            ->flatMap(static fn (ChatMark $mark): array => [...$mark->record(), ...$mark->openedRecord()])
            ->values()
            ->all();
    }

    /**
     * The records the lines of the page report on.
     *
     * @return list<RecordReference>
     */
    public function reportedRecords(): array
    {
        return $this->marks()
            ->flatMap(static fn (ChatMark $mark): array => [...$mark->reportedRecord()])
            ->values()
            ->all();
    }

    /**
     * The records an entry of the page shows, such as a card, so it changes with them. A line that only opens a record
     * says what happened to it once, and stays as it is.
     *
     * @return list<RecordReference>
     */
    public function cardRecords(): array
    {
        return $this->marks()->flatMap(static fn (ChatMark $mark): array => [...$mark->record()])->values()->all();
    }

    /**
     * Where the page begins; none for a page without entries.
     *
     * @return Option<ChronologicalPosition>
     */
    public function firstPosition(): Option
    {
        return Option::fromValue($this->records->first())->map(self::positionOf(...));
    }

    /**
     * Where the page ends; none for a page without entries.
     *
     * @return Option<ChronologicalPosition>
     */
    public function lastPosition(): Option
    {
        return Option::fromValue($this->records->last())->map(self::positionOf(...));
    }

    /**
     * When a message or a mark was made.
     */
    private static function createdAtOf(MessageHeader|ChatMark $record): CarbonInterface
    {
        if ($record instanceof ChatMark) {
            return $record->created_at;
        }

        return $record->createdAt;
    }

    /**
     * The place in time of a message or a mark.
     */
    public static function positionOf(MessageHeader|ChatMark $record): ChronologicalPosition
    {
        if ($record instanceof ChatMark) {
            return ChronologicalPosition::of($record);
        }

        return ChronologicalPosition::at($record->createdAt, $record->id);
    }
}
