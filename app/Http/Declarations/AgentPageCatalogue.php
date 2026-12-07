<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Accounts\Models\Account;
use App\Agents\Data\AgentItemPageData;
use App\Agents\Data\AgentRecordListData;
use App\Agents\Enums\AccessType;
use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Agents declares: the Agents page, every agent that is not a subagent, with one read beside the list.
 */
final class AgentPageCatalogue implements NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('agents', 'Agents', AgentsPageLayout::ROUTE, Icon::Agents, position: 45)
                ->visibleWhen(AccessType::Read, Account::class),
        ];
    }

    /**
     * The Data of the agent page's list tabs, generated in the agents module.
     */
    public function types(): array
    {
        return [
            AgentRecordListData::class,
            AgentItemPageData::class,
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
