<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A share installation is held by a run.
 */
final readonly class ShareInstallationHeld implements ShareEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $installationId,
        public string $runId,
    ) {}
}
