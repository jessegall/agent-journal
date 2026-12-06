<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Support\Concerns;

trait FormatsInvoices
{
    public function invoiceNumber(): string
    {
        return 'INV';
    }
}
