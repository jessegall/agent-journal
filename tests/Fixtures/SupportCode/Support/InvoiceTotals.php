<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Support;

use Tests\Fixtures\SupportCode\Billing\Contracts\TotalsSource;

final readonly class InvoiceTotals implements TotalsSource
{
    public function total(): int
    {
        return 0;
    }
}
