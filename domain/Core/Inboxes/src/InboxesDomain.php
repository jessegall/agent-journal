<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\ModelSearch;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\PinInboxMember\PinInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UnpinInboxMember\UnpinInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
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
use Domain\Core\Inboxes\Support\UploadContainerExtension;
use Override;

/**
 * The Inboxes domain: inboxes, their members and their messages.
 */
final readonly class InboxesDomain implements CoreDomain, ExtensionProvider, ScreenProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('inboxes.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('inboxes.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\InboxesApi>
     */
    public function api(): string
    {
        return InboxesApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [
            DeleteUploadCommand::class,
            CreateInboxCommand::class,
            UpdateInboxCommand::class,
            DeleteInboxCommand::class,
            ArchiveInboxCommand::class,
            UnarchiveInboxCommand::class,
            AddInboxMemberCommand::class,
            HideInboxCommand::class,
            MoveInboxMemberCommand::class,
            PinInboxMemberCommand::class,
            UnpinInboxMemberCommand::class,
            RemoveInboxMemberCommand::class,
            CreateMessageCommand::class,
            WriteTurnReplyCommand::class,
            OpenInboxCommand::class,
            ReadMessageCommand::class,
            ReadMessagesCommand::class,
            AddMessageReactionCommand::class,
            RemoveMessageReactionCommand::class,
            UpdateMessageCommand::class,
            DeleteMessageCommand::class,
            RemoveMessageReaderCommand::class,
            CreateUploadCommand::class,
            UpdateUploadCommand::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [UploadContainerExtension::class];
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
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screens(): array
    {
        return [InboxesIndexPage::class, InboxShowPage::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['inbox' => Inbox::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ModelSearch(Inbox::class);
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
        return Navigation::none();
    }
}
