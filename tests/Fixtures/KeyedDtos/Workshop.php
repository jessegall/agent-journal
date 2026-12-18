<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeyedDtos;

/**
 * A workshop that takes orders.
 */
final class Workshop
{
    /**
     * An order for one lamp.
     */
    public function order(string $colour): LampOrder
    {
        return LampOrder::from(['colour' => $colour, 'count' => 1]);
    }

    /**
     * The order the request holds.
     */
    public function read(object $request): LampOrder
    {
        return LampOrder::from($request);
    }

    /**
     * The receipt of the colour.
     */
    public function receipt(string $colour): LampReceiptData
    {
        return LampReceiptData::from(['colour' => $colour]);
    }
}
