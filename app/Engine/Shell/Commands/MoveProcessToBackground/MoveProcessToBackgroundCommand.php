<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\MoveProcessToBackground;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Marks a shell command its driver moved to the background as background work under a name, so it shows as a started
 * process does and its end is waited for.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class MoveProcessToBackgroundCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public string $name,
    ) {}
}
