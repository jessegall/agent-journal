<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallInput;
use App\Agents\Data\AgentToolCallListItemData;
use App\Agents\Data\AgentToolCallsData;
use App\Agents\Data\AgentToolCallsInput;
use App\Http\Data\InstallationData;
use App\Http\Data\InstallationUpdateData;
use App\Http\Data\InstallationUpdateNoticeData;
use App\Http\Data\LoaderReplyData;
use App\Http\Data\LoginInput;
use App\Http\Data\ViewerData;
use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Drafts\Data\DraftRepliesInput;
use App\Http\Enums\InstallationUpdateStep;
use App\Http\Enums\LoaderStatus;
use App\Http\Enums\ViewerType;
use App\Http\Loaders\Agents\AgentToolCallLoader;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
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
use App\Http\Pages\AppContext\ShellData;
use App\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionsData;
use App\Notifications\Data\ReadReceiptSectionData;
use App\Processes\Data\RecoveryRefusalSectionData;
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
            AgentToolCallListItemData::class,
            AgentToolCallsData::class,
            AgentToolCallsInput::class,
            ReadReceiptSectionData::class,
            AppContextData::class,
            ShellData::class,
            DraftRepliesInput::class,
            DraftedRecordData::class,
            DraftQuestionsData::class,
            DraftQuestionsInput::class,
            InstallationData::class,
            InstallationUpdateData::class,
            InstallationUpdateNoticeData::class,
            InstallationUpdateStep::class,
            LoaderReplyData::class,
            LoaderStatus::class,
            LoginInput::class,
            NavigationCountsData::class,
            NavigationData::class,
            NavigationGroupData::class,
            NavigationItemData::class,
            RecoveryRefusalSectionData::class,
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
