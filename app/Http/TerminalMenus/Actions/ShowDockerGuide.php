<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Shows how to install Docker by hand for the system, with the guide's words for that system.
 */
final readonly class ShowDockerGuide extends RunStep
{
    #[Override]
    public function step(): string
    {
        return 'installer/steps/docker-guide.sh';
    }
}
