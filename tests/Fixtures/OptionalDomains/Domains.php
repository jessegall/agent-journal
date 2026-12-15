<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalDomains\Domain\Zebras;

use Generator;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\DomainRegistry;
use Tests\Fixtures\OptionalDomains\Domain\Fields\FieldsDomain;
use Tests\Fixtures\OptionalDomains\Domain\Stables\StablesDomain;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [StablesDomain::class],
        );
    }
}

#[RequiresOptionalDomain(FieldsDomain::class)]
final class ZebraFieldPage {}

#[RequiresOptionalDomain(StablesDomain::class)]
final class ZebraStallPage
{
    public const string ROUTE = '/zebras/{zebra}/stall';
}

final class ZebraPage
{
    /**
     * @return list<string>
     */
    public function pages(): array
    {
        return [ZebraStallPage::class];
    }

    public function hasStall(DomainRegistry $domains): bool
    {
        return $domains->classes() !== [];
    }
}

final class ZebraHandler
{
    /**
     * @return Generator<int, ZebraStallPage, mixed, null>
     */
    public function handle(): Generator
    {
        yield new ZebraStallPage();
    }
}
