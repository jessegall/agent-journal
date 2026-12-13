<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ExpireProcessDock;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\ChatCommand;

/**
 * Takes the card of a command that ended well out of every dock five seconds later; one that failed or was stopped stays.
 */
final readonly class ExpireProcessDockCommand extends ChatCommand
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
