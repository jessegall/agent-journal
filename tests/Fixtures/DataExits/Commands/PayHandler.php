<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Commands;

use Tests\Fixtures\DataExits\Data\DetailedReceipt;
use Tests\Fixtures\DataExits\Data\OrderTotals;
use Tests\Fixtures\DataExits\Data\Receipt;
use Tests\Fixtures\DataExits\Data\ReceiptLine;
use Tests\Fixtures\DataExits\Data\ShopFilter;

final class PayHandler
{
    public function handle(ShopFilter $filter): Receipt
    {
        $totals = new OrderTotals(1);

        return new DetailedReceipt((string) $totals->total, new ReceiptLine($totals->total));
    }
}
