<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalCycle\OptionalCycleEnd;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalCycle\OptionalCycleStart\OptionalCycleStartDomain;

final class OptionalCycleEndDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Billing.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [OptionalCycleStartDomain::class],
        );
    }
}
