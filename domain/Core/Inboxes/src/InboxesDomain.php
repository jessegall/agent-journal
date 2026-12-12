<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\States\InboxesRootState;

/**
 * The Inboxes domain: inboxes, their members and their messages.
 */
final readonly class InboxesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
        ];
    }

    public function commands(): array
    {
        return [
            CreateInboxCommand::class,
            UpdateInboxCommand::class,
            DeleteInboxCommand::class,
            AddInboxMemberCommand::class,
            UpdateInboxMemberCommand::class,
            RemoveInboxMemberCommand::class,
            CreateMessageCommand::class,
            ReadMessageCommand::class,
            AddMessageReactionCommand::class,
            RemoveMessageReactionCommand::class,
            UpdateMessageCommand::class,
            DeleteMessageCommand::class,
            RemoveMessageReaderCommand::class,
            CreateUploadCommand::class,
            UpdateUploadCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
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
        ];
    }

    public function listeners(): array
    {
        return [];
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
        return [
            'inbox' => Inbox::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new InboxSearch();
    }

    public function settings(): array
    {
        return [
            new SettingDeclaration(
                InboxesRootState::TOOL_USES_BEFORE_READING,
                'Tool uses an agent may make before it reads a message waiting for it',
                SettingType::Number,
                3,
            ),
        ];
    }

    public function states(): array
    {
        return [
            InboxesRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'inboxes.index',
                'Inboxes',
                Icon::Speech,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
