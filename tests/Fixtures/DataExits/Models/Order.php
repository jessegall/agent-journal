<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Models;

use Tests\Fixtures\DataExits\Data\OrderRow;

/**
 * A model whose one Resource is the order row.
 */
final class Order
{
    public function asResource(): OrderRow
    {
        return OrderRow::fromOrder($this);
    }
}
