<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionDefaults;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A shop that makes lamps; a shop can be extended, so an Option before a price stays where it is.
 */
class Shop
{
    public function stock(LampData $data): Lamp
    {
        return Lamp::make(4, new None(), $data);
    }

    public function display(): Lamp
    {
        return new Lamp(5, new None());
    }

    public function sell(Option $wrapping, int $price): int
    {
        return $price;
    }

    public function wrap(int $price, Option $paper = new None()): int
    {
        return $price;
    }
}
