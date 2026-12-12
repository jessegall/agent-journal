<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Http\Enums\Icon;
use Domain\Chat\Commands\AnswerChatQuestion\AnswerChatQuestionCommand;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\StartRecordChat\StartRecordChatCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Http\Pages\ScriptChatPage;
use Domain\Chat\Listeners\ClearAgentActivity;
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
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\QuestionsDomain;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\ScriptsDomain;

/**
 * The Chat domain: an inbox drawn as a chat, with the marks of what its actors are doing.
 */
final readonly class ChatDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            InboxesDomain::class,
            AgentsDomain::class,
            ActorsDomain::class,
            ProfilesDomain::class,
            ProjectsDomain::class,
            QuestionsDomain::class,
            ScriptsDomain::class,
        ];
    }

    public function api(): string
    {
        return ChatApi::class;
    }

    public function commands(): array
    {
        return [
            CreateChatCommand::class,
            CreateChatMessageCommand::class,
            AnswerChatQuestionCommand::class,
            StartRecordChatCommand::class,
            CreateChatMarkCommand::class,
            DeleteChatMarkCommand::class,
            UpdateChatMarkCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateChatMarkTool::class,
            DeleteChatMarkTool::class,
        ];
    }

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
            ],
            QuestionAnswered::class => [
                WriteQuestionAnswer::class,
            ],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'chats.index',
                'Chats',
                Icon::Speech,
            ),
            new NavigationItem(
                'files.index',
                'Files',
                Icon::File,
            ),
        );
    }

    public function childPages(): array
    {
        return [
            ChatPanelPageLayout::class => [
                ChatActivityPage::class,
                ChatSubagentsPage::class,
                ChatTerminalPage::class,
                ChatFileEditsPage::class,
            ],
            ScriptPanelPageLayout::class => [
                ScriptChatPage::class,
            ],
        ];
    }
}
