<?php

declare(strict_types=1);

namespace App\Pages;

use App\Accounts\Data\LoginInput;
use App\Agents\Data\StartPreviewData;
use App\Agents\Data\StartPreviewInput;
use App\Agents\Drivers\Data\DriverLookData;
use App\Agents\Drivers\Enums\MarkTone;
use App\Agents\Drivers\Enums\SignInCodeDirection;
use App\Data\Pages\DraftedRecordData;
use App\Http\Loaders\Agents\StartPreviewLoader;
use App\Http\Loaders\Drafts\DraftQuestionsLoader;
use App\Http\Loaders\Drafts\DraftRecordLoader;
use App\Http\Loaders\Profiles\StartReceiptLoader;
use App\Messages\Data\DraftQuestionsData;
use App\Navigation\Contracts\LoaderProvider;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Data\NavigationCountsData;
use App\Navigation\Data\NavigationData;
use App\Navigation\Data\NavigationGroupData;
use App\Navigation\Data\NavigationItemData;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\Loader;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Notifications\Data\ReadReceiptPartData;
use App\Processes\Data\RecoveryRefusalPartData;
use App\Processes\Data\RuntimeEntryData;
use App\Profiles\Data\StartReceiptData;
use App\Profiles\Data\StartReceiptInput;
use App\Records\Contracts\TypeProvider;
use App\Terminals\Data\TerminalWindowData;
use App\Web\Data\AppContextData;
use App\Web\Data\InstallationData;
use App\Web\Data\LoaderReplyData;
use App\Web\Data\ViewerData;
use App\Web\Drafts\Data\DraftAnswersInput;
use App\Web\Drafts\Data\DraftQuestionsInput;
use App\Web\Enums\LoaderStatus;
use App\Web\Enums\ViewerType;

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
            ReadReceiptPartData::class,
            AppContextData::class,
            DraftAnswersInput::class,
            DraftedRecordData::class,
            DraftQuestionsData::class,
            DraftQuestionsInput::class,
            DriverLookData::class,
            InstallationData::class,
            LoaderReplyData::class,
            LoaderStatus::class,
            LoginInput::class,
            MarkTone::class,
            NavigationCountsData::class,
            NavigationData::class,
            NavigationGroupData::class,
            NavigationItemData::class,
            RecoveryRefusalPartData::class,
            RuntimeEntryData::class,
            SignInCodeDirection::class,
            StartPreviewData::class,
            StartPreviewInput::class,
            StartReceiptData::class,
            StartReceiptInput::class,
            TerminalWindowData::class,
            ViewerData::class,
            ViewerType::class,
        ];
    }

    public function loaders(): array
    {
        return [
            Loader::make('draft-questions', DraftQuestionsLoader::class),
            Loader::make('draft-record', DraftRecordLoader::class),
            Loader::make('start-receipt', StartReceiptLoader::class),
            Loader::make('start-preview', StartPreviewLoader::class),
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
