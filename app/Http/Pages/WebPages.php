<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Agents\Resources\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallInput;
use App\Agents\Resources\AgentToolCallRowData;
use App\Agents\Resources\AgentToolCallsData;
use App\Agents\Data\AgentToolCallsInput;
use App\Agents\Data\SubagentActivityData;
use App\Agents\Data\SubagentBranchData;
use App\Agents\Data\SubagentBranchInput;
use App\Agents\Data\SubagentDetailData;
use App\Agents\Data\SubagentJobInput;
use App\Agents\Resources\SubagentMessageData;
use App\Agents\Data\SubagentSummaryData;
use App\Agents\Enums\SubagentStatus;
use App\Http\Data\InstallationData;
use App\Http\Data\LoaderReplyData;
use App\Http\Data\LoginInput;
use App\Http\Data\ViewerData;
use App\Http\Drafts\Data\DraftAnswersInput;
use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Enums\LoaderStatus;
use App\Http\Enums\ViewerType;
use App\Http\Loaders\Agents\AgentToolCallLoader;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
use App\Http\Loaders\Agents\SubagentActivityLoader;
use App\Http\Loaders\Agents\SubagentBranchLoader;
use App\Http\Loaders\Agents\SubagentDetailLoader;
use App\Http\Loaders\Drafts\DraftQuestionsLoader;
use App\Http\Loaders\Drafts\DraftRecordLoader;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Data\NavigationCountsData;
use App\Http\Navigation\Data\NavigationData;
use App\Http\Navigation\Data\NavigationGroupData;
use App\Http\Navigation\Data\NavigationItemData;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\AppContext\AppContextData;
use App\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionsData;
use App\Notifications\Data\ReadReceiptPartData;
use App\Processes\Data\RecoveryRefusalPartData;
use App\Profiles\Data\StartReceiptData;
use App\Profiles\Data\StartReceiptInput;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Web declares itself, served beside the domains' pages: Home, at /, and the runtime status, at
 * /web/runtimes, with the owner's recovery actions; Home, first in the sidebar; and the sidebar groups Work and Agents
 * that any domain may join.
 */
final class WebPages implements LoaderProvider, NavigationProvider, TypeProvider
{
    /**
     * The data classes and enums these pages own, generated in the web module.
     */
    public function types(): array
    {
        return [
            AgentToolCallDetailData::class,
            AgentToolCallInput::class,
            AgentToolCallRowData::class,
            AgentToolCallsData::class,
            AgentToolCallsInput::class,
            SubagentActivityData::class,
            SubagentBranchData::class,
            SubagentBranchInput::class,
            SubagentDetailData::class,
            SubagentJobInput::class,
            SubagentMessageData::class,
            SubagentStatus::class,
            SubagentSummaryData::class,
            ReadReceiptPartData::class,
            AppContextData::class,
            DraftAnswersInput::class,
            DraftedRecordData::class,
            DraftQuestionsData::class,
            DraftQuestionsInput::class,
            InstallationData::class,
            LoaderReplyData::class,
            LoaderStatus::class,
            LoginInput::class,
            NavigationCountsData::class,
            NavigationData::class,
            NavigationGroupData::class,
            NavigationItemData::class,
            RecoveryRefusalPartData::class,
            StartReceiptData::class,
            StartReceiptInput::class,
            ViewerData::class,
            ViewerType::class,
        ];
    }

    public function loaders(): array
    {
        return [
            Loader::make('draft-questions', DraftQuestionsLoader::class),
            Loader::make('draft-record', DraftRecordLoader::class),
            Loader::make('agent-tool-calls', AgentToolCallsLoader::class),
            Loader::make('agent-tool-call', AgentToolCallLoader::class),
            Loader::make('subagent-branch', SubagentBranchLoader::class),
            Loader::make('subagent-detail', SubagentDetailLoader::class),
            Loader::make('subagent-activity', SubagentActivityLoader::class),
        ];
    }

    public function navigation(): array
    {
        return [NavigationItem::link('home', 'Home', 'home', Icon::Home)];
    }

    /**
     * Web's pages under its own key, web, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Web', 'web');
    }
}
