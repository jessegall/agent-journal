<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\KeepProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Lets a command in the background go on as its agent still needs it: its time starts again.
 *
 * @extends Command<null>
 */
final readonly class KeepProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
