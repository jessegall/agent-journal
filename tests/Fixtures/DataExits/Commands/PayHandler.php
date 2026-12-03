<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Commands;

use Tests\Fixtures\DataExits\Data\OrderTotals;
use Tests\Fixtures\DataExits\Data\Receipt;
use Tests\Fixtures\DataExits\Data\ShopFilter;

final class PayHandler
{
    public function handle(ShopFilter $filter): Receipt
    {
        $totals = new OrderTotals(1);

        return new Receipt((string) $totals->total);
    }
}
