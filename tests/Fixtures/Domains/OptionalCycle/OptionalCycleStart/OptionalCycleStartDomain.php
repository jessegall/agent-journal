<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalCycle\OptionalCycleStart;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalCycle\OptionalCycleEnd\OptionalCycleEndDomain;

final class OptionalCycleStartDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Invoices, which requires it.';
    }

    public function requires(): array
    {
        return [];
    }

    public function optionalRequires(): array
    {
        return [OptionalCycleEndDomain::class];
    }
}
