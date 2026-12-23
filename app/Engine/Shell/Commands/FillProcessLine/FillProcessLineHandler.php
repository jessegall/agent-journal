<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FillProcessLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(FillProcessLineCommand::class)]
final readonly class FillProcessLineHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Fills the free places in the line, the longest waiting first.
     *
     * @return Generator<int, StartProcess>
     */
    public function handle(): Generator
    {
        yield from $this->queue->fill();
    }
}
