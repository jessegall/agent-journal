<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RestartProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Starts a held process again in the new container of its agent.
 *
 * @extends Command<null>
 */
final readonly class RestartProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
