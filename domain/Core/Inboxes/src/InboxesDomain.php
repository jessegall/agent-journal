<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Scripting\Contracts\ScriptCommandProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\PresentMessages\PresentMessagesCommand;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Commands\ToggleMessageReaction\ToggleMessageReactionCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Core\Inboxes\Http\Pages\InboxShowPage;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadUploadTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Scripting\CreateMessageDispatch;
use Domain\Core\Inboxes\Scripting\CreateMessageRequestedTrigger;
use Domain\Core\Inboxes\Scripting\MessageCreatedTrigger;
use Domain\Core\Inboxes\Scripting\MessageReadTrigger;
use Domain\Core\Inboxes\Scripting\ReadMessageDispatch;
use Override;

/**
 * The Inboxes domain: inboxes, their members and their messages.
 */
final readonly class InboxesDomain implements ActionMarkProvider, CoreDomain, ScreenProvider, ScriptCommandProvider, ScriptTriggerProvider
{
    #[Override]
    public function title(): string
    {
        return __('inboxes.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('inboxes.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return InboxesApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            DeleteUploadCommand::class,
            CreateInboxCommand::class,
            UpdateInboxCommand::class,
            DeleteInboxCommand::class,
            AddInboxMemberCommand::class,
            UpdateInboxMemberCommand::class,
            MoveInboxMemberCommand::class,
            RemoveInboxMemberCommand::class,
            CreateMessageCommand::class,
            WriteTurnReplyCommand::class,
            ReadInboxCommand::class,
            ReadMessageCommand::class,
            ReadMessagesCommand::class,
            PresentMessagesCommand::class,
            AddMessageReactionCommand::class,
            RemoveMessageReactionCommand::class,
            ToggleMessageReactionCommand::class,
            UpdateMessageCommand::class,
            DeleteMessageCommand::class,
            RemoveMessageReaderCommand::class,
            CreateUploadCommand::class,
            UpdateUploadCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('inboxes.mark.request'), Icon::Speech);

        return [
            new ActionDefinition('inboxes', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexMessagesTool::class,
            CreateInboxTool::class,
            UpdateInboxTool::class,
            DeleteInboxTool::class,
            AddInboxMemberTool::class,
            RemoveInboxMemberTool::class,
            CreateMessageTool::class,
            ReadMessageTool::class,
            AddMessageReactionTool::class,
            RemoveMessageReactionTool::class,
            UpdateMessageTool::class,
            DeleteMessageTool::class,
            RemoveMessageReaderTool::class,
            UpdateUploadTool::class,
            ReadUploadTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            InboxesIndexPage::class,
            InboxShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'inbox' => Inbox::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new InboxSearch();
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
        return Navigation::none();
    }

    #[Override]
    public function scriptCommands(): array
    {
        return [
            CreateMessageDispatch::class,
            ReadMessageDispatch::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            MessageCreatedTrigger::class,
            MessageReadTrigger::class,
            CreateMessageRequestedTrigger::class,
        ];
    }
}
