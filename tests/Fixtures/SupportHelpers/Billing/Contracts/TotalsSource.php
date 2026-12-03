<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Billing\Contracts;

interface TotalsSource
{
    public function total(): int;
}
