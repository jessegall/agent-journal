<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use App\Mcp\Events\ToolRefused;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Data\FloatingDockItemsPropsData;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Menus\AgentChatMenuExtension;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Menus\DockCardMenu;
use Domain\Chat\Http\Menus\DockMenuExtension;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Chat\Http\Menus\FloatingCardMenu;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Http\Pages\FileShowPage;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Domain\Chat\Http\Ways\NewChatLandingWay;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Listeners\DockProcessOfChat;
use Domain\Chat\Listeners\ExpireEndedProcessDock;
use Domain\Chat\Listeners\LogAgentShellSegment;
use Domain\Chat\Listeners\LogAgentToolCall;
use Domain\Chat\Listeners\MarkProcessOfChat;
use Domain\Chat\Listeners\MarkSessionCompaction;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Listeners\MarkToolRefusal;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Listeners\NameChatByFirstMessage;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Chat\Mcp\Tools\UndockItemTool;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The Chat domain: an inbox drawn as a chat, with the marks of what its actors are doing.
 */
final readonly class ChatDomain implements Domain, ExtensionProvider, ScreenProvider, SharedPropsProvider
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
            required: [InboxesDomain::class, AgentsDomain::class, ProfilesDomain::class],
        );
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\ChatApi>
     */
    public function api(): string
    {
        return ChatApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [
            CreateChatCommand::class,
            CreateChatMarkCommand::class,
            DeleteChatMarkCommand::class,
            UpdateChatMarkCommand::class,
            CreateDockItemCommand::class,
            UpdateDockItemCommand::class,
            UndockItemCommand::class,
            ShowRecordCommand::class,
            DockRecordCommand::class,
            UndockItemsCommand::class,
            ReplyToChatMarkCommand::class,
            WriteChatMarkCommand::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [CreateDockItemTool::class, UndockItemTool::class, CreateChatMarkTool::class, DeleteChatMarkTool::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            HookCalled::class => [MarkToolUse::class, LogAgentToolCall::class],
            DriverRunStarted::class => [ClearAgentActivity::class],
            ShellSegmentStarted::class => [LogAgentShellSegment::class],
            AgentWaitEvent::class => [],
            SessionReplyPrepared::class => [MarkSessionCompaction::class, MarkSessionStart::class],
            ToolRefused::class => [MarkToolRefusal::class],
            DriverRunStopRequested::class => [MarkStoppedRun::class],
            TurnReplyWritten::class => [MarkTurnDone::class],
            MessageCreated::class => [NameChatByFirstMessage::class],
            ProcessCreated::class => [MarkProcessOfChat::class, DockProcessOfChat::class],
            ProcessFinished::class => [ExpireEndedProcessDock::class],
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
    public function recordTypes(): array
    {
        return ['command' => Process::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function states(): array
    {
        return [];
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
            ),
            new NavigationItem(
                'files.index',
                __('chat.navigation.label.files'),
                Icon::File,
                section: NavigationSection::Projects,
                position: 20,
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screens(): array
    {
        return [
            ChatsIndexPage::class,
            FilesIndexPage::class,
            FileShowPage::class,
            ChatNewPage::class,
            ChatShowPage::class,
            ChatActivityPage::class,
            ChatSubagentsPage::class,
            ChatTerminalPage::class,
            ChatFileEditsPage::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedProps(): array
    {
        return [FloatingDockItemsPropsData::from([])];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [
            CommandCard::class,
            ChatMenu::class,
            MessageMenu::class,
            MarkMenu::class,
            FileMenu::class,
            ChangedFileMenu::class,
            TerminalCommandMenu::class,
            DockCardMenu::class,
            FloatingCardMenu::class,
            AgentChatMenuExtension::class,
            DockMenuExtension::class,
            NewChatLandingWay::class,
            AgentTextFeed::class,
        ];
    }
}
