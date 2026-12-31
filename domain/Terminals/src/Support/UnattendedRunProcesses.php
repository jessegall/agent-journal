<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessRefusalSource;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Refuses a process to an agent without a terminal that may not skip its permission questions, as nobody answers them.
 */
final readonly class UnattendedRunProcesses implements ProcessRefusalSource
{
    #[Override]
    public function refusalFor(DriverRun $run): Option
    {
        $isUnattended = TerminalChat::query()
            ->forRun($run->id)
            ->first()?->asksWithoutTerminal() === true;

        if ($isUnattended) {
            return new Some(__('terminals.prompts.process_needs_terminal'));
        }

        return new None();
    }
}
