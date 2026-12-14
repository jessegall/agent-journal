<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Scripting\Contracts\ScriptPageProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Menus\Contracts\ContextMenuProvider;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\Commands\CloseDockItem\CloseDockItemCommand;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Commands\CloseUnpinnedDockItems\CloseUnpinnedDockItemsCommand;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\CreateQuestionAnswerMessage\CreateQuestionAnswerMessageCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\PinDockItem\PinDockItemCommand;
use Domain\Chat\Commands\StartSubjectChat\StartSubjectChatCommand;
use Domain\Chat\Commands\UnpinDockItem\UnpinDockItemCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\FloatingDockItemsPropsData;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Menus\ChangedFileMenu;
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
use Domain\Chat\Http\Pages\ScriptChatPage;
use Domain\Chat\Http\Pages\ScriptChatStartPage;
use Domain\Chat\Instructions\ChatInstructionSource;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Listeners\CloseAnsweredQuestion;
use Domain\Chat\Listeners\CloseCancelledQuestion;
use Domain\Chat\Listeners\CloseDeletedDocument;
use Domain\Chat\Listeners\CloseDeletedQuestion;
use Domain\Chat\Listeners\ClosePlanDock;
use Domain\Chat\Listeners\DockCreatedDocument;
use Domain\Chat\Listeners\DockCreatedQuestion;
use Domain\Chat\Listeners\DockPlan;
use Domain\Chat\Listeners\DockProcessOfChat;
use Domain\Chat\Listeners\ExpireEndedProcessDock;
use Domain\Chat\Listeners\FlagAgentWait;
use Domain\Chat\Listeners\LogAgentShellSegment;
use Domain\Chat\Listeners\LogAgentToolCall;
use Domain\Chat\Listeners\MarkCreatedQuestion;
use Domain\Chat\Listeners\MarkJournalAction;
use Domain\Chat\Listeners\MarkRefusedTool;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Listeners\WriteQuestionAnswer;
use Domain\Chat\Mcp\Tools\CloseDockItemTool;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Chat\Scripting\ChatScriptPage;
use Domain\Chat\Scripting\QuestionCreatedTrigger;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\QuestionsDomain;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * The Chat domain: an inbox drawn as a chat, with the marks of what its actors are doing.
 */
final readonly class ChatDomain implements ContextMenuProvider, Domain, InstructionSourceProvider, MenuExtensionProvider, RecordCardProvider, ScreenProvider, ScriptPageProvider, ScriptTriggerProvider, SharedPropsProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                InboxesDomain::class,
                AgentsDomain::class,
                ActorsDomain::class,
                ProfilesDomain::class,
            ],
            optional: [
                QuestionsDomain::class,
                ScriptsDomain::class,
                DocumentsDomain::class,
                PlansDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return ChatApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateChatCommand::class,
            CreateChatMessageCommand::class,
            StartSubjectChatCommand::class,
            CreateChatMarkCommand::class,
            DeleteChatMarkCommand::class,
            UpdateChatMarkCommand::class,
            CreateDockItemCommand::class,
            PinDockItemCommand::class,
            UnpinDockItemCommand::class,
            CloseDockItemCommand::class,
            DockRecordCommand::class,
            CloseDockItemsCommand::class,
            CreateQuestionAnswerMessageCommand::class,
            CloseUnpinnedDockItemsCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateDockItemTool::class,
            CloseDockItemTool::class,
            CreateChatMarkTool::class,
            DeleteChatMarkTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            HookCalled::class => [
                MarkToolUse::class,
                LogAgentToolCall::class,
            ],
            HookCallRefused::class => [
                MarkRefusedTool::class,
            ],
            DriverRunStarted::class => [
                ClearAgentActivity::class,
            ],
            ShellSegmentStarted::class => [
                LogAgentShellSegment::class,
            ],
            AgentWaitEvent::class => [
                FlagAgentWait::class,
            ],
            ActorActivity::class => [
                MarkJournalAction::class,
            ],
            DriverRunStopRequested::class => [
                MarkStoppedRun::class,
            ],
            MessageCreated::class => [
                MarkTurnDone::class,
            ],
            QuestionCreated::class => [
                MarkCreatedQuestion::class,
                DockCreatedQuestion::class,
            ],
            QuestionUpdated::class => [
                CloseCancelledQuestion::class,
            ],
            QuestionDeleted::class => [
                CloseDeletedQuestion::class,
            ],
            QuestionAnswered::class => [
                WriteQuestionAnswer::class,
                CloseAnsweredQuestion::class,
            ],
            DocumentCreated::class => [
                DockCreatedDocument::class,
            ],
            DocumentDeleted::class => [
                CloseDeletedDocument::class,
            ],
            ProcessCreated::class => [
                DockProcessOfChat::class,
            ],
            ProcessFinished::class => [
                ExpireEndedProcessDock::class,
            ],
            PlanUpdated::class => [
                DockPlan::class,
                ClosePlanDock::class,
            ],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'command' => Process::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'chats.index',
                __('chat.navigation.label.chats'),
                Icon::Speech,
            ),
            new NavigationItem(
                'files.index',
                __('chat.navigation.label.files'),
                Icon::File,
            ),
        );
    }

    #[Override]
    public function contextMenus(): array
    {
        return [
            MessageMenu::class,
            MarkMenu::class,
            FileMenu::class,
            ChangedFileMenu::class,
            TerminalCommandMenu::class,
            DockCardMenu::class,
            FloatingCardMenu::class,
        ];
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            ChatInstructionSource::class,
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            DockMenuExtension::class,
        ];
    }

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
            ScriptChatStartPage::class,
            ScriptChatPage::class,
        ];
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            CommandCard::class,
        ];
    }

    #[Override]
    public function sharedProps(): array
    {
        return [
            FloatingDockItemsPropsData::from([]),
        ];
    }

    #[Override]
    public function scriptPages(): array
    {
        return [
            ChatScriptPage::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            QuestionCreatedTrigger::class,
        ];
    }
}
