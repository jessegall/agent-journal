<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadNumberedOutput;

use App\Deprecated\Processes\Data\NumberedOutputRead;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Reads a numbered output as the agent was told of it: its run, how each segment ended and the last lines of its newest
 * segment.
 *
 * @extends ProcessCommand<NumberedOutputRead>
 *
 * @deprecated
 */
final readonly class ReadNumberedOutputCommand extends ProcessCommand
{
    public function __construct(public OutputStream $stream, public int $number, public int $lines) {}
}
