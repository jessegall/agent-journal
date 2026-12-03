<?php

declare(strict_types=1);

namespace App\Processes\Commands\AttachOutputWork;

use App\Bus\Command;

/**
 * Puts a numbered output's state on the stack of the agent that runs it, so it is notified of the result; only the
 * move that numbered the output runs it.
 *
 * @extends Command<null>
 */
final readonly class AttachOutputWorkCommand extends Command
{
    public function __construct(public string $runId, public int $number) {}
}
