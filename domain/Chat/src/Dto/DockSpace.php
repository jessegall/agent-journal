<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Illuminate\Support\Carbon;

/**
 * The space the open cards of one inbox leave on its dock, read once: one more card fits, fits once the oldest card
 * closes, or does not fit.
 */
final class DockSpace extends JournalDto
{
    /**
     * @param  array<int, DockItem>  $openItems  in the order they were shown, the oldest first
     */
    public function __construct(public readonly array $openItems) {}

    /**
     * The space in the inbox, whose open cards count when their record types have a card: the newest of them, at most
     * as many as the dock shows.
     */
    public static function in(string $inboxId, CardSupport $cardedTypes): self
    {
        $newest = DockItem::query()
            ->openIn($inboxId)
            ->forCardedTypes($cardedTypes->types)
            ->lastShownFirst()
            ->limit(DockItem::OPEN_CARD_LIMIT)
            ->get();

        return new self($newest->reverse()->values()->all());
    }

    /**
     * Whether one more card fits, if need be once the oldest one closes.
     */
    public function isAvailable(): bool
    {
        return ! $this->isFilled() || $this->oldestClosable()->isDefined();
    }

    /**
     * Fails when one more card fits only by closing a pinned or waiting one.
     */
    public function assertAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw DockItemRefused::chatFull();
        }
    }

    /**
     * The card that closes for one more; none while there is space without it.
     *
     * @return Option<DockItem>
     */
    public function leavingItem(): Option
    {
        if (! $this->isFilled()) {
            return new None();
        }

        return $this->oldestClosable();
    }

    /**
     * The time of the next display, after every card already on the dock.
     */
    public function nextShownAt(): Carbon
    {
        $now = now();
        $newest = array_key_last($this->openItems);

        if ($newest === null) {
            return $now;
        }

        $shownAt = $this->openItems[$newest]->shown_at;

        if ($shownAt->lessThan($now)) {
            return $now;
        }

        return $shownAt->copy()->addMicrosecond();
    }

    /**
     * Whether the dock shows as many cards as it may.
     */
    private function isFilled(): bool
    {
        return count($this->openItems) >= DockItem::OPEN_CARD_LIMIT;
    }

    /**
     * The oldest card that is neither pinned nor waiting.
     *
     * @return Option<DockItem>
     */
    private function oldestClosable(): Option
    {
        return Option::fromValue(array_find($this->openItems, self::isClosable(...)));
    }

    /**
     * Whether the card may close for another: it is neither pinned nor waiting.
     */
    private static function isClosable(DockItem $item): bool
    {
        return ! $item->is_pinned && ! $item->is_waiting;
    }
}
