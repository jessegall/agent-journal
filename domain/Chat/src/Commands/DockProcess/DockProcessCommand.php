<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\ChatCommand;

/**
 * Docks a command in the chat of its run: a background one at once, any other once it has run for five seconds.
 */
final readonly class DockProcessCommand extends ChatCommand
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public string $inboxId,
    ) {}
}
