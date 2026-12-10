<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallListItemData;
use App\Agents\Data\AgentToolCallsData;
use App\Agents\Data\StartReceiptData;
use App\Agents\Data\StartReceiptInput;
use App\Deprecated\Http\Data\InstallationData;
use App\Deprecated\Http\Data\InstallationUpdateData;
use App\Deprecated\Http\Data\InstallationUpdateNoticeData;
use App\Deprecated\Http\Data\LoginInput;
use App\Deprecated\Http\Data\ViewerData;
use App\Deprecated\Http\Drafts\Data\DraftQuestionsInput;
use App\Deprecated\Http\Drafts\Data\DraftRepliesInput;
use App\Deprecated\Http\Enums\InstallationUpdateStep;
use App\Deprecated\Http\Enums\LoaderStatus;
use App\Deprecated\Http\Enums\ViewerType;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Data\NavigationCountsData;
use App\Deprecated\Http\Navigation\Data\NavigationData;
use App\Deprecated\Http\Navigation\Data\NavigationGroupData;
use App\Deprecated\Http\Navigation\Data\NavigationItemData;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\AppContext\AppContextData;
use App\Deprecated\Http\Pages\AppContext\ShellData;
use App\Deprecated\Http\Pages\Data\DraftedRecordData;
use App\Messages\Data\DraftQuestionsData;
use App\Deprecated\Notifications\Data\ReadReceiptSectionData;
use App\Deprecated\Processes\Data\RecoveryRefusalSectionData;
use App\Deprecated\Records\Contracts\TypeProvider;

/**
 * The pages Core's Web declares itself, served beside the domains' pages: Home, at /, and the runtime status, at
 * /web/runtimes, with the owner's recovery actions; Home, first in the sidebar; and the sidebar groups Work and Agents
 * that any domain may join.
 *
 * @deprecated
 */
final class WebPageCatalogue implements NavigationProvider, TypeProvider
{
    /**
     * The data classes and enums these pages own, generated in the web module.
     */
    public function types(): array
    {
        return [
            AgentToolCallDetailData::class,
            AgentToolCallListItemData::class,
            AgentToolCallsData::class,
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
