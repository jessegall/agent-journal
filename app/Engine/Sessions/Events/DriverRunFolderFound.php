<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\States\Contracts\OneActorChange;

/**
 * Raised when the first hook of a run says in which folder its agent works, on which its rules depend.
 */
final readonly class DriverRunFolderFound implements OneActorChange
{
    public function __construct(public string $runId, public string $actorId) {}
}
