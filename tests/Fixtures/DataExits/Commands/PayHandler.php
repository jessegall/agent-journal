<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Commands;

use Tests\Fixtures\DataExits\Data\DetailedReceipt;
use Tests\Fixtures\DataExits\Data\HandlerInput;
use Tests\Fixtures\DataExits\Data\OrderTotal;
use Tests\Fixtures\DataExits\Data\Receipt;
use Tests\Fixtures\DataExits\Data\ReceiptLine;

final class PayHandler
{
    public function handle(HandlerInput $filter): Receipt
    {
        $totals = new OrderTotal(1);

        return new DetailedReceipt((string) $totals->total, new ReceiptLine($totals->total));
    }
}
