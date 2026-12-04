<?php

declare(strict_types=1);

namespace App\Setups\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An owner's run of a setup changed: it was offered, moved to another step, set aside, restarted or finished.
 */
final readonly class SetupChanged implements SetupEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
