<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Models;

use Tests\Fixtures\DataExits\Data\RefundRow;

/**
 * A model whose Resource nothing sends yet: it stays a Resource, never a Dto.
 */
final class Refund
{
    public function asResource(): RefundRow
    {
        return RefundRow::fromRefund($this);
    }
}
