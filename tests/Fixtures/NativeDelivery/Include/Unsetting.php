<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Include;

use Illuminate\Support\Arr;

/**
 * Removes a card's field after it is exported, once with unset and once with Arr::except.
 */
final class Unsetting
{
    /** @return array<string, mixed> */
    public function shown(Card $card): array
    {
        $shown = $card->toArray();
        unset($shown['note']);

        return $shown;
    }

    /** @return array<string, mixed> */
    public function listed(Card $card): array
    {
        return Arr::except($card->toArray(), ['note']);
    }
}
