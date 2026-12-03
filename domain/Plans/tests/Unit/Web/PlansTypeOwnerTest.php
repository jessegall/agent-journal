<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Web;

use App\Domains\DomainRegistry;
use App\Support\ClientDeclarations;
use App\Support\Types\TypeOwners;
use Domain\Plans\Data\AssignedPlanListData;
use Domain\Plans\Tests\TestCase;

/**
 * A type of the Plans domain is generated into the plans module of the client.
 */
final class PlansTypeOwnerTest extends TestCase
{
    public function test_a_plans_type_is_owned_by_plans(): void
    {
        $domainNames = $this->app->make(DomainRegistry::class)->namesByNamespace();
        $owners = TypeOwners::of($domainNames, $this->app->make(ClientDeclarations::class));

        $this->assertSame('plans', $owners->ownerOf(AssignedPlanListData::class));
    }
}
