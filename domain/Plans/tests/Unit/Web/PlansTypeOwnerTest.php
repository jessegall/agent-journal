<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Web;

use App\Domains\DomainRegistry;
use App\Support\ClientDeclarationSet;
use App\Support\Types\TypeOwnerResolver;
use Domain\Plans\Dtos\AssignedPlanListData;
use Domain\Plans\Tests\TestCase;

/**
 * A type of the Plans domain is generated into the plans module of the client.
 */
final class PlansTypeOwnerTest extends TestCase
{
    public function test_a_plans_type_is_owned_by_plans(): void
    {
        $domainNames = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $owners = TypeOwnerResolver::of($domainNames, $this->app->make(ClientDeclarationSet::class));

        $this->assertSame('plans', $owners->ownerOf(AssignedPlanListData::class));
    }
}
