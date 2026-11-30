<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Bus\Contracts\AnswerOrigin;
use App\States\AgentState;

/**
 * A pending state an attempt pushes at its end, with the producer that gave it and its place in the attempt.
 */
final readonly class QueuedPush
{
    public function __construct(public AnswerOrigin $origin, public AgentState $state, public int $sequence) {}
}
