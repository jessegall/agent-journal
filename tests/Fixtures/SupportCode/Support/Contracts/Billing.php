<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Support\Contracts;

/**
 * A subject's seam left in Support.
 */
interface Billing
{
    public function bill(): void;
}
