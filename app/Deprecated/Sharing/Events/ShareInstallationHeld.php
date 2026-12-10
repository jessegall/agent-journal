<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Events\ShareEvent;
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
