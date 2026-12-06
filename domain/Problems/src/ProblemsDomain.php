<?php

declare(strict_types=1);

namespace Domain\Problems;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Domain\Problems\Policies\ProblemPolicy;

/**
 * The problems the journal finds in its installation, shown to the owner with a way to ask an agent for help.
 */
final class ProblemsDomain extends Domain implements PolicyProvider
{
    public function description(): string
    {
        return 'Installation problems and alerts';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()->build();
    }

    public function policies(): array
    {
        return [new PolicyDefinition(ProblemPolicy::class, [AccessType::Read, AccessType::Edit])];
    }
}
