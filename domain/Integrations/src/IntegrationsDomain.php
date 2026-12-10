<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Deprecated\Domains\Domain;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;

/**
 * Accounts of other services the owner connects, starting with GitHub, so the journal can read their repositories.
 *
 * @deprecated
 */
final class IntegrationsDomain extends Domain implements NavigationProvider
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
}
