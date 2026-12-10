<?php

declare(strict_types=1);

namespace App\Sharing\Events;

/**
 * A share installation is held by a run.
 *
 * @deprecated
 */
final readonly class ShareInstallationHeld implements ShareEvent
{
    public function __construct(
        public string $installationId,
        public string $runId,
    ) {}
}
