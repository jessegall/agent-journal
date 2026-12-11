<?php

declare(strict_types=1);

namespace Domain\Inboxes;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Enums\Icon;
use Domain\Actors\ActorsDomain;
use Domain\Inboxes\Commands\AddInboxMember\AddInboxMemberHandler;
use Domain\Inboxes\Commands\AddMessageReaction\AddMessageReactionHandler;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxHandler;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageHandler;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadHandler;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxHandler;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageHandler;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageHandler;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberHandler;
use Domain\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionHandler;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderHandler;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxHandler;
use Domain\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberHandler;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageHandler;
use Domain\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\RemoveMessageReactionTool;
use Domain\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\States\InboxesRootState;

/**
 * The Inboxes domain: inboxes, their members and their messages.
 */
final readonly class InboxesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [ActorsDomain::class];
    }

    public function handlers(): array
    {
        return [
            CreateInboxHandler::class,
            UpdateInboxHandler::class,
            DeleteInboxHandler::class,
            AddInboxMemberHandler::class,
            UpdateInboxMemberHandler::class,
            RemoveInboxMemberHandler::class,
            CreateMessageHandler::class,
            ReadMessageHandler::class,
            AddMessageReactionHandler::class,
            RemoveMessageReactionHandler::class,
            UpdateMessageHandler::class,
            DeleteMessageHandler::class,
            RemoveMessageReaderHandler::class,
            CreateUploadHandler::class,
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['inbox' => Inbox::class];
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
        return [InboxesRootState::class];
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
}
