<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionDefaults;

use App\Engine\Options\Option;
use Override;
use App\Engine\Options\None;

/**
 * A kiosk that wraps lamps its own way.
 */
final class Kiosk extends Shop
{
    #[Override]
    public function wrap(int $price, Option $paper = new None()): int
    {
        return $price + 1;
    }
}
