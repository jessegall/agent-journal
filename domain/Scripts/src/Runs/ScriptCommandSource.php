<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Bus\Contracts\RefusableCommandSource;
use Domain\Scripts\Language\ScriptRegistry;
use Override;

/**
 * The commands a script can refuse: those a trigger of the script language waits for.
 */
final readonly class ScriptCommandSource implements RefusableCommandSource
{
    public function __construct(private ScriptRegistry $registry) {}

    #[Override]
    public function isRefusable(string $command): bool
    {
        return $this->registry->triggersFor($command) !== [];
    }
}
