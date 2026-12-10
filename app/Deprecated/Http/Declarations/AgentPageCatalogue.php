<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Agents\Data\AgentItemPageData;
use App\Agents\Data\AgentRecordListData;
use App\Deprecated\Http\Layouts\Agents\AgentsPageLayout;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Contracts\TypeProvider;

/**
 * The pages Core's Agents declares: the Agents page, every agent that is not a subagent, with one read beside the list.
 *
 * @deprecated
 */
final class AgentPageCatalogue implements NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('agents', 'Agents', AgentsPageLayout::ROUTE, Icon::Agents, position: 45),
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
