<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Support;

use Tests\Fixtures\SupportHelpers\Billing\Contracts\TotalsSource;

final readonly class InvoiceTotals implements TotalsSource
{
    public function total(): int
    {
        return 0;
    }
}
