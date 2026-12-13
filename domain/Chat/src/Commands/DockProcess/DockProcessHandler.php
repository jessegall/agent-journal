<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Chat\Jobs\DockLongProcess;
use Generator;

#[Handles(DockProcessCommand::class)]
final readonly class DockProcessHandler extends CommandHandler
{
    /**
     * Offers a background command to the dock at once, and has any other looked at again in five seconds.
     *
     * @return Generator<int, BusMessage, mixed, Process>
     */
    public function handle(DockProcessCommand $command, Process $process): Generator
    {
        if ($process->name->isEmpty()) {
            yield new DockLongProcess($command->processId, $command->inboxId);

            return $process;
        }

        $record = RecordReference::to(Process::class, $command->processId)->toText();

        yield new OfferDockItemCommand($command->inboxId, OfferDockItemData::from(['record' => $record]));

        return $process;
    }
}
