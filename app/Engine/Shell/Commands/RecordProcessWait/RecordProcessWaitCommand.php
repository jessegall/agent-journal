<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordProcessWait;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Keeps whether a running process says it waits for something elsewhere, or that its work goes on.
 *
 * @extends Command<null>
 */
final readonly class RecordProcessWaitCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public bool $isWaiting,
    ) {}
}
