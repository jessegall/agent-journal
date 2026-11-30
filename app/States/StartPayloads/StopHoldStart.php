<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;
use App\Values\StackTarget;

/**
 * The session a user's Stop, or the journal's stop of a stuck turn, holds from new work.
 */
final readonly class StopHoldStart implements StartPayload
{
    public function __construct(public StackTarget $target) {}
}
