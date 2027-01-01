<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\AwaitInboxName\AwaitInboxNameCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxListing\ChangeInboxListingCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\GiveInbox\GiveInboxCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\KeepUploads\KeepUploadsCommand;
use Domain\Core\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\ShareUpload\ShareUploadCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\WriteTaggedWords\WriteTaggedWordsCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Http\InboxCommandGuard;
use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Core\Inboxes\Http\Pages\InboxShowPage;
use Domain\Core\Inboxes\Jobs\RemoveUnnamedUploads;
use Domain\Core\Inboxes\Mcp\MessagesOverviewExtension;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateUploadTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadUploadTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Core\Inboxes\Mcp\Tools\RenameInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\MessageCreatedSource;
use Domain\Core\Inboxes\Support\ReadMessageCauses;
use Domain\Core\Inboxes\Support\StagedFileFolderSource;
use Domain\Core\Inboxes\Support\UploadContainerExtension;
use Domain\Core\Inboxes\Support\UploadSender;
use Domain\Core\Inboxes\Triggers\MessageAboutToBeWritten;
use Domain\Core\Inboxes\Triggers\MessageOpened;
use Domain\Core\Inboxes\Triggers\MessageWritten;
use Override;

/**
 * The Inboxes domain: inboxes, their members and their messages.
 */
#[Registers(
    models: [
        'inbox' => Inbox::class,
        'message' => Message::class,
    ],
    commands: [
        DeleteUploadCommand::class,
        KeepUploadsCommand::class,
        CreateInboxCommand::class,
        OpenDirectInboxCommand::class,
        RenameInboxCommand::class,
        AwaitInboxNameCommand::class,
        DeleteInboxCommand::class,
        ArchiveInboxCommand::class,
        ChangeInboxListingCommand::class,
        UnarchiveInboxCommand::class,
        AddInboxMemberCommand::class,
        HideInboxCommand::class,
        LeaveInboxCommand::class,
        RemoveInboxMemberCommand::class,
        ChangeInboxAccessCommand::class,
        GiveInboxCommand::class,
        CreateMessageCommand::class,
        WriteTaggedWordsCommand::class,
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
        ShareUploadCommand::class,
    ],
    tools: [
        IndexMessagesTool::class,
        CreateInboxTool::class,
        RenameInboxTool::class,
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
        CreateUploadTool::class,
    ],
    pages: [InboxesIndexPage::class, InboxShowPage::class],
    extensions: [
        MessageAboutToBeWritten::class,
        MessageOpened::class,
        MessageWritten::class,
        ReadMessageCauses::class,
        UploadContainerExtension::class,
        InboxCommandGuard::class,
        MessagesOverviewExtension::class,
        MessageCreatedSource::class,
        StagedFileFolderSource::class,
        UploadSender::class,
        RemoveUnnamedUploads::class,
    ],
)]
final readonly class InboxesDomain implements Domain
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
