<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\Events\RecordTypesDeleted;
use App\Engine\Sessions\Events\AgentSessionLost;
use App\Engine\Sessions\Events\DriverRunCutOff;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\RunCompactionEnded;
use App\Engine\Sessions\Events\RunCompactionStarted;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\Events\ToolRefusalRecorded;
use App\Engine\Sessions\Events\ToolRefused;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Enums\Icon;
use App\Events\ActorLeft;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\BoxMessages\BoxMessagesCommand;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Commands\DeleteDockItemsOfTypes\DeleteDockItemsOfTypesCommand;
use Domain\Chat\Commands\DockIfRoom\DockIfRoomCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\LetAgentsReadOutside\LetAgentsReadOutsideCommand;
use Domain\Chat\Commands\MarkAgentChange\MarkAgentChangeCommand;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\MarkWorkMessage\MarkWorkMessageCommand;
use Domain\Chat\Commands\MoveChatTab\MoveChatTabCommand;
use Domain\Chat\Commands\NotifyWhenBehind\NotifyWhenBehindCommand;
use Domain\Chat\Commands\OpenChatInWaitingPage\OpenChatInWaitingPageCommand;
use Domain\Chat\Commands\OpenChatPin\OpenChatPinCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\PlaceChatCard\PlaceChatCardCommand;
use Domain\Chat\Commands\RemoveDeletedRecordMarks\RemoveDeletedRecordMarksCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Commands\ShowRecordCards\ShowRecordCardsCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\TurnCompactionMark\TurnCompactionMarkCommand;
use Domain\Chat\Commands\UndockChatItems\UndockChatItemsCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UndockRecord\UndockRecordCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Data\ComposerPropsData;
use Domain\Chat\Data\FloatingDockItemsPropsData;
use Domain\Chat\Data\OpenChatsPropsData;
use Domain\Chat\Http\AgentCompactionSetting;
use Domain\Chat\Http\Cards\ChatSettingsCard;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\ChatNameSource;
use Domain\Chat\Http\ChatSearchedChats;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Extensions\NewChatSpotlight;
use Domain\Chat\Http\Extensions\UntakenNewsChatNotice;
use Domain\Chat\Http\Menus\AgentChatMenuExtension;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Menus\ChatPinMenu;
use Domain\Chat\Http\Menus\DockCardMenu;
use Domain\Chat\Http\Menus\DockedProcessMenuExtension;
use Domain\Chat\Http\Menus\DockMenuExtension;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Chat\Http\Menus\FloatingCardMenu;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Menus\OpenChatMenuExtension;
use Domain\Chat\Http\Menus\PinMenuExtension;
use Domain\Chat\Http\Menus\ProcessMenuExtension;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Http\Pages\AgentMessagesPage;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Chat\Http\Pages\ChatProcessesPage;
use Domain\Chat\Http\Pages\ChatProcessPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Http\Pages\FileShowPage;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Domain\Chat\Http\Pages\StartedAgentActivityPage;
use Domain\Chat\Http\Pages\StartedAgentChatPage;
use Domain\Chat\Http\Pages\StartedAgentFilesPage;
use Domain\Chat\Http\Pages\StartedAgentOverviewPage;
use Domain\Chat\Http\Pages\StartedAgentPage;
use Domain\Chat\Http\Pages\StartedAgentTerminalPage;
use Domain\Chat\Http\Ways\NewChatLandingWay;
use Domain\Chat\Listeners\BoxAgentMessage;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Listeners\DeleteDockItemsOfDeletedTypes;
use Domain\Chat\Listeners\ExpireEndedProcessDock;
use Domain\Chat\Listeners\ForgetChatMembership;
use Domain\Chat\Listeners\ForgetStartedAgent;
use Domain\Chat\Listeners\GiveChatsToHeir;
use Domain\Chat\Listeners\LogAgentShellSegment;
use Domain\Chat\Listeners\LogAgentToolCall;
use Domain\Chat\Listeners\MarkCutOffRun;
use Domain\Chat\Listeners\MarkFailedRequest;
use Domain\Chat\Listeners\MarkPanic;
use Domain\Chat\Listeners\MarkProcessOfChat;
use Domain\Chat\Listeners\MarkRunCompaction;
use Domain\Chat\Listeners\MarkSessionCompaction;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Listeners\MarkToolRefusal;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Listeners\NameChatByFirstMessage;
use Domain\Chat\Listeners\PinMessageLinks;
use Domain\Chat\Listeners\ShowAgentChange;
use Domain\Chat\Listeners\ShowAgentText;
use Domain\Chat\Listeners\ShowAgentTurn;
use Domain\Chat\Listeners\ShowAgentUsage;
use Domain\Chat\Listeners\ShowBackgroundProcess;
use Domain\Chat\Listeners\ShowBulkDelivery;
use Domain\Chat\Listeners\ShowChatMessage;
use Domain\Chat\Listeners\ShowChatTabCount;
use Domain\Chat\Listeners\ShowChatTabStanding;
use Domain\Chat\Listeners\ShowCompletedBrief;
use Domain\Chat\Listeners\ShowLostSession;
use Domain\Chat\Listeners\ShowMessageDelivery;
use Domain\Chat\Listeners\ShowStartedAgentNarration;
use Domain\Chat\Listeners\ShowStartedAgentStep;
use Domain\Chat\Listeners\ShowStartedAgentWork;
use Domain\Chat\Listeners\ShowWorkMessage;
use Domain\Chat\Listeners\UndockDeletedRecord;
use Domain\Chat\Listeners\UndockPrunedProcess;
use Domain\Chat\Marks\SearchMark;
use Domain\Chat\Marks\StartedChatMark;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Mcp\Tools\CreateChatPinTool;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Chat\Mcp\Tools\DeleteChatPinTool;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Chat\Mcp\Tools\UndockItemTool;
use Domain\Chat\Models\ChatCardPlacement;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Models\ChatSettings;
use Domain\Chat\Models\ChatStartReceipt;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Chat\Support\ChatBelongings;
use Domain\Chat\Support\ChatCopyLagRule;
use Domain\Chat\Support\ChatOwnerGroupSource;
use Domain\Chat\Support\ChatReachRule;
use Domain\Chat\Support\ChatReplyWriter;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentLinked;
use Domain\Core\Agents\Events\AgentRestarted;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\BriefCompleted;
use Domain\Core\Agents\Events\BusyTurnMoved;
use Domain\Core\Agents\Events\WorkMessageCreated;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\BulkDeliveryChanged;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageGrown;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\MessageTakenOver;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Chat domain: an inbox drawn as a chat, with the marks of what its actors are doing.
 */
#[Registers(
    models: [
        'chat_preference' => ChatPreference::class,
        'chat_settings' => ChatSettings::class,
        'chat_start_receipt' => ChatStartReceipt::class,
        'chat_card_placement' => ChatCardPlacement::class,
    ],
    commands: [
        CreateChatCommand::class,
        OpenChatInWaitingPageCommand::class,
        PinChatCommand::class,
        LetAgentsReadOutsideCommand::class,
        NotifyWhenBehindCommand::class,
        UnpinChatCommand::class,
        MoveChatTabCommand::class,
        AddFavoriteChatCommand::class,
        RemoveFavoriteChatCommand::class,
        StartChatCommand::class,
        BoxMessagesCommand::class,
        MarkWorkMessageCommand::class,
        CreateChatMarkCommand::class,
        MarkAgentChangeCommand::class,
        RemoveRecordMarksCommand::class,
        ShowRecordCardsCommand::class,
        RemoveDeletedRecordMarksCommand::class,
        DeleteChatMarkCommand::class,
        UpdateChatMarkCommand::class,
        TurnCompactionMarkCommand::class,
        CreateDockItemCommand::class,
        UpdateDockItemCommand::class,
        UndockItemCommand::class,
        MarkAndDockRecordCommand::class,
        DockRecordCommand::class,
        DockIfRoomCommand::class,
        UndockRecordCommand::class,
        DeleteDockItemsOfTypesCommand::class,
        UndockChatItemsCommand::class,
        ReplyToChatMarkCommand::class,
        WriteChatMarkCommand::class,
        CreateChatPinCommand::class,
        DeleteChatPinCommand::class,
        OpenChatPinCommand::class,
        PlaceChatCardCommand::class,
    ],
    tools: [
        StartChatTool::class,
        CreateDockItemTool::class,
        UndockItemTool::class,
        CreateChatMarkTool::class,
        DeleteChatMarkTool::class,
        CreateChatPinTool::class,
        DeleteChatPinTool::class,
    ],
    pages: [
        ChatsIndexPage::class,
        FilesIndexPage::class,
        FileShowPage::class,
        ChatNewPage::class,
        ChatShowPage::class,
        ChatActivityPage::class,
        StartedAgentsCard::class,
        ChatSettingsCard::class,
        StartedAgentPage::class,
        StartedAgentOverviewPage::class,
        StartedAgentChatPage::class,
        StartedAgentActivityPage::class,
        StartedAgentFilesPage::class,
        StartedAgentTerminalPage::class,
        AgentMessagesPage::class,
        ChatTerminalPage::class,
        ChatProcessPage::class,
        ChatProcessesPage::class,
        ChatFileEditsPage::class,
    ],
    extensions: [
        NewChatSpotlight::class,
        UntakenNewsChatNotice::class,
        ChatMark::class,
        DockItem::class,
        AgentCompactionSetting::class,
        ChatReachRule::class,
        ChatCopyLagRule::class,
        CommandCard::class,
        Http\ChatProcessAddress::class,
        ChatNameSource::class,
        ChatSearchedChats::class,
        Http\ChatTriedPage::class,
        ChatMenu::class,
        MessageMenu::class,
        MarkMenu::class,
        ChatPinMenu::class,
        FileMenu::class,
        ChangedFileMenu::class,
        TerminalCommandMenu::class,
        DockCardMenu::class,
        FloatingCardMenu::class,
        AgentChatMenuExtension::class,
        OpenChatMenuExtension::class,
        DockMenuExtension::class,
        DockedProcessMenuExtension::class,
        PinMenuExtension::class,
        ProcessMenuExtension::class,
        NewChatLandingWay::class,
        AgentTextFeed::class,
        SearchMark::class,
        StartedChatMark::class,
        ChatBelongings::class,
        ChatOwnerGroupSource::class,
        ChatReplyWriter::class,
    ],
)]
final readonly class ChatDomain implements Domain, SharedPropsProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('chat.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('chat.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            ActorLeft::class => [GiveChatsToHeir::class],
            HookCalled::class => [
                MarkToolUse::class,
                LogAgentToolCall::class,
                MarkPanic::class,
                ShowStartedAgentStep::class,
                ShowAgentUsage::class,
            ],
            DriverRunStarted::class => [ClearAgentActivity::class],
            DriverRunEnded::class => [ShowAgentUsage::class],
            DriverRunStateEvent::class => [ShowChatTabStanding::class],
            DriverRunShownEvent::class => [ShowAgentText::class, ShowAgentTurn::class, ShowStartedAgentWork::class],
            ShellSegmentStarted::class => [LogAgentShellSegment::class],
            AgentEvent::class => [ShowStartedAgentWork::class],
            AgentLinked::class => [ForgetStartedAgent::class],
            AgentStartEvent::class => [ShowAgentTurn::class, ShowStartedAgentWork::class],
            AgentWaitChangeEvent::class => [ShowStartedAgentWork::class],
            SessionReplyPrepared::class => [MarkSessionCompaction::class, MarkSessionStart::class],
            RunCompactionStarted::class => [MarkRunCompaction::class],
            RunCompactionEnded::class => [MarkRunCompaction::class],
            ToolRefused::class => [MarkToolRefusal::class],
            ToolRefusalRecorded::class => [MarkFailedRequest::class],
            DriverRunStopRequested::class => [MarkStoppedRun::class],
            DriverRunCutOff::class => [MarkCutOffRun::class],
            AgentRestarted::class => [MarkCutOffRun::class],
            BriefCompleted::class => [ShowCompletedBrief::class],
            TurnReplyWritten::class => [MarkTurnDone::class],
            WorkMessageCreated::class => [ShowWorkMessage::class],
            AgentChoiceTaken::class => [ShowAgentChange::class],
            BusyTurnMoved::class => [ShowAgentChange::class],
            AgentSessionLost::class => [ShowLostSession::class],
            MessageCreated::class => [
                NameChatByFirstMessage::class,
                BoxAgentMessage::class,
                PinMessageLinks::class,
                ShowChatMessage::class,
                ShowMessageDelivery::class,
                ShowStartedAgentNarration::class,
            ],
            MessageUpdated::class => [ShowChatMessage::class],
            MessageTakenOver::class => [ShowChatMessage::class],
            MessageGrown::class => [ShowChatMessage::class],
            MessageCountEvent::class => [ShowChatTabCount::class],
            MessageRead::class => [ShowMessageDelivery::class],
            MessageReaderRemoved::class => [ShowMessageDelivery::class],
            BulkDeliveryChanged::class => [ShowBulkDelivery::class],
            ProcessCreated::class => [MarkProcessOfChat::class],
            BackgroundProcessCreated::class => [ShowBackgroundProcess::class],
            ProcessFinished::class => [ExpireEndedProcessDock::class],
            ProcessesPruned::class => [UndockPrunedProcess::class],
            RecordDeletedEvent::class => [UndockDeletedRecord::class],
            RecordsDeletedEvent::class => [UndockDeletedRecord::class],
            RecordTypesDeleted::class => [DeleteDockItemsOfDeletedTypes::class],
            InboxDeleted::class => [ForgetChatMembership::class],
            InboxMemberAdded::class => [ForgetChatMembership::class],
            InboxMemberRemoved::class => [ForgetChatMembership::class],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                ChatMark::KEPT,
                __('chat.settings.steps_kept.label'),
                __('chat.settings.steps_kept.description'),
                ChatMark::KEPT_DEFAULT,
                __('chat.settings.steps_kept.unit'),
            ),
            SettingDeclaration::number(
                DockItem::KEPT,
                __('chat.settings.closed_command_cards_kept.label'),
                __('chat.settings.closed_command_cards_kept.description'),
                DockItem::KEPT_DEFAULT,
                __('chat.settings.closed_command_cards_kept.unit'),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'chats.index',
                __('chat.navigation.label.chats'),
                Icon::Speech,
                section: NavigationSection::Main,
                position: 10,
                entryRoute: new Some('chats.last'),
                tabRoutes: ['inboxes.index'],
                words: [__('chat.navigation.words')],
            ),
            new NavigationItem(
                'files.index',
                __('chat.navigation.label.files'),
                Icon::File,
                section: NavigationSection::Projects,
                position: 20,
                words: [__('chat.navigation.files_words')],
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedProps(): array
    {
        return [FloatingDockItemsPropsData::class, ComposerPropsData::class, OpenChatsPropsData::class];
    }
}
