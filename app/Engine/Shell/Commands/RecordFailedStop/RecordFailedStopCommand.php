<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordFailedStop;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Records that a command in the background still runs after its end was requested.
 *
 * @extends Command<null>
 */
final readonly class RecordFailedStopCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
