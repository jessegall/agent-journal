<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalCycle\OptionalCycleStart;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalCycle\OptionalCycleEnd\OptionalCycleEndDomain;

final class OptionalCycleStartDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Invoices, which requires it.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function optionalRequires(): array
    {
        return [OptionalCycleEndDomain::class];
    }
}
