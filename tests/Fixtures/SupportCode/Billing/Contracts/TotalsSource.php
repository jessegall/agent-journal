<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Billing\Contracts;

interface TotalsSource
{
    public function total(): int;
}
