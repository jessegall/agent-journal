<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;
use App\States\Data\StackTarget;

/**
 * The session a user's Stop, the journal's stop of a stuck turn, or a stop that kept failing holds from new work: the
 * hold's own id, which only its exact release names.
 *
 * @deprecated
 */
final readonly class StopHoldStart implements StartPayload
{
    public function __construct(
        public StackTarget $target,
        public string $holdId = '',
    ) {}
}
