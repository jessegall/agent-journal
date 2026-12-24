<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * Keeps what an agent wrote in a turn that did not finish as its message, so nothing the user could read is lost.
 */
final readonly class ShownTextKeeper
{
    public function __construct(
        private ShownTextWriter $texts,
        private CommandBus $commands,
        private RunTextLog $log,
    ) {}

    /**
     * Writes the text of the run that stands in no message yet.
     */
    public function keep(RunOrigin $origin): void
    {
        foreach ($this->texts->batchesOfStopped($origin) as $batch) {
            foreach ($batch->steps as $message) {
                if ($message instanceof Command) {
                    $this->commands->dispatch($message);
                }
            }
        }
    }

    /**
     * Takes the text of the run off the screen, as the agent said it in a message of its own.
     */
    public function withdraw(RunOrigin $origin): void
    {
        $this->log->withdraw($origin);
    }
}
