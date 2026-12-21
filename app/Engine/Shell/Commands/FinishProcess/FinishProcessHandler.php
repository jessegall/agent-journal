<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(FinishProcessCommand::class)]
final readonly class FinishProcessHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Finishes the process and fills any running slot it frees.
     *
     * @param  Process  $process
     * @param  FinishProcessData  $data
     * @return Generator<int, StartProcess>
     */
    public function handle(Process $process, FinishProcessData $data): Generator
    {
        $process->finish($data);

        if ($process->name->isDefined()) {
            yield from $this->queue->fill();
        }
    }
}
