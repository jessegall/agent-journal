<?php

declare(strict_types=1);

namespace App\Bus;

use App\Actors\ActorStore;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher as JournalCommandsContract;
use PhpOption\Option;

/**
 * Runs the journal's own work: a command a job, a listener, a schedule or a transport runs as the journal, under the
 * authority of the work it names.
 *
 * @deprecated
 */
final readonly class JournalCommandDispatcher implements JournalCommandsContract
{
    public function __construct(private CommandBus $bus, private ActorStore $actors) {}

    public function run(string $work, Command $command): Option
    {
        return $this->actors->actAsSystem($work, fn () => $this->bus->run($command));
    }
}
