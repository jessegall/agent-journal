<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Models;

use Tests\Fixtures\DataExits\Data\OrderRecord;

/**
 * A model whose one Resource is the order row.
 */
final class Order
{
    public function asResource(): OrderRecord
    {
        return OrderRecord::fromOrder($this);
    }
}
