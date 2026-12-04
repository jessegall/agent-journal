<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Accounts\AccountOwnerCheck;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Agents\AgentsPage;

/**
 * The pages Core's Agents declares: the Agents page, every agent that is not a subagent, with one read beside the list.
 */
final class AgentsPages implements NavigationProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('agents', 'Agents', AgentsPage::ROUTE, Icon::Profiles, position: 45)
                ->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    /**
     * The agents pages under their own key, agents, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Agents', 'agents');
    }
}
