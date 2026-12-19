<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\Attributes\AsGiven;
use App\Engine\Data\JournalDto;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Illuminate\Support\Collection;

/**
 * One page of a chat: its messages and marks in their order, the entry just before it, and whether there are newer ones.
 */
final class ChatEntryPage extends JournalDto
{
    /**
     * @param  Collection<int, MessageHeader|ChatMark>  $records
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
     * The marks of the page.
     *
     * @return Collection<int, ChatMark>
     */
    public function marks(): Collection
    {
        return $this->records->whereInstanceOf(ChatMark::class)->values();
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
