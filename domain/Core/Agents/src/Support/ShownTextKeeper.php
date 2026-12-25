<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonImmutable;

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
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonImmutable>  $stoppedAt  when the turn was stopped; none when unknown
     * @return void
     */
    public function keep(RunOrigin $origin, Option $stoppedAt = new None()): void
    {
        foreach ($this->texts->batchesOfStopped($origin, $stoppedAt) as $batch) {
            foreach ($batch->steps as $message) {
                if ($message instanceof Command) {
                    $this->commands->dispatch($message);
                }
            }
        }
    }

    /**
     * Has the text of the run so far wait to be written, with the moment its turn was stopped.
     */
    public function hold(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->log->noteTool($origin, [], isWork: true, reportedAt: new Some($stoppedAt));
    }

    /**
     * Remembers when the turn was stopped, for a run that writes until it ends.
     */
    public function noteStop(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->log->noteStop($origin, $stoppedAt);
    }

    /**
     * Takes the text of the run off the screen, as the agent said it in a message of its own.
     */
    public function withdraw(RunOrigin $origin): void
    {
        $this->log->withdraw($origin);
    }
}
