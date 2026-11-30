<?php

declare(strict_types=1);

namespace App\Pages;

use App\Http\Pages\Runtimes\Partials\RuntimeCard;

use App\Http\Pages\Runtimes\Partials\RuntimeRefusal;

use App\Http\Pages\Home\Partials\HomeDeskPart;

use App\Http\Pages\Terminals\Partials\AgentTerminalPart;

use App\Http\Pages\Activity\Partials\ActivityFeedPart;

use App\Http\Pages\Records\Partials\ReadReceipt;

use App\Accounts\Data\LoginInput;
use App\Agents\Activity\Data\ActivityEventData;
use App\Agents\Activity\Data\ActivityPaneData;
use App\Agents\Activity\Data\ActivityWindowData;
use App\Agents\ActivityOwnerCheck;
use App\Agents\Data\StartPreviewData;
use App\Agents\Data\StartPreviewInput;
use App\Agents\Drivers\Contracts\NativePartProvider;
use App\Agents\Drivers\Data\DriverLookData;
use App\Agents\Drivers\Enums\MarkTone;
use App\Agents\Drivers\Enums\SignInCodeDirection;
use App\Asks\Data\AskInboxPaneData;
use App\Asks\Data\AskPreviewData;
use App\Data\Pages\DraftedRecordData;
use App\Data\Pages\FailedWindow;
use App\Data\Pages\HomeData;
use App\Data\Pages\HomeWindowData;
use App\Data\Pages\LayoutData;
use App\Data\Pages\ReadyWindow;
use App\Data\Pages\RefusedWindow;
use App\Declarations\Page;
use App\Declarations\PageActions;
use App\Declarations\PageLoaders;
use App\Declarations\PageSlots;
use App\Http\Controllers\Runtimes\CancelRuntimeRequestController;
use App\Http\Controllers\Runtimes\CancelScriptRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResolveRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResumeRuntimeController;
use App\Http\Controllers\Runtimes\ResumeScriptRuntimeRequestController;
use App\Http\Controllers\Runtimes\RetryRuntimeRequestController;
use App\Http\Controllers\Runtimes\SendRuntimeRequestAgainController;
use App\Http\Controllers\Terminal\CancelPrivateEntryController;
use App\Http\Controllers\Terminal\CancelTerminalTakeController;
use App\Http\Controllers\Terminal\CheckTerminalScreenController;
use App\Http\Controllers\Terminal\ChooseTerminalDraftController;
use App\Http\Controllers\Terminal\CloseTerminalController;
use App\Http\Controllers\Terminal\OpenPrivateEntryController;
use App\Http\Controllers\Terminal\OpenTerminalController;
use App\Http\Controllers\Terminal\ReleaseTerminalControlController;
use App\Http\Controllers\Terminal\RenewTerminalControlController;
use App\Http\Controllers\Terminal\RenewTerminalController;
use App\Http\Controllers\Terminal\SendTerminalInputController;
use App\Http\Controllers\Terminal\SubmitPrivateInputController;
use App\Http\Controllers\Terminal\TakeTerminalControlController;
use App\Http\Controllers\Terminal\TerminalControlReceiptController;
use App\Http\Controllers\Terminal\TerminalFrameController;
use App\Http\Loaders\Agents\StartPreviewLoader;
use App\Http\Loaders\Drafts\DraftQuestionsLoader;
use App\Http\Loaders\Drafts\DraftRecordLoader;
use App\Http\Loaders\Profiles\StartReceiptLoader;
use App\Http\Pages\Activity\Show as ActivityPageData;
use App\Http\Pages\Activity\ShowBuilder as ActivityPageBuilder;
use App\Http\Pages\AskInbox\ShowBuilder as AskDetailPageBuilder;
use App\Http\Pages\AskInbox\Index as AskInboxPageData;
use App\Http\Pages\AskInbox\Show as AskPageData;
use App\Http\Pages\AskInbox\IndexBuilder as AskInboxPageBuilder;
use App\Http\Pages\Home\Show as HomePageData;
use App\Http\Pages\Home\ShowBuilder as HomePageBuilder;
use App\Http\Pages\Login\Partials\SignInForm;
use App\Http\Pages\Runtimes\IndexBuilder as RuntimeStatusPageBuilder;
use App\Http\Pages\Runtimes\Index as RuntimeStatusPageData;
use App\Http\Pages\Terminals\ShowBuilder as TerminalPageBuilder;
use App\Http\Pages\Terminals\Show as TerminalPageData;
use App\Http\Windows\ActivityWindow;
use App\Http\Windows\ActivityWindowBuilder;
use App\Http\Windows\AskInboxWindow;
use App\Http\Windows\AskInboxWindowBuilder;
use App\Messages\Data\DraftQuestionsData;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Contracts\PageProvider;
use App\Navigation\Data\NavigationCountsData;
use App\Navigation\Data\NavigationData;
use App\Navigation\Data\NavigationGroupData;
use App\Navigation\Data\NavigationItemData;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Notifications\Data\ReadReceiptPartData;
use App\Processes\Data\RecoveryRefusalPartData;
use App\Processes\Data\RuntimeEntryData;
use App\Profiles\Data\StartReceiptData;
use App\Profiles\Data\StartReceiptInput;
use App\Profiles\Enums\SlotContextType;
use App\Records\Contracts\TypeProvider;
use App\Terminals\Data\TerminalWindowData;
use App\Web\Data\AppContextData;
use App\Web\Data\InstallationData;
use App\Web\Data\LoaderReplyData;
use App\Web\Data\Pages\UnavailableWindow;
use App\Web\Data\ViewerData;
use App\Web\Drafts\Data\DraftAnswersInput;
use App\Web\Drafts\Data\DraftQuestionsInput;
use App\Web\Enums\LoaderStatus;
use App\Web\Enums\ViewerType;
use App\Web\Enums\WindowPlace;
use App\Web\Enums\WindowStatus;

/**
 * The pages Core's Web declares itself, served beside the domains' pages: Home, at /, and the runtime status, at
 * /web/runtimes, with the owner's recovery actions; Home, first in the sidebar; and the sidebar groups Work and Agents
 * that any domain may join.
 */
final class WebPages implements NativePartProvider, NavigationProvider, PageProvider, TypeProvider
{
    /**
     * The data classes and enums these pages own, generated in the web module.
     */
    public function types(): array
    {
        return [
            ReadReceiptPartData::class,
            ActivityPaneData::class,
            AskInboxPaneData::class,
            AskPreviewData::class,
            ActivityEventData::class,
            ActivityWindowData::class,
            AppContextData::class,
            RefusedWindow::class,
            DraftAnswersInput::class,
            DraftedRecordData::class,
            DraftQuestionsData::class,
            DraftQuestionsInput::class,
            DriverLookData::class,
            FailedWindow::class,
            HomeData::class,
            HomeWindowData::class,
            InstallationData::class,
            LayoutData::class,
            LoaderReplyData::class,
            LoaderStatus::class,
            LoginInput::class,
            SignInForm::class,
            MarkTone::class,
            NavigationCountsData::class,
            NavigationData::class,
            NavigationGroupData::class,
            NavigationItemData::class,
            ReadyWindow::class,
            RecoveryRefusalPartData::class,
            RuntimeEntryData::class,
            SignInCodeDirection::class,
            StartPreviewData::class,
            StartPreviewInput::class,
            StartReceiptData::class,
            StartReceiptInput::class,
            TerminalWindowData::class,
            UnavailableWindow::class,
            ViewerData::class,
            ViewerType::class,
            WindowStatus::class,
        ];
    }

    /**
     * The native parts core pages mount: the activity feed, an agent's terminal, Home's desk, the receipt that marks a
     * shown target's notification read, the sign-in form, and each runtime's live controls and its refused recovery.
     *
     * @return list<class-string<\App\Http\Components\Component\Component>>
     */
    public function nativeParts(): array
    {
        return [
            ActivityFeedPart::class,
            AgentTerminalPart::class,
            HomeDeskPart::class,
            ReadReceipt::class,
            RuntimeCard::class,
            RuntimeRefusal::class,
        ];
    }

    public function navigation(): array
    {
        return [NavigationItem::page('home', 'Home', Icon::Home)];
    }

    public function pages(): array
    {
        return [
            Page::build()
                ->key('home')
                ->title('Home')
                ->icon(Icon::Home)
                ->pageType(HomePageData::class)
                ->pageBuilder(HomePageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->slots(fn (PageSlots $slots) => $slots->add('bar', SlotContextType::Nothing))
                ->loaders(fn (PageLoaders $loaders) => $loaders
                    ->add('draft-questions', DraftQuestionsLoader::class)
                    ->add('draft-record', DraftRecordLoader::class)
                    ->add('start-receipt', StartReceiptLoader::class)
                    ->add('start-preview', StartPreviewLoader::class)),
            Page::build()
                ->key('asks')
                ->title('Asks')
                ->icon(Icon::Speech)
                ->pageType(AskInboxPageData::class)
                ->pageBuilder(AskInboxPageBuilder::class)
                ->declaredLayout()
                ->withWindow(AskInboxWindow::class, AskInboxWindowBuilder::class, 'AskInboxPane.vue')
                ->finish()->at('asks')->onHome(26)->withWindowFields('ask', 'page', 'stage'),
            Page::build()
                ->key('ask')
                ->title('Ask')
                ->icon(Icon::Speech)
                ->pageType(AskPageData::class)
                ->pageBuilder(AskDetailPageBuilder::class)
                ->declaredLayout()
                ->finish()->at('asks/{ask}'),
            Page::build()
                ->key('runtimes')
                ->title('Runtimes')
                ->icon(Icon::Activity)
                ->pageType(RuntimeStatusPageData::class)
                ->pageBuilder(RuntimeStatusPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('runtimes')
                ->actions(fn (PageActions $actions) => $actions
                    ->post(
                        'runtimes/{session}/release-hold',
                        ResumeRuntimeController::class,
                        'release-runtime-hold',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/retry',
                        RetryRuntimeRequestController::class,
                        'retry-runtime-request',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/send-again',
                        SendRuntimeRequestAgainController::class,
                        'send-runtime-request-again',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/cancel',
                        CancelRuntimeRequestController::class,
                        'cancel-runtime-request',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/resolve',
                        ResolveRuntimeRequestController::class,
                        'resolve-runtime-request',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/resume-script',
                        ResumeScriptRuntimeRequestController::class,
                        'resume-runtime-script',
                    )
                    ->post(
                        'runtimes/requests/{driver_request}/cancel-script',
                        CancelScriptRuntimeRequestController::class,
                        'cancel-runtime-script',
                    )),
            Page::build()
                ->key('activity')
                ->title('Activity')
                ->icon(Icon::Activity)
                ->pageType(ActivityPageData::class)
                ->pageBuilder(ActivityPageBuilder::class)
                ->declaredLayout()
                ->withWindow(ActivityWindow::class, ActivityWindowBuilder::class, 'ActivityPane.vue')
                ->finish()
                ->at('activity')
                ->onHome(62)
                ->placedAs(WindowPlace::Feed)
                ->withWindowFields('agent', 'before')
                ->visibleWhen(ActivityOwnerCheck::class),
            Page::build()
                ->key('terminal')
                ->title('Terminal')
                ->icon(Icon::Activity)
                ->pageType(TerminalPageData::class)
                ->pageBuilder(TerminalPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('agents/{agent}/terminal')
                ->actions(fn (PageActions $actions) => $actions
                    ->post(
                        'agents/{agent}/terminal/interests',
                        OpenTerminalController::class,
                        'open-terminal-interest',
                    )
                    ->post(
                        'agents/{agent}/terminal/interests/renew',
                        RenewTerminalController::class,
                        'renew-terminal-interest',
                    )
                    ->post(
                        'agents/{agent}/terminal/interests/close',
                        CloseTerminalController::class,
                        'close-terminal-interest',
                    )
                    ->get('agents/{agent}/terminal/frame', TerminalFrameController::class, 'terminal-frame')
                    ->post(
                        'agents/{agent}/terminal/control/take',
                        TakeTerminalControlController::class,
                        'take-terminal-control',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/cancel',
                        CancelTerminalTakeController::class,
                        'cancel-terminal-take',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/renew',
                        RenewTerminalControlController::class,
                        'renew-terminal-control',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/release',
                        ReleaseTerminalControlController::class,
                        'release-terminal-control',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/input',
                        SendTerminalInputController::class,
                        'send-terminal-input',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/draft',
                        ChooseTerminalDraftController::class,
                        'choose-terminal-draft',
                    )
                    ->post(
                        'agents/{agent}/terminal/control/check',
                        CheckTerminalScreenController::class,
                        'check-terminal-screen',
                    )
                    ->post(
                        'agents/{agent}/terminal/private/open',
                        OpenPrivateEntryController::class,
                        'open-private-entry',
                    )
                    ->post(
                        'agents/{agent}/terminal/private/submit',
                        SubmitPrivateInputController::class,
                        'submit-private-input',
                    )
                    ->post(
                        'agents/{agent}/terminal/private/cancel',
                        CancelPrivateEntryController::class,
                        'cancel-private-entry',
                    )
                    ->get(
                        'agents/{agent}/terminal/control',
                        TerminalControlReceiptController::class,
                        'terminal-control',
                    )),
        ];
    }

    /**
     * Web's pages under its own key, web, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Web', 'web');
    }
}
