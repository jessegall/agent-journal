<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OfferRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordCardRegistry;

#[Handles(OfferRecordCommand::class)]
final readonly class OfferRecordHandler extends CommandHandler
{
    public function __construct(private RecordCardRegistry $cards, private CommandBus $commands) {}

    /**
     * Shows the record with its mark when it needs one, and otherwise docks its card alone.
     */
    public function handle(OfferRecordCommand $command): void
    {
        if ($this->needsMark($command->inboxId, $command->record)) {
            $dockable = new ImmediateDockable($command->record, isWaiting: true);

            $this->commands->dispatch(new ShowRecordCommand($command->inboxId, $dockable));

            return;
        }

        $dockable = new ImmediateDockable($command->record);

        $this->commands->dispatch(new DockRecordCommand($command->inboxId, $dockable));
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
}
