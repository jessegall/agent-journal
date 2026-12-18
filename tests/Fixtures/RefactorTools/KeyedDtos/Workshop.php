<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\KeyedDtos;

use App\Engine\Options\Option;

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
        return LampOrder::from(['count' => 1, 'colour' => $colour]);
    }

    /**
     * An order with a note.
     */
    public function noted(string $colour, string $note): LampOrder
    {
        return LampOrder::from(['colour' => $colour, 'count' => 2, 'note' => $note]);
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
        return LampOrder::from(['colour' => $colour, 'count' => 3, 'note' => $note]);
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
