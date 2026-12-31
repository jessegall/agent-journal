<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\OpenChatInWaitingPage\OpenChatInWaitingPageCommand;
use Domain\Chat\Commands\RemoveDeletedRecordMarks\RemoveDeletedRecordMarksCommand;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Commands\ShowRecordCards\ShowRecordCardsCommand;
use Domain\Chat\Commands\UndockRecord\UndockRecordCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Chat\Support\ToolMarkReader;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The writes and reads of the chats for other domains.
 */
#[Scoped]
final readonly class ChatApi implements Contracts\ChatApi
{
    public function __construct(private CommandBus $commands, private ToolMarkReader $marks) {}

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
    public function markRecord(string $inboxId, RecordReference $record): void
    {
        $data = CreateChatMarkData::ofRecord($record);

        $this->commands->dispatch(new CreateChatMarkCommand($inboxId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dockRecord(string $inboxId, RecordReference $record): void
    {
        $this->commands->dispatch(new DockRecordCommand($inboxId, $record));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createDockItem(string $inboxId, RecordReference $record): void
    {
        $this->commands->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::new($record->toText())));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function undockRecord(RecordReference $record): void
    {
        $this->commands->dispatch(new UndockRecordCommand($record->toText(), UndockItemsData::now()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function showRecordCards(RecordReference $record): void
    {
        $this->commands->dispatch(new ShowRecordCardsCommand($record->toText()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createChat(
        string $accountId,
        string $label,
        string $model,
        string $effort,
        array $files = [],
        Option $subject = new None(),
        Option $setup = new None(),
        Option $message = new None(),
        Option $place = new None(),
        Option $project = new None(),
        Option $profile = new None(),
        Option $workspace = new None(),
        Option $extensionDomain = new None(),
        Option $listing = new None(),
    ): StartedChatData {
        return $this->commands->dispatch(new CreateChatCommand(
            $accountId,
            CreateChatData::new($label, $model, $effort),
            $project,
            subject: $subject,
            setup: $setup,
            message: $message->map(FirstMessageData::new(?, $files)),
            place: $place,
            choices: NewAgentChoices::chosenProfile($profile),
            workspace: $workspace,
            extensionDomain: $extensionDomain,
            listing: $listing,
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeRecordMarks(string $inboxId, array $records): void
    {
        $references = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        $this->commands->dispatch(new RemoveRecordMarksCommand($inboxId, $references));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeDeletedRecordMarks(array $records): void
    {
        $references = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        $this->commands->dispatch(new RemoveDeletedRecordMarksCommand($references));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openInWaitingPage(string $actorId, string $projectId, string $inboxId): bool
    {
        return $this->commands->dispatch(new OpenChatInWaitingPageCommand($actorId, $projectId, $inboxId));
    }
}
