<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\AskAboutProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Asks the agent to check on a command it has running in the background.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class AskAboutProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
