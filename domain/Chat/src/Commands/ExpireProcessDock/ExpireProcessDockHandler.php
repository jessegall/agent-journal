<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ExpireProcessDock;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Jobs\CloseWellEndedProcessDock;
use Generator;

#[Handles(ExpireProcessDockCommand::class)]
final readonly class ExpireProcessDockHandler extends CommandHandler
{
    /**
     * Has the cards of a command that ended well closed in five seconds; nothing for one that failed or was stopped.
     *
     * @return Generator<int, BusMessage, mixed, Process>
     */
    public function handle(ExpireProcessDockCommand $command, Process $process): Generator
    {
        if ($process->endedWell()) {
            $record = RecordReference::to(Process::class, $command->processId)->toText();

            yield new CloseWellEndedProcessDock($record);
        }

        return $process;
    }
}
