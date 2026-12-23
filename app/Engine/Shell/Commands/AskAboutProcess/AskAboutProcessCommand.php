<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\AskAboutProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Asks the agent whether it still needs a command that has run in the background for long.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class AskAboutProcessCommand extends Command
{
    /**
     * @param  string  $processId
     * @param  int  $minutesLeft  the minutes the agent has to answer before the command is stopped
     */
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public int $minutesLeft,
    ) {}
}
