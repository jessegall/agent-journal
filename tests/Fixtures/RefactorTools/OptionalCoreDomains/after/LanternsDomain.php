<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionalCoreDomains;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\DependencyDeclaration;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Plans\PlansDomain;

final class LanternsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
                InboxesDomain::class,
                AgentsDomain::class,
            ],
            optional: [
                PlansDomain::class,
            ],
        );
    }
}

final class LanternPage
{
}
