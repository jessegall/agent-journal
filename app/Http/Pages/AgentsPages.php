<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Accounts\AccountOwnerCheck;
use App\Agents\Data\AgentRecordListData;
use App\Agents\Data\AgentRecordPageData;
use App\Agents\Data\AgentRecordsInput;
use App\Http\Loaders\Agents\AgentRecordsLoader;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Agents\AgentsPage;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Agents declares: the Agents page, every agent that is not a subagent, with one read beside the list.
 */
final class AgentsPages implements LoaderProvider, NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('agents', 'Agents', AgentsPage::ROUTE, Icon::Profiles, position: 45)
                ->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    public function loaders(): array
    {
        return [
            Loader::make('agent-records', AgentRecordsLoader::class)->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    /**
     * The input and answer Data of the agent page's list tabs, generated in the agents module.
     */
    public function types(): array
    {
        return [
            AgentRecordListData::class,
            AgentRecordPageData::class,
            AgentRecordsInput::class,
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
