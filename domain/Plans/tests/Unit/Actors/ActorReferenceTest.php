<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Actors;

use App\Actors\ActorReference;
use App\Actors\Exceptions\ActorContextMissing;
use Domain\Plans\PlansDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase;

final class ActorReferenceTest extends TestCase
{
    /**
     * Plans, whose page the signed-in request opens.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    public function test_a_request_without_an_authenticated_actor_has_none(): void
    {
        $this->expectException(ActorContextMissing::class);

        $this->app->make(ActorReference::class);
    }
}
