<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\HoldProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Holds a process whose container is replaced, to be started again in the new one.
 *
 * @extends Command<null>
 */
final readonly class HoldProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
