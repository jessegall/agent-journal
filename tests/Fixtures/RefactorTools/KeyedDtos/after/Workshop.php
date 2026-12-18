<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\KeyedDtos;

use App\Engine\Options\Option;
use App\Engine\Options\None;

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
        return new LampOrder($colour, 1, new None());
    }

    /**
     * An order with a note.
     */
    public function noted(string $colour, string $note): LampOrder
    {
        return new LampOrder($colour, 2, Option::fromValue($note));
    }

    /**
     * An order with the note another one has.
     *
     * @param  string  $colour
     * @param  Option<string>  $note
     * @return LampOrder
     */
    public function repeated(string $colour, Option $note): LampOrder
    {
        return new LampOrder($colour, 3, $note);
    }

    /**
     * The orders made at once.
     *
     * @param  list<array{colour: string, count: int}>  $orders
     * @return LampBatch
     */
    public function batch(array $orders): LampBatch
    {
        return LampBatch::from(['orders' => $orders]);
    }

    /**
     * An order whose colour nothing gives.
     */
    public function blank(): LampOrder
    {
        return LampOrder::from(['count' => 1]);
    }
}
