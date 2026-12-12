<?php

declare(strict_types=1);

namespace App\Engine\Setups\Events;

use App\Engine\Setups\Enums\SetupRunStatus;

/**
 * An actor reached a step of a setup, or skipped, finished or began it again.
 */
final readonly class SetupRunUpdated implements SetupRunEvent
{
    public function __construct(public string $setupRunId, public SetupRunStatus $status) {}
}
