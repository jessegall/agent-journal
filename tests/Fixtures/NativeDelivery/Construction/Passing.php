<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Construction;

use Tests\Fixtures\NativeDelivery\Construction\Data\Receipt;

/**
 * Builds the receipt through its named constructor.
 */
final class Passing
{
    public function printed(int $total): Receipt
    {
        return Receipt::of($total);
    }
}
