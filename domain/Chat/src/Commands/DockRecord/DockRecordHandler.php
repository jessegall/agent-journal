<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Contracts\WaitingRecordReader;
use Domain\Chat\Commands\DockIfRoom\DockIfRoomCommand;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordCardRegistry;

#[Handles(DockRecordCommand::class)]
final readonly class DockRecordHandler extends CommandHandler
{
    public function __construct(
        private RecordCardRegistry $cards,
        private WaitingRecordReader $waiting,
        private CommandBus $commands,
    ) {}

    /**
     * Shows the record with its mark when it needs one, and otherwise docks its card alone.
     */
    public function handle(DockRecordCommand $command): void
    {
        if ($this->needsMark($command)) {
            $dockable = new ImmediateDockable($command->record, isWaiting: true);

            $this->commands->dispatch(new MarkAndDockRecordCommand($command->inboxId, $dockable));

            return;
        }

        $dockable = new ImmediateDockable($command->record);

        $this->commands->dispatch(new DockIfRoomCommand($command->inboxId, $dockable));
    }

    /**
     * Whether the record waits for the user and its card only shows beside a mark the chat does not have yet.
     */
    private function needsMark(DockRecordCommand $command): bool
    {
        return $this->cards->showsOnlyWhereMarked($command->record)
            && $this->waiting->isWaiting($command->record)
            && ! ChatMark::query()->inInbox($command->inboxId)->forRecord($command->record)->exists();
    }
}
