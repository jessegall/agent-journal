<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Include;

/**
 * Leaves the card's field out through the Data's own except().
 */
final class Passing
{
    /** @return array<string, mixed> */
    public function shown(Card $card): array
    {
        return $card->except('note')->toArray();
    }
}
