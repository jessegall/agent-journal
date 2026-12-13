<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalRequirements\Domain\Zebras;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\Stall;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\StablesApi;
use Tests\Fixtures\OptionalRequirements\Domain\Stables\StablesDomain;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [StablesDomain::class],
        );
    }
}

final class ZebraPage
{
    public function __construct(
        private Stall $stall,
    ) {}
}

#[RequiresOptionalDomain(StablesDomain::class)]
final class ZebraStallPage
{
    public function __construct(
        private Stall $stall,
    ) {}
}

#[RequiresOptionalDomain(StablesDomain::class)]
final class ZebraStallReader
{
    public function __construct(private StablesApi $stables) {}
}
