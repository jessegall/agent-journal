<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Profiles\Contracts\HiddenProfile;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The writes and the one read of the chats for other domains.
 */
final readonly class ChatApi implements Contracts\ChatApi, DomainApi
{
    public function __construct(
        private CommandBus $commands,
        private MarkRegistry $marks,
        private RecordCardRegistry $cards,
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
    public function dock(string $inboxId, RecordReference $record): void
    {
        if ($this->needsMark($inboxId, $record)) {
            $this->commands->dispatch(new ShowRecordCommand($inboxId, new ImmediateDockable($record, isWaiting: true)));

            return;
        }

        $this->commands->dispatch(new DockRecordCommand($inboxId, new ImmediateDockable($record)));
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
     * Whether the record waits for the user and its card only shows beside a mark the chat does not have yet.
     */
    private function needsMark(string $inboxId, RecordReference $record): bool
    {
        return $this->cards->showsOnlyWhereMarked($record)
            && $this->cards->isWaiting($record)
            && ! ChatMark::query()->inInbox($inboxId)->forRecord($record)->exists();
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
        string $label,
        string $model,
        string $effort,
        string|Option|null $driver = null,
        RecordReference|Option|null $subject = null,
        HiddenProfile|Option|null $hiddenProfile = null,
        string|Option|null $message = null,
        array $files = [],
    ): StartedConversationData {
        $chosenDriver = Option::ensure($driver)->getOrElse(Optional::create());

        $data = CreateChatData::new($label, $model, $effort, driver: $chosenDriver);
        $firstMessage = Option::ensure($message)->map(FirstMessageData::new(?, $files));

        $command = new CreateChatCommand(
            $accountId,
            $data,
            subject: Option::ensure($subject),
            hiddenProfile: Option::ensure($hiddenProfile),
            message: $firstMessage,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeReply(string $inboxId, RecordReference $record, string $body): void
    {
        $data = ReplyToChatMarkData::new($body);

        foreach (ChatMark::query()->inInbox($inboxId)->forRecord($record)->option() as $mark) {
            $this->commands->dispatch(new ReplyToChatMarkCommand($mark->id, $data));
        }
    }
}
