<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Installs Docker for the system: Docker Desktop on a Mac, Docker Engine with Compose on Linux.
 */
final readonly class InstallDocker extends RunStep
{
    #[Override]
    public function step(): string
    {
        return 'installer/steps/install-docker.sh';
    }
}
