<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishShellCall;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Finishes the process of a shell command an agent ran itself, which holds no place in the line.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class FinishShellCallCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public FinishProcessData $data,
    ) {}
}
