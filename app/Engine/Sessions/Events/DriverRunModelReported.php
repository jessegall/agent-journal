<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\States\Contracts\OneActorChange;

/**
 * Raised when the driver of a run says it runs on another model than it said before.
 */
final readonly class DriverRunModelReported implements OneActorChange
{
    public function __construct(public string $runId, public string $actorId, public string $model) {}
}
