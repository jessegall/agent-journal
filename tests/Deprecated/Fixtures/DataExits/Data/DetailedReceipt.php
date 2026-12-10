<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

final class DetailedReceipt extends Receipt
{
    public function __construct(string $id, public readonly ReceiptLine $line)
    {
        parent::__construct($id);
    }
}
