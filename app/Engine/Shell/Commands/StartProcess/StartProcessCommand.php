<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StartProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Starts the program of a background process that was created.
 */
final readonly class StartProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
