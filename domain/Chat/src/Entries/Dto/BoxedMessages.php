<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Which messages a box holds: those of its inbox from the first one until the first of the next box.
 */
final class BoxedMessages extends JournalDto
{
    /**
     * @param  string  $inboxId
     * @param  ChronologicalPosition  $start
     * @param  Option<ChronologicalPosition>  $end  none for the last box of the inbox
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly ChronologicalPosition $start,
        public readonly Option $end,
    ) {}

    /**
     * The messages the box holds.
     */
    public function selection(): MessageFilters
    {
        return $this->untilEnd()->from($this->start);
    }

    /**
     * The messages of the inbox before the end of the box, also those of earlier boxes.
     */
    public function untilEnd(): MessageFilters
    {
        $filters = MessageFilters::inInbox($this->inboxId);

        return $this->end->map($filters->before(...))->getOrElse($filters);
    }

    /**
     * Whether the box holds the message.
     */
    public function holds(MessageHeader $message): bool
    {
        return $this->isBeforeEnd($message) && self::placeOf($message) >= $this->start->toText();
    }

    /**
     * Whether the message stands in the inbox before the end of the box.
     */
    public function isBeforeEnd(MessageHeader $message): bool
    {
        $place = self::placeOf($message);
        $isLater = $this->end->filter(static fn (ChronologicalPosition $end): bool => $place >= $end->toText());

        return $message->inboxId === $this->inboxId && $isLater->isEmpty();
    }

    /**
     * The place of the message in time, as a text that sorts the same.
     */
    private static function placeOf(MessageHeader $message): string
    {
        return ChatEntryPage::positionOf($message)->toText();
    }
}
