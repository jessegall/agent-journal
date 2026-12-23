<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\AskAboutProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\MovedCommandChecker;
use App\Engine\Shell\ProcessSignReader;

#[Handles(AskAboutProcessCommand::class)]
final readonly class AskAboutProcessHandler extends CommandHandler
{
    public function __construct(private ProcessSignReader $signs, private Settings $settings) {}

    /**
     * Asks the agent about the process, with what the journal sees of it.
     */
    public function handle(Process $process): void
    {
        $stopsAfter = $this->settings->numberOf(MovedCommandChecker::STOP_AFTER_MINUTES);

        $process->askToCheck($this->signs->signsOf($process), $stopsAfter);
    }
}
