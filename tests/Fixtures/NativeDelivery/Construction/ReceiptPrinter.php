<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Construction;

use Tests\Fixtures\NativeDelivery\Construction\Data\Receipt;

/**
 * Reassembles a receipt outside it instead of calling its named constructor.
 */
final class ReceiptPrinter
{
    public function printed(int $total): Receipt
    {
        return Receipt::from(['total' => $total]);
    }
}
