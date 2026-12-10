<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;
use Domain\Sequences\Models\SequenceRun;

/**
 * A sequence run an agent follows, from the step it is on.
 *
 * @deprecated
 */
final readonly class SequenceRunStart implements StartPayload
{
    public function __construct(public SequenceRun $run) {}
}
