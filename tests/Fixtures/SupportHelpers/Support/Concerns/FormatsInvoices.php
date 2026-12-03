<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Support\Concerns;

trait FormatsInvoices
{
    public function invoiceNumber(): string
    {
        return 'INV';
    }
}
