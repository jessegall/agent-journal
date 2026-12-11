<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Models;

use Tests\Fixtures\DataExits\Data\RefundRecord;

/**
 * A model whose Resource nothing sends yet: it stays a Resource, never a Dto.
 */
final class Refund
{
    public function asResource(): RefundRecord
    {
        return RefundRecord::fromRefund($this);
    }
}
