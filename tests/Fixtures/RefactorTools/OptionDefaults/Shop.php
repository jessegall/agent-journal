<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionDefaults;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A shop that makes lamps, and sells with an Option before a price it cannot move, as it is not final.
 */
class Shop
{
    public function stock(LampData $data): Lamp
    {
        return Lamp::make(new None(), 4, $data);
    }

    public function display(): Lamp
    {
        return new Lamp(new None(), 5);
    }

    public function sell(Option $wrapping, int $price): int
    {
        return $price;
    }
}
