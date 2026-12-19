<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionalCoreDomains;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\DependencyDeclaration;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Memory\MemoryDomain;
use Domain\Plans\PlansDomain;

final class LanternsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                InboxesDomain::class,
                MemoryDomain::class,
            ],
            optional: [
                AgentsDomain::class,
                PlansDomain::class,
            ],
        );
    }
}

#[RequiresOptionalDomain(AgentsDomain::class)]
final class LanternPage {}
