<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Support\NamespaceExports;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * Accounts of other services the owner connects, starting with GitHub, so the journal can read their repositories.
 */
final class IntegrationsDomain extends Domain implements NavigationProvider, PolicyProvider
{
    public function description(): string
    {
        return 'Connected accounts and services';
    }

    public function navigation(): array
    {
        return [NavigationItem::link('list', 'Integrations', 'integrations.list', Icon::Connections, position: 55)->offSidebar()];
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
        return [
            new PolicyDefinition(IntegrationPolicy::class, [AccessType::Read, AccessType::Create, AccessType::Delete]),
        ];
    }
}
