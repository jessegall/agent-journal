<?php

declare(strict_types=1);

namespace Domain\Inboxes;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Inboxes\Commands\AddInboxMember\AddInboxMemberHandler;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxHandler;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageHandler;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadHandler;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxHandler;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageHandler;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageHandler;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberHandler;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderHandler;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxHandler;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageHandler;
use Domain\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Inboxes\Models\Inbox;

/**
 * The Inboxes domain: inboxes, their members and their messages. The one way in for every other part.
 */
final readonly class InboxesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateInboxHandler::class,
            UpdateInboxHandler::class,
            DeleteInboxHandler::class,
            AddInboxMemberHandler::class,
            RemoveInboxMemberHandler::class,
            CreateMessageHandler::class,
            ReadMessageHandler::class,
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
            new NavigationItem('inboxes.index', 'Inboxes', Icon::Speech),
        );
    }
}
