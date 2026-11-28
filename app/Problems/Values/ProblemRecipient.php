<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Support\ActorReference;

/**
 * The agent a problem goes to, checked, with the session it is expected to run; a new agent runs none yet.
 */
final readonly class ProblemRecipient
{
    public function __construct(
        public ActorReference $actor,
        public string|null $expectedSessionId,
    ) {}
}
