<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordSilentProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Records that a running process works while its output stands still, which its agent is told once.
 *
 * @extends Command<null>
 */
final readonly class RecordSilentProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
