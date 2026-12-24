<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\OfferRecord\OfferRecordCommand;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\InsertedTextNames;
use Domain\Chat\Support\MarkRegistry;
use Domain\Core\Agents\Data\StartedConversationData;
use Illuminate\Support\Collection;
use Override;

/**
 * The writes and reads of the chats for other domains.
 */
final readonly class ChatApi implements Contracts\ChatApi, DomainApi
{
    public function __construct(
        private CommandBus $commands,
        private MarkRegistry $marks,
        private ChatPolicy $policy,
        private InsertedTextNames $insertedTexts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(
        RunOrigin $origin,
        string $writer,
        string $action,
        string $id,
        string $key,
        string $preview,
        array $payload = [],
        Option $openedRecord = new None(),
    ): void {
        $source = new MarkSource($origin, $writer, $action, MarkStep::Completed, $id);
        $content = new MarkContent($payload, new Some($preview), $openedRecord);

        foreach ($this->marks->commandOf($source, $key, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function showRecord(string $inboxId, RecordReference $record): void
    {
        $this->commands->dispatch(new CreateChatMarkCommand($inboxId, CreateChatMarkData::ofRecord($record)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dock(string $inboxId, RecordReference $record): void
    {
        $this->commands->dispatch(new OfferRecordCommand($inboxId, $record));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dockAgain(string $inboxId, RecordReference $record): void
    {
        $this->commands->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::new($record->toText())));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function undock(RecordReference $record): void
    {
        $this->commands->dispatch(new UndockItemsCommand($record->toText(), UndockItemsData::now()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createChat(
        string $accountId,
        CreateChatData $chat,
        Option $subject = new None(),
        Option $setup = new None(),
        Option $message = new None(),
    ): StartedConversationData {
        return $this->commands->dispatch(new CreateChatCommand(
            $accountId,
            $chat,
            subject: $subject,
            setup: $setup,
            message: $message,
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeReply(string $inboxId, RecordReference $record, string $body): void
    {
        $data = ReplyToChatMarkData::new($body);

        $this->commands->dispatch(new ReplyToChatMarkCommand($inboxId, $record, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeRecords(string $inboxId, array $records): void
    {
        $references = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        $this->commands->dispatch(new RemoveRecordMarksCommand($inboxId, $references));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function visibleChats(Actor $viewer, array $chatIds): Collection
    {
        return $this->policy->visibleInboxes($viewer, $chatIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function insertedTextNames(): array
    {
        return $this->insertedTexts->all();
    }
}
