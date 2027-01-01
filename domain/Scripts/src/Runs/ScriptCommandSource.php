<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\RefusableCommandSource;
use Domain\Scripts\States\ScriptsRootState;
use Override;

/**
 * The commands a script can refuse: those a block of a saved script waits for.
 */
final readonly class ScriptCommandSource implements RefusableCommandSource
{
    public function __construct(private ScriptTriggerRunner $scripts) {}

    #[Override]
    public function isRefusable(Command $command): bool
    {
        return $this->scripts->isWaitedFor($command::class);
    }

    #[Override]
    public function refusingState(): string
    {
        return ScriptsRootState::class;
    }
}
