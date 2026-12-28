<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Finishes a process with what its command printed and the code it ended with.
 *
 * @extends Command<null>
 */
final readonly class FinishProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public FinishProcessData $data,
    ) {}
}
